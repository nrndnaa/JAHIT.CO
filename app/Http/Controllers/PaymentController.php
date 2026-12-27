<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\Notifier;
use App\Services\CustomerNotifier;

/** Pembayaran: customer pays (cash / QR + receipt), tailor confirms or rejects. */
class PaymentController extends Controller
{
    private const PAYABLE = ['fabric_received', 'in_progress', 'finished', 'awaiting_collection'];

    private function onlyCustomer(): void
    {
        abort_if(Auth::user()->u_role === 'tailor', 403, 'Halaman ini untuk pelanggan sahaja.');
    }

    private function onlyTailor(): void
    {
        abort_unless(Auth::user()->u_role === 'tailor', 403, 'Akses tukang jahit sahaja.');
    }

    private function myOrder(int $id)
    {
        $order = DB::table('orders as o')
            ->join('bookings as b', 'b.booking_id', '=', 'o.booking_id')
            ->where('o.order_id', $id)
            ->where('b.customer_id', Auth::id())
            ->select('o.*')
            ->first();
        abort_if(!$order, 404);

        return $order;
    }

    private function shop()
    {
        return DB::table('shop_profile')->where('shop_id', 1)->first();
    }

    /** Postage fee still unpaid (tailor has set it, customer chose post). */
    private function postageDue(object $order): ?float
    {
        $col = DB::table('order_collection')->where('order_id', $order->order_id)->first();

        if (!$col || $col->oc_method !== 'post' || $col->oc_postageFee === null) {
            return null;
        }
        $paid = DB::table('payments')->where('order_id', $order->order_id)
            ->where('p_splitType', 'postage')->where('p_status', 'confirmed')->exists();

        return $paid ? null : (float) $col->oc_postageFee;
    }

    /** What the customer may pay right now: key => [label, amount]. Empty = nothing to pay. */
    private function choices(object $order, object $shop): array
    {
        $total = (float) $order->o_totalPrice;
        $paid  = (float) $order->o_amountPaid;

        if ($order->o_paymentStatus === 'fully_paid') {
            $fee = $this->postageDue($order);

            return $fee !== null ? ['postage' => ['Bayar kos pos', $fee]] : [];
        }

        if ($order->o_paymentStatus === 'deposit_paid') {
            return ['balance' => ['Baki pembayaran', round($total - $paid, 2)]];
        }

        $choices = [];
        if ($shop->sp_paymentType === 'deposit_or_full' && $order->o_depositAmount !== null) {
            $choices['deposit'] = ['Bayar deposit', (float) $order->o_depositAmount];
        }
        $choices['full'] = ['Bayar penuh', $total];

        return $choices;
    }

    private function methods(object $shop): array
    {
        return match ($shop->sp_paymentMethod) {
            'cash'  => ['cash'],
            'qr'    => ['qr'],
            default => ['cash', 'qr'],
        };
    }

