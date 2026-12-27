<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\CustomerNotifier;
use App\Services\Notifier;

/** Orders (Pesanan): customer tracking + tailor order management. */
class OrderController extends Controller
{
    private const STEPS = ['Diluluskan', 'Pilihan kain', 'Kain diterima', 'Dalam jahitan', 'Siap', 'Selesai'];

    private const CURRENT = [
        'awaiting_fabric_choice' => 1,
        'awaiting_fabric'        => 2,
        'fabric_received'        => 3,
        'in_progress'            => 3,
        'finished'               => 5,
        'awaiting_collection'    => 5,
        'completed'              => 6,
    ];

    private function onlyCustomer(): void
    {
        abort_if(Auth::user()->u_role === 'tailor', 403, 'Halaman ini untuk pelanggan sahaja.');
    }

    private function onlyTailor(): void
    {
        abort_unless(Auth::user()->u_role === 'tailor', 403, 'Akses tukang jahit sahaja.');
    }

    private function notify(int $userId, string $title, ?string $msg, int $bookingId, int $orderId): void
    {
        app(Notifier::class)->send($userId, $title, $msg, $bookingId, $orderId);
    }

    private function hasMeasurements(int $orderId): bool
    {
        return DB::table('measurements')->where('order_id', $orderId)
            ->where(function ($q) {
                foreach (['m_chest', 'm_waist', 'm_hips', 'm_sleeveLength', 'm_shoulder', 'm_armhole', 'm_dressLength'] as $c) {
                    $q->orWhereNotNull($c);
                }
            })->exists();
    }

    private function customerOrder(int $orderId)
    {
        $order = DB::table('orders as o')
            ->join('bookings as b', 'b.booking_id', '=', 'o.booking_id')
            ->where('o.order_id', $orderId)
            ->where('b.customer_id', Auth::id())
            ->select('o.*', 'b.customer_id')
            ->first();

        abort_if(!$order, 404);

        return $order;
    }
    /** collection row + pickup slot, shared by both order pages */
    private function collectionData(int $orderId): array
    {
        return [
            'collection' => DB::table('order_collection')->where('order_id', $orderId)->first(),
            'pickupSlot' => DB::table('appointments as ap')
                ->join('availability_slots as sl', 'sl.slot_id', '=', 'ap.slot_id')
                ->where('ap.order_id', $orderId)->where('ap.ap_purpose', 'pickup')
                ->orderByDesc('ap.appointment_id')->select('sl.*', 'ap.ap_status')->first(),
        ];
    }

    /* ===================== CUSTOMER ===================== */

    public function index()
    {
        $this->onlyCustomer();

        $orders = DB::table('orders as o')
            ->join('bookings as b', 'b.booking_id', '=', 'o.booking_id')
            ->join('services as s', 's.service_id', '=', 'b.service_id')
            ->where('b.customer_id', Auth::id())
            ->where('o.o_status', '!=', 'completed')
            ->orderByDesc('o.o_createdAt')
            ->select('o.*', 'b.b_quantity', 'b.b_style', 's.sr_serviceName')
            ->get();

        $requests = DB::table('bookings as b')
            ->join('services as s', 's.service_id', '=', 'b.service_id')
            ->where('b.customer_id', Auth::id())
            ->whereIn('b.b_status', ['pending', 'rejected', 'cancelled'])
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')->from('orders as o')->whereColumn('o.booking_id', 'b.booking_id');
            })
            ->orderByDesc('b.b_createdAt')
            ->select('b.booking_id', 'b.b_status', 'b.b_createdAt', 'b.b_quantity', 'b.b_style', 's.sr_serviceName')
            ->get();

        return view('order.customer.index', compact('orders', 'requests'));
    }

    public function show(int $id)
    {
        $this->onlyCustomer();

        $order = DB::table('orders as o')
            ->join('bookings as b', 'b.booking_id', '=', 'o.booking_id')
            ->join('services as s', 's.service_id', '=', 'b.service_id')
            ->where('o.order_id', $id)
            ->where('b.customer_id', Auth::id())
            ->select('o.*', 'b.b_quantity', 'b.b_style', 'b.b_color', 'b.b_occasion', 's.sr_serviceName')
            ->first();

        abort_if(!$order, 404);

        $slot = DB::table('appointments as ap')
            ->join('availability_slots as sl', 'sl.slot_id', '=', 'ap.slot_id')
            ->where('ap.order_id', $id)
            ->where('ap.ap_purpose', 'fabric_measurement')
            ->orderByDesc('ap.appointment_id')
            ->select('sl.*', 'ap.ap_status')
            ->first();

        return view('order.customer.show', $this->collectionData($id) + [
            'order'    => $order,
            'fabric'   => DB::table('order_fabric')->where('order_id', $id)->first(),
            'slot'     => $slot,
            'history'  => DB::table('order_status_history')->where('order_id', $id)
                ->orderByDesc('osh_createdAt')->orderByDesc('history_id')->get(),
            'addons'   => DB::table('booking_addons')->where('booking_id', $order->booking_id)->get(),
            'payments' => DB::table('payments')->where('order_id', $id)->orderByDesc('payment_id')->get(),
            'steps'    => self::STEPS,
            'current'  => self::CURRENT[$order->o_status] ?? null,
        ]);
    }

    /** Show the customer's pickup or delivery options for a finished, paid order. */
    public function create(int $id)
    {
        $this->onlyCustomer();
        $order = $this->customerOrder($id);

        if (
            !in_array($order->o_status, ['finished', 'awaiting_collection'], true)
            || (float) $order->o_amountPaid < (float) $order->o_totalPrice
        ) {
            return redirect()->route('tracking.show', $id)
                ->with('error', 'Pilihan cara ambil hanya tersedia selepas pesanan siap dan bayaran penuh diterima.');
        }

        if (DB::table('order_collection')->where('order_id', $id)->exists()) {
            return redirect()->route('tracking.show', $id);
        }

        $today = now()->toDateString();
        $days = DB::table('availability_slots as sl')
            ->where('sl.s_isBooked', 0)
            ->whereNotExists(function ($q) {
                $q->selectRaw('1')->from('appointments as ap')->whereColumn('ap.slot_id', 'sl.slot_id');
            })
            ->where(function ($q) use ($today) {
                $q->where('sl.s_slotDate', '>', $today)
                    ->orWhere(function ($q2) use ($today) {
                        $q2->where('sl.s_slotDate', $today)->where('sl.s_startTime', '>', now()->format('H:i:s'));
                    });
            })
            ->where('sl.s_slotDate', '<=', now()->addDays(60)->toDateString())
            ->orderBy('sl.s_slotDate')->orderBy('sl.s_startTime')
            ->get()->groupBy('s_slotDate');

        $addresses = DB::table('user_addresses')->where('user_id', Auth::id())
            ->orderByDesc('ad_isDefault')->orderByDesc('address_id')->get();

        return view('order.customer.choose', compact('order', 'days', 'addresses'));
    }

    /** Save the customer's pickup appointment or delivery address. */
    public function store(Request $request, int $id)
    {
        $this->onlyCustomer();
        $order = $this->customerOrder($id);

        if (
            !in_array($order->o_status, ['finished', 'awaiting_collection'], true)
            || (float) $order->o_amountPaid < (float) $order->o_totalPrice
        ) {
            return redirect()->route('tracking.show', $id)
                ->with('error', 'Pesanan mesti siap dan dibayar penuh sebelum pilihan penghantaran dibuat.');
        }

        $data = $request->validate([
            'method' => ['required', 'in:self_pickup,post'],
            'slot_id' => ['required_if:method,self_pickup', 'nullable', 'integer', 'exists:availability_slots,slot_id'],
            'address_id' => ['required_if:method,post', 'nullable', 'integer', 'exists:user_addresses,address_id'],
        ]);

        $error = DB::transaction(function () use ($id, $data) {
            $lockedOrder = DB::table('orders')->where('order_id', $id)->lockForUpdate()->first();
            abort_if(!$lockedOrder, 404);

            if (DB::table('order_collection')->where('order_id', $id)->exists()) {
                return 'Pilihan cara ambil untuk pesanan ini sudah disimpan.';
            }

            $collection = [
                'order_id' => $id,
                'oc_method' => $data['method'],
                'oc_createdAt' => now(),
            ];

            if ($data['method'] === 'self_pickup') {
                $slot = DB::table('availability_slots')->where('slot_id', $data['slot_id'])->lockForUpdate()->first();
                if (
                    !$slot || $slot->s_isBooked || DB::table('appointments')->where('slot_id', $data['slot_id'])->exists()
                    || $slot->s_slotDate < now()->toDateString()
                    || ($slot->s_slotDate === now()->toDateString() && $slot->s_startTime <= now()->format('H:i:s'))
                ) {
                    return 'Slot ini sudah tidak tersedia. Sila pilih slot yang lain.';
                }

                $appointmentId = DB::table('appointments')->insertGetId([
                    'order_id' => $id,
                    'slot_id' => $slot->slot_id,
                    'ap_purpose' => 'pickup',
                    'ap_status' => 'booked',
                    'ap_createdAt' => now(),
                ], 'appointment_id');
                DB::table('availability_slots')->where('slot_id', $slot->slot_id)->update(['s_isBooked' => 1]);
                $collection['appointment_id'] = $appointmentId;
            } else {
                $address = DB::table('user_addresses')->where('address_id', $data['address_id'])
                    ->where('user_id', Auth::id())->first();
                if (!$address) {
                    return 'Alamat penghantaran tidak sah.';
                }

                $collection += [
                    'address_id' => $address->address_id,
                    'oc_recipientName' => $address->ad_recipientName,
                    'oc_recipientPhone' => $address->ad_phone,
                    'oc_shippingAddress' => implode(', ', array_filter([
                        $address->ad_line1,
                        $address->ad_line2,
                        $address->ad_postcode,
                        $address->ad_city,
                        $address->ad_state,
                    ])),
                ];
            }

            DB::table('order_collection')->insert($collection);
            DB::table('orders')->where('order_id', $id)->update(['o_status' => 'awaiting_collection']);
            DB::table('order_status_history')->insert([
                'order_id' => $id,
                'osh_status' => 'awaiting_collection',
                'osh_note' => $data['method'] === 'post' ? 'Pelanggan memilih penghantaran pos' : 'Pelanggan memilih ambil sendiri',
                'osh_changedBy' => Auth::id(),
            ]);

            return null;
        });

        if ($error) {
            return back()->withInput()->with('error', $error);
        }

        if ($data['method'] === 'self_pickup') {
            $pickup = DB::table('appointments as ap')
                ->join('availability_slots as sl', 'sl.slot_id', '=', 'ap.slot_id')
                ->where('ap.order_id', $id)->where('ap.ap_purpose', 'pickup')
                ->orderByDesc('ap.appointment_id')
                ->select('sl.s_slotDate', 'sl.s_startTime', 'sl.s_endTime')->first();
            $location = DB::table('shop_profile')->where('shop_id', 1)->value('sp_location') ?: 'kedai tukang jahit';

            if ($pickup) {
                app(CustomerNotifier::class)->send($id, 'pesanan_siap_diambil', [
                    'date' => Carbon::parse($pickup->s_slotDate)->locale('ms')->translatedFormat('j F Y'),
                    'time' => substr($pickup->s_startTime, 0, 5) . ' – ' . substr($pickup->s_endTime, 0, 5),
                    'location' => $location,
                ]);
            }
        }

        return redirect()->route('tracking.show', $id)->with('success', 'Pilihan cara ambil berjaya disimpan.');
    }

    /** Confirm receipt and complete the order. */
    public function confirm(int $id)
    {
        $this->onlyCustomer();
        $this->customerOrder($id);

        $error = DB::transaction(function () use ($id) {
            $order = DB::table('orders')->where('order_id', $id)->lockForUpdate()->first();
            $collection = DB::table('order_collection')->where('order_id', $id)->first();
            abort_if(!$collection, 404);

            if ($order->o_status !== 'awaiting_collection') {
                return 'Pesanan ini belum menunggu pengesahan penerimaan.';
            }
            if ($collection->oc_method === 'post' && !$collection->oc_trackingNum) {
                return 'Pengesahan hanya boleh dibuat selepas nombor penjejakan dimasukkan oleh tukang jahit.';
            }
            if ($collection->oc_confirmedAt) {
                return 'Penerimaan pesanan ini sudah disahkan.';
            }

            DB::table('order_collection')->where('order_id', $id)->update(['oc_confirmedAt' => now()]);
            DB::table('orders')->where('order_id', $id)->update([
                'o_status' => 'completed',
                'o_completedAt' => now(),
            ]);
            DB::table('order_status_history')->insert([
                'order_id' => $id,
                'osh_status' => 'completed',
                'osh_note' => 'Pelanggan mengesahkan penerimaan pesanan',
                'osh_changedBy' => Auth::id(),
            ]);

            return null;
        });

        if (!$error) {
            app(CustomerNotifier::class)->send($id, 'pesanan_selesai');
        }

        return redirect()->route('tracking.show', $id)->with(
            $error ? 'error' : 'success',
            $error ?: 'Penerimaan pesanan berjaya disahkan.'
        );
    }

    /* ===================== TAILOR ===================== */

    public function tailorIndex(Request $request)
    {
        $this->onlyTailor();

        $filter = $request->query('status', 'aktif');

        $q = DB::table('orders as o')
            ->join('bookings as b', 'b.booking_id', '=', 'o.booking_id')
            ->join('services as s', 's.service_id', '=', 'b.service_id')
            ->join('users as u', 'u.user_id', '=', 'b.customer_id')
            ->orderByDesc('o.o_createdAt')
            ->select('o.*', 'b.b_quantity', 's.sr_serviceName', 'u.u_name')
            ->selectRaw("(SELECT COUNT(*) FROM payments p WHERE p.order_id = o.order_id AND p.p_status = 'pending') AS pending_pay");

        if ($filter === 'aktif') {
            $q->whereNotIn('o.o_status', ['completed', 'cancelled']);
        } elseif (in_array($filter, ['completed', 'cancelled'], true)) {
            $q->where('o.o_status', $filter);
        }

        return view('order.tailor.index', [
            'orders' => $q->paginate(15)->withQueryString(),
            'filter' => $filter,
        ]);
    }

    public function tailorShow(int $id)
    {
        $this->onlyTailor();

        $order = DB::table('orders as o')
            ->join('bookings as b', 'b.booking_id', '=', 'o.booking_id')
            ->join('services as s', 's.service_id', '=', 'b.service_id')
            ->join('users as u', 'u.user_id', '=', 'b.customer_id')
            ->where('o.order_id', $id)
            ->select('o.*', 'b.b_quantity', 'b.b_style', 'b.b_color', 'b.b_occasion', 's.sr_serviceName', 'u.u_name', 'u.u_phone')
            ->first();

        abort_if(!$order, 404);

        return view('order.tailor.show', $this->collectionData($id) + [
            'order'    => $order,
            'fabric'   => DB::table('order_fabric')->where('order_id', $id)->first(),
            'slot'     => DB::table('appointments as ap')
                ->join('availability_slots as sl', 'sl.slot_id', '=', 'ap.slot_id')
                ->where('ap.order_id', $id)->where('ap.ap_purpose', 'fabric_measurement')
                ->orderByDesc('ap.appointment_id')->select('sl.*', 'ap.ap_status')->first(),
            'payments' => DB::table('payments')->where('order_id', $id)->orderByDesc('payment_id')->get(),
            'history'  => DB::table('order_status_history')->where('order_id', $id)
                ->orderByDesc('osh_createdAt')->orderByDesc('history_id')->get(),
            'addons'   => DB::table('booking_addons')->where('booking_id', $order->booking_id)->get(),
            'measured' => DB::table('measurements as m')->where('m.order_id', $id)
                ->whereRaw('COALESCE(m.m_chest, m.m_waist, m.m_hips, m.m_sleeveLength, m.m_shoulder, m.m_armhole, m.m_dressLength) IS NOT NULL')
                ->exists(),
            'measured' => $this->hasMeasurements($id),
        ]);
    }

    /** Set / update the expected finish date. A later date marks the order as delayed. */
    public function setExpected(Request $request, int $id)
    {
        $this->onlyTailor();

        $d = $request->validate([
            'expected_date' => ['required', 'date', 'after_or_equal:today'],
            'reason'        => ['nullable', 'string', 'max:200'],
        ], [
            'expected_date.required'       => 'Sila pilih tarikh siap.',
            'expected_date.after_or_equal' => 'Tarikh siap tidak boleh sebelum hari ini.',
        ]);

        $error = DB::transaction(function () use ($id, $d) {
            $order = DB::table('orders')->where('order_id', $id)->lockForUpdate()->first();
            abort_if(!$order, 404);

            if ($order->o_status !== 'in_progress') {
                return 'Tarikh siap hanya boleh dikemas kini semasa pesanan dalam proses jahitan.';
            }

            $new = Carbon::parse($d['expected_date'])->startOfDay();
            $old = $order->o_expectedCompletion ? Carbon::parse($order->o_expectedCompletion)->startOfDay() : null;

            $update  = ['o_expectedCompletion' => $new->toDateString()];
            $delayed = false;

            if ($order->o_originalCompletion === null) {
                $update['o_originalCompletion'] = $new->toDateString();
            }
            if ($old && $new->gt($old)) {
                $delayed = true;
                $update['o_isDelayed']  = 1;
                $update['o_delayCount'] = $order->o_delayCount + 1;
            }

            DB::table('orders')->where('order_id', $id)->update($update);

            $note = ($delayed ? 'Pesanan dilewatkan. Jangkaan siap baharu ' : 'Jangkaan siap ')
                . $new->format('d M Y') . (!empty($d['reason']) ? ' (' . $d['reason'] . ')' : '');

            DB::table('order_status_history')->insert([
                'order_id' => $id,
                'osh_status' => 'in_progress',
                'osh_note' => $note,
                'osh_changedBy' => Auth::id(),
            ]);

            $booking = DB::table('bookings')->where('booking_id', $order->booking_id)->first();
            $this->notify(
                (int) $booking->customer_id,
                $delayed ? 'Pesanan dilewatkan' : 'Jangkaan siap dikemas kini',
                $note . ' untuk pesanan ' . $order->o_orderNumber . '.',
                (int) $order->booking_id,
                $id
            );

            return null;
        });

        return back()->with($error ? 'error' : 'success', $error ?: 'Tarikh siap dikemas kini.');
    }

    /** "Order siap" (requires measurements) */
    public function finish(int $id)
    {
        $this->onlyTailor();

        $error = DB::transaction(function () use ($id) {
            $order = DB::table('orders')->where('order_id', $id)->lockForUpdate()->first();
            abort_if(!$order, 404);

            if ($order->o_status !== 'in_progress') {
                return 'Hanya pesanan yang sedang dijahit boleh ditandakan siap.';
            }
            if (!$this->hasMeasurements($id)) {
                return 'Sila masukkan ukuran pelanggan dahulu sebelum menandakan pesanan siap.';
            }
            $measured = DB::table('measurements as m')
                ->where('m.order_id', $id)
                ->whereRaw('COALESCE(m.m_chest, m.m_waist, m.m_hips, m.m_sleeveLength, m.m_shoulder, m.m_armhole, m.m_dressLength) IS NOT NULL')
                ->exists();

            if (!$measured) {
                return 'Sila isi ukuran pelanggan dahulu sebelum menandakan pesanan siap.';
            }

            DB::table('orders')->where('order_id', $id)->update(['o_status' => 'finished', 'o_finishedAt' => now()]);

            DB::table('order_status_history')->insert([
                'order_id' => $id,
                'osh_status' => 'finished',
                'osh_note' => 'Pesanan siap',
                'osh_changedBy' => Auth::id(),
            ]);

            $balance = round((float) $order->o_totalPrice - (float) $order->o_amountPaid, 2);
            $msg = $balance > 0
                ? 'Pesanan ' . $order->o_orderNumber . ' siap. Sila jelaskan baki RM' . number_format($balance, 2) . ' kemudian pilih cara ambil order.'
                : 'Pesanan ' . $order->o_orderNumber . ' siap. Sila pilih cara ambil order.';

            $booking = DB::table('bookings')->where('booking_id', $order->booking_id)->first();
            $this->notify((int) $booking->customer_id, 'Pesanan siap', $msg, (int) $order->booking_id, $id);

            return null;
        });

        if (!$error) {
            $o = DB::table('orders')->where('order_id', $id)->first();
            app(CustomerNotifier::class)->send($id, 'pesanan_siap', [
                'balance' => round((float) $o->o_totalPrice - (float) $o->o_amountPaid, 2),
            ]);
        }

        return back()->with($error ? 'error' : 'success', $error ?: 'Pesanan ditandakan siap.');
    }

    /** Set or update the postage fee before the customer pays for delivery. */
    public function setPostage(Request $request, int $id)
    {
        $this->onlyTailor();
        $data = $request->validate(['fee' => ['required', 'numeric', 'min:0.01', 'max:99999999.99']]);

        $error = DB::transaction(function () use ($id, $data) {
            $order = DB::table('orders')->where('order_id', $id)->lockForUpdate()->first();
            abort_if(!$order, 404);
            $collection = DB::table('order_collection')->where('order_id', $id)->lockForUpdate()->first();

            if ($order->o_status !== 'awaiting_collection' || !$collection || $collection->oc_method !== 'post') {
                return 'Kos pos hanya boleh ditetapkan untuk pesanan pos yang menunggu pengambilan.';
            }

            $paymentExists = DB::table('payments')->where('order_id', $id)
                ->where('p_splitType', 'postage')->whereIn('p_status', ['pending', 'confirmed'])->exists();
            if ($paymentExists) {
                return 'Kos pos tidak boleh diubah selepas pelanggan menghantar bayaran.';
            }

            DB::table('order_collection')->where('order_id', $id)->update([
                'oc_postageFee' => round((float) $data['fee'], 2),
            ]);
            $booking = DB::table('bookings')->where('booking_id', $order->booking_id)->first();
            $this->notify(
                (int) $booking->customer_id,
                'Kos pos ditetapkan',
                'Kos pos untuk pesanan ' . $order->o_orderNumber . ' ialah RM' . number_format((float) $data['fee'], 2) . '.',
                (int) $order->booking_id,
                $id
            );

            return null;
        });
        if (!$error) {
            app(CustomerNotifier::class)->send($id, 'bayaran_diperlukan', [
                'payment_type' => 'kos pos',
                'amount'       => number_format((float) $data['fee'], 2),
                'link'         => route('tracking.show', $id),
            ]);
        }

        return back()->with($error ? 'error' : 'success', $error ?: 'Kos pos berjaya disimpan.');
    }

    /** Save courier and tracking details after the postage payment is confirmed. */
    public function setTracking(Request $request, int $id)
    {
        $this->onlyTailor();
        $data = $request->validate([
            'courier_name' => ['nullable', 'string', 'max:60'],
            'tracking' => ['required', 'string', 'max:60'],
        ]);

        $error = DB::transaction(function () use ($id, $data) {
            $order = DB::table('orders')->where('order_id', $id)->lockForUpdate()->first();
            abort_if(!$order, 404);
            $collection = DB::table('order_collection')->where('order_id', $id)->lockForUpdate()->first();

            if ($order->o_status !== 'awaiting_collection' || !$collection || $collection->oc_method !== 'post') {
                return 'Maklumat tracking hanya boleh disimpan untuk pesanan pos yang menunggu pengambilan.';
            }

            $postagePaid = DB::table('payments')->where('order_id', $id)
                ->where('p_splitType', 'postage')->where('p_status', 'confirmed')->exists();
            if (!$postagePaid) {
                return 'Bayaran kos pos perlu disahkan sebelum maklumat tracking disimpan.';
            }

            DB::table('order_collection')->where('order_id', $id)->update([
                'oc_courierName' => $data['courier_name'] ?: null,
                'oc_trackingNum' => $data['tracking'],
            ]);
            $booking = DB::table('bookings')->where('booking_id', $order->booking_id)->first();
            $this->notify(
                (int) $booking->customer_id,
                'Pesanan telah dipos',
                'Pesanan ' . $order->o_orderNumber . ' telah dipos.'
                    . ($data['courier_name'] ? ' Kurier: ' . $data['courier_name'] . '.' : '')
                    . ' Nombor tracking: ' . $data['tracking'] . '.',
                (int) $order->booking_id,
                $id
            );

            return null;
        });
        if (!$error) {
            app(CustomerNotifier::class)->send($id, 'pesanan_dipos', [
                'courier'  => $data['courier_name'] ?? null,
                'tracking' => $data['tracking'],
            ]);
        }

        return back()->with($error ? 'error' : 'success', $error ?: 'Maklumat tracking berjaya disimpan.');
    }
}