    private function notify(int $userId, string $title, ?string $msg, int $bookingId, int $orderId): void
    {
        try {
            app(Notifier::class)->send($userId, $title, $msg, $bookingId, $orderId);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /* ---------------- CUSTOMER ---------------- */

    public function create(int $orderId)
    {
        $this->onlyCustomer();
        $order = $this->myOrder($orderId);
        $shop  = $this->shop();

        $choices = $this->choices($order, $shop);
        $pending = DB::table('payments')->where('order_id', $orderId)->where('p_status', 'pending')->exists();

        if (!in_array($order->o_status, self::PAYABLE, true) || empty($choices)) {
            return redirect()->route('tracking.show', $orderId)->with('error', 'Tiada pembayaran yang perlu dibuat sekarang.');
        }
        if ($pending) {
            return redirect()->route('tracking.show', $orderId)->with('error', 'Pembayaran anda sedang disemak oleh tukang jahit.');
        }

        return view('payment.customer.pay', [
            'order'   => $order,
            'shop'    => $shop,
            'choices' => $choices,
            'methods' => $this->methods($shop),
        ]);
    }

    public function store(Request $request, int $orderId)
    {
        $this->onlyCustomer();
        $order   = $this->myOrder($orderId);
        $shop    = $this->shop();
        $choices = $this->choices($order, $shop);
        $methods = $this->methods($shop);

        if (empty($choices)) {
            return back()->with('error', 'Tiada pembayaran yang perlu dibuat sekarang.');
        }

        $d = $request->validate([
            'split'   => ['required', 'in:' . implode(',', array_keys($choices))],
            'method'  => ['required', 'in:' . implode(',', $methods)],
            'receipt' => ['nullable', 'required_if:method,qr', 'image', 'max:4096'],
        ], [
            'split.required'      => 'Sila pilih jenis bayaran.',
            'method.required'     => 'Sila pilih kaedah bayaran.',
            'receipt.required_if' => 'Sila muat naik resit pembayaran.',
            'receipt.image'       => 'Resit mesti gambar.',
            'receipt.max'         => 'Resit maksimum 4MB.',
        ]);

        $path = ($d['method'] === 'qr' && $request->hasFile('receipt'))
            ? $request->file('receipt')->store('payment-receipts', 'public')
            : null;

        $error = DB::transaction(function () use ($orderId, $order, $shop, $d, $path) {
            $locked = DB::table('orders')->where('order_id', $orderId)->lockForUpdate()->first();

            $fresh = $this->choices($locked, $shop);
            if (!in_array($locked->o_status, self::PAYABLE, true) || !isset($fresh[$d['split']])) {
                return 'Pembayaran tidak boleh dibuat sekarang.';
            }
            if (DB::table('payments')->where('order_id', $orderId)->where('p_status', 'pending')->exists()) {
                return 'Anda sudah menghantar pembayaran yang sedang disemak.';
            }

            DB::table('payments')->insert([
                'order_id'        => $orderId,
                'p_splitType'     => $d['split'],
                'p_paymentMethod' => $d['method'],
                'p_amountPaid'    => $fresh[$d['split']][1],
                'p_receiptPath'   => $path,
                'p_status'        => 'pending',
            ]);

            if (in_array($d['split'], ['deposit', 'full'], true)) {
                DB::table('orders')->where('order_id', $orderId)->update(['o_paymentOption' => $d['split']]);
            }

            $this->notify(
                (int) $shop->user_id,
                'Pembayaran baharu',
                Auth::user()->u_name . ' menghantar pembayaran untuk pesanan ' . $locked->o_orderNumber . '.',
                (int) $order->booking_id,
                $orderId
            );

            return null;
        });

        if ($error) {
            return back()->withInput()->with('error', $error);
        }

        return redirect()->route('tracking.show', $orderId)
            ->with('success', $d['method'] === 'qr'
                ? 'Resit dihantar. Tukang jahit akan menyemaknya.'
                : 'Pilihan tunai disimpan. Bayar kepada tukang jahit dan tunggu pengesahan.');
    }

    /* ---------------- TAILOR ---------------- */

    /** Pembayaran diterima */
    public function confirm(int $paymentId)
    {
        $this->onlyTailor();

        $orderId = null;
        $error   = DB::transaction(function () use ($paymentId, &$orderId) {
            $pay = DB::table('payments')->where('payment_id', $paymentId)->lockForUpdate()->first();
            abort_if(!$pay, 404);
            $orderId = $pay->order_id;

            if ($pay->p_status !== 'pending') {
                return 'Pembayaran ini sudah disemak.';
            }

            $order = DB::table('orders')->where('order_id', $pay->order_id)->lockForUpdate()->first();

            DB::table('payments')->where('payment_id', $paymentId)->update([
                'p_status' => 'confirmed',
                'p_confirmedAt' => now(),
            ]);

            $booking = DB::table('bookings')->where('booking_id', $order->booking_id)->first();

            if ($pay->p_splitType === 'postage') {
                // postage is separate from the order price
                DB::table('order_status_history')->insert([
                    'order_id' => $order->order_id,
                    'osh_status' => $order->o_status,
                    'osh_note' => 'Kos pos diterima (RM' . number_format($pay->p_amountPaid, 2) . ')',
                    'osh_changedBy' => Auth::id(),
                ]);
                $this->notify(
                    (int) $booking->customer_id,
                    'Kos pos diterima',
                    'Kos pos untuk pesanan ' . $order->o_orderNumber . ' telah diterima.',
                    (int) $order->booking_id,
                    (int) $order->order_id
                );

                return null;
            }

            $paid   = round((float) $order->o_amountPaid + (float) $pay->p_amountPaid, 2);
            $status = $paid >= (float) $order->o_totalPrice ? 'fully_paid' : 'deposit_paid';

            $update = ['o_amountPaid' => $paid, 'o_paymentStatus' => $status];
            $startedSewing = $order->o_status === 'fabric_received';
            if ($startedSewing) {
                $update['o_status'] = 'in_progress';
            }
            DB::table('orders')->where('order_id', $order->order_id)->update($update);

            DB::table('order_status_history')->insert([
                'order_id'      => $order->order_id,
                'osh_status'    => $update['o_status'] ?? $order->o_status,
                'osh_note'      => 'Pembayaran diterima (RM' . number_format($pay->p_amountPaid, 2) . ')',
                'osh_changedBy' => Auth::id(),
            ]);

            $this->notify(
                (int) $booking->customer_id,
                'Pembayaran diterima',
                'Pembayaran RM' . number_format($pay->p_amountPaid, 2) . ' untuk pesanan ' . $order->o_orderNumber . ' telah diterima.'
                    . ($startedSewing ? ' Pesanan kini dalam jahitan.' : ''),
                (int) $order->booking_id,
                (int) $order->order_id
            );

            return null;
        });

        if (!$error && $orderId) {
            $confirmedPayment = DB::table('payments')->where('payment_id', $paymentId)->first();
            if ($confirmedPayment && $confirmedPayment->p_splitType !== 'postage') {
                app(CustomerNotifier::class)->send((int) $orderId, 'bayaran_diterima', [
                    'amount' => $confirmedPayment->p_amountPaid,
                ]);
            }
        }

        return redirect()->route('tailor.orders.show', $orderId)
            ->with($error ? 'error' : 'success', $error ?: 'Pembayaran diterima.');
    }

    /** Tolak resit */
    public function reject(Request $request, int $paymentId)
    {
        $this->onlyTailor();

        $d = $request->validate(['reason' => ['required', 'string', 'max:255']], [
            'reason.required' => 'Sila nyatakan sebab penolakan.',
        ]);

        $orderId = null;
        $error   = DB::transaction(function () use ($paymentId, $d, &$orderId) {
            $pay = DB::table('payments')->where('payment_id', $paymentId)->lockForUpdate()->first();
            abort_if(!$pay, 404);
            $orderId = $pay->order_id;

            if ($pay->p_status !== 'pending') {
                return 'Pembayaran ini sudah disemak.';
            }

            DB::table('payments')->where('payment_id', $paymentId)->update([
                'p_status' => 'rejected',
                'p_rejectReason' => $d['reason'],
            ]);

            $order   = DB::table('orders')->where('order_id', $pay->order_id)->first();
            $booking = DB::table('bookings')->where('booking_id', $order->booking_id)->first();
            $this->notify(
                (int) $booking->customer_id,
                'Pembayaran ditolak',
                $d['reason'],
                (int) $order->booking_id,
                (int) $order->order_id
            );

            return null;
        });

        return redirect()->route('tailor.orders.show', $orderId)
            ->with($error ? 'error' : 'success', $error ?: 'Pembayaran ditolak. Pelanggan boleh membayar semula.');
    }
}
