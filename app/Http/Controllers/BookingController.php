<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use App\Services\CustomerNotifier;
use App\Services\Notifier;
use App\Services\Sms\SmsSender;

/**
 * Handles the booking request flow (Permintaan Tempahan):
 *   customer : create / store / list / show / cancel
 *   tailor   : list / show / approve (creates the order) / reject
 *
 * Uses the query builder because the schema uses custom PK and prefixed column
 * names (b_status, o_orderNumber ...). Works without Eloquent models.
 */
class BookingController extends Controller
{
    /* ===================================================================
     |  helpers
     * =================================================================== */

    private function isTailor(): bool
    {
        return Auth::user()->u_role === 'tailor';
    }

    private function onlyCustomer(): void
    {
        abort_if($this->isTailor(), 403, 'Hanya pelanggan boleh membuat tempahan.');
        abort_unless(Auth::user()->u_isActive, 403, 'Akaun anda tidak aktif. Hubungi tukang jahit untuk bantuan.');
    }

    private function onlyTailor(): void
    {
        abort_unless($this->isTailor(), 403, 'Akses tukang jahit sahaja.');
    }

    private function shop()
    {
        return DB::table('shop_profile')->where('shop_id', 1)->first();
    }

    private function notify(int $userId, string $title, ?string $message, ?int $bookingId = null, ?int $orderId = null): void
    {
        app(Notifier::class)->send($userId, $title, $message, $bookingId, $orderId);
    }

    /** TJ-2026-0001 style; call inside a transaction. */
    private function nextOrderNumber(): string
    {
        $prefix = 'TJ-' . now()->year . '-';

        $last = DB::table('orders')
            ->where('o_orderNumber', 'like', $prefix . '%')
            ->orderByDesc('o_orderNumber')
            ->lockForUpdate()
            ->value('o_orderNumber');

        $next = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Unread chat messages per booking for the current user: [booking_id => count].
     * (Messages sent by the other side that have no msg_readAt yet.)
     */
    private function unreadByBooking(array $bookingIds): array
    {
        if (empty($bookingIds) || !Schema::hasTable('messages')) {
            return [];
        }

        return DB::table('messages')
            ->whereIn('booking_id', $bookingIds)
            ->where('sender_id', '!=', Auth::id())
            ->whereNull('msg_readAt')
            ->groupBy('booking_id')
            ->selectRaw('booking_id, COUNT(*) as c')
            ->pluck('c', 'booking_id')
            ->map(fn($c) => (int) $c)
            ->all();
    }

    /**
     * WhatsApp the tailor about a new booking request.
     * Never throws: a messaging failure must not break the booking itself.
     */
    private function notifyTailorOfNewBooking(int $tailorUserId, int $bookingId): void
    {
        try {
            $tailor = DB::table('users')->where('user_id', $tailorUserId)->first();

            if ($tailor && $tailor->u_phone) {
                app(SmsSender::class)->send(
                    $tailor->u_phone,
                    'JahitCo: permintaan tempahan baharu daripada ' . Auth::user()->u_name
                        . ' (#' . $bookingId . '). Sila semak di papan pemuka.'
                );
            }
        } catch (\Throwable $e) {
            Log::error('Tailor notification failed: ' . $e->getMessage());
        }
    }

    /* ===================================================================
     |  CUSTOMER
     * =================================================================== */

    /** My bookings */
    public function index(Request $request)
    {
        $this->onlyCustomer();

        $bookings = DB::table('bookings as b')
            ->join('services as s', 's.service_id', '=', 'b.service_id')
            ->leftJoin('orders as o', 'o.booking_id', '=', 'b.booking_id')
            ->where('b.customer_id', Auth::id())
            ->orderByDesc('b.b_createdAt')
            ->select('b.*', 's.sr_serviceName', 'o.order_id', 'o.o_orderNumber', 'o.o_status')
            ->get();

        $statuses = [
            'review' => 'Menunggu semakan',
            'fabric' => 'Urusan kain',
            'sewing' => 'Dalam jahitan',
            'collection' => 'Siap / Penyerahan',
            'completed' => 'Selesai',
            'closed' => 'Ditolak / Dibatalkan',
        ];
        $groups = [
            'review' => ['pending'],
            'fabric' => ['approved', 'awaiting_fabric_choice', 'awaiting_fabric', 'fabric_received'],
            'sewing' => ['in_progress'],
            'collection' => ['finished', 'awaiting_collection'],
            'completed' => ['completed'],
            'closed' => ['rejected', 'cancelled'],
        ];
        $status = (string) $request->query('status', 'all');
        if (!isset($statuses[$status])) $status = 'all';
        $counts = collect($groups)->map(fn ($values) => $bookings->filter(
            fn ($booking) => in_array($booking->o_status ?: $booking->b_status, $values, true)
        )->count());
        $unread = $this->unreadByBooking($bookings->pluck('booking_id')->all());
        $visibleBookings = $status === 'all' ? $bookings : $bookings->filter(
            fn ($booking) => in_array($booking->o_status ?: $booking->b_status, $groups[$status], true)
        );

        return view('bookings.customer.index', compact('bookings', 'visibleBookings', 'statuses', 'status', 'counts', 'unread'));
    }

    /** Booking form. Always opens; submit is disabled until the shop profile is complete. */
    public function create()
    {
        $this->onlyCustomer();

        $shop = $this->shop();
        $open = $shop && $shop->sp_profileCompleted;

        $services = DB::table('services')
            ->where('sr_isActive', 1)
            ->orderBy('sr_serviceName')
            ->get();

        $extraPhotos = DB::table('service_portfolio_photos')
            ->whereIn('service_id', $services->pluck('service_id'))
            ->orderBy('sort_order')->get()->groupBy('service_id');
        $services->each(function ($service) use ($extraPhotos) {
            $service->portfolioPhotos = collect([$service->sr_referencePhoto])
                ->merge(($extraPhotos[$service->service_id] ?? collect())->pluck('photo_path'))
                ->filter()->take(10)->values();
        });

        $addons = DB::table('addons')
            ->where('ao_isActive', 1)
            ->orderBy('ao_name')
            ->get();

        return view('bookings.customer.create', compact('services', 'shop', 'open', 'addons'));
    }

    public function store(Request $request)
    {
        $this->onlyCustomer();

        $shop = $this->shop();
        if (!$shop || !$shop->sp_profileCompleted) {
            return back()->with('error', 'Tempahan belum dibuka.');
        }
        $data = $request->validate([
            'service_id'      => ['required', 'integer', 'exists:services,service_id'],
            'style'           => ['nullable', 'string', 'max:150'],
            'color'           => ['nullable', 'string', 'max:80'],
            'requested_date'  => ['nullable', 'date', 'after_or_equal:today'],
            'quantity'        => ['required', 'integer', 'min:1', 'max:20'],
            'notes'           => ['nullable', 'string', 'max:2000'],
            'reference_image' => ['nullable', 'image', 'max:4096'],
            'addons'          => ['nullable', 'array'],
            'addons.*'        => ['integer', 'exists:addons,addon_id'],
        ], [
            'service_id.required'   => 'Sila pilih servis.',
            'quantity.required'     => 'Sila masukkan kuantiti.',
            'reference_image.image' => 'Fail rujukan mesti gambar.',
            'reference_image.max'   => 'Gambar rujukan maksimum 4MB.',
        ]);

        // service must be active
        $active = DB::table('services')
            ->where('service_id', $data['service_id'])->where('sr_isActive', 1)->exists();
        if (!$active) {
            return back()->withInput()->with('error', 'Servis ini tidak lagi tersedia.');
        }

        $imagePath = $request->hasFile('reference_image')
            ? $request->file('reference_image')->store('booking-references', 'public')
            : null;

        $bookingId = DB::transaction(function () use ($data, $imagePath, $shop) {
            $id = DB::table('bookings')->insertGetId([
                'customer_id'      => Auth::id(),
                'service_id'       => $data['service_id'],
                'b_style'          => $data['style'] ?? null,
                'b_color'          => $data['color'] ?? null,
                'b_requestedCompletion' => $data['requested_date'] ?? null,
                'b_quantity'       => $data['quantity'],
                'b_notes'          => $data['notes'] ?? null,
                'b_referenceImage' => $imagePath,
                'b_status'         => 'pending',
            ]);

            // copy the chosen add-ons (name + price snapshot, so later price changes don't affect this booking)
            if (!empty($data['addons'])) {
                $chosen = DB::table('addons')
                    ->whereIn('addon_id', $data['addons'])
                    ->where('ao_isActive', 1)
                    ->get();

                foreach ($chosen as $a) {
                    DB::table('booking_addons')->insert([
                        'booking_id'  => $id,
                        'addon_id'    => $a->addon_id,
                        'ba_name'     => $a->ao_name,
                        'ba_price'    => $a->ao_price,
                        'ba_perPiece' => $a->ao_perPiece,
                    ]);
                }
            }

            $this->notify(
                (int) $shop->user_id,
                'Permintaan tempahan baharu',
                Auth::user()->u_name . ' menghantar permintaan tempahan.',
                $id
            );

            return $id;
        });

        // WhatsApp the tailor (outside the transaction; failures are logged, not thrown)
        $this->notifyTailorOfNewBooking((int) $shop->user_id, (int) $bookingId);

        return redirect()->route('bookings.show', $bookingId)
            ->with('success', 'Permintaan dihantar. Tunggu tukang jahit menyemak tempahan anda.');
    }

    /** Customer cancels while still pending */
    public function cancel(int $id)
    {
        $this->onlyCustomer();

        $shop = $this->shop();

        $result = DB::transaction(function () use ($id, $shop) {
            $booking = DB::table('bookings')
                ->where('booking_id', $id)
                ->where('customer_id', Auth::id())
                ->lockForUpdate()
                ->first();

            abort_if(!$booking, 404);

            if ($booking->b_status !== 'pending') {
                return false;
            }

            DB::table('bookings')->where('booking_id', $id)->update(['b_status' => 'cancelled']);

            $this->notify(
                (int) $shop->user_id,
                'Tempahan dibatalkan',
                Auth::user()->u_name . ' membatalkan permintaan tempahan #' . $id . '.',
                $id
            );

            return true;
        });

        return $result
            ? back()->with('success', 'Permintaan tempahan dibatalkan.')
            : back()->with('error', 'Hanya tempahan yang masih menunggu boleh dibatalkan.');
    }

    /* ===================================================================
     |  SHARED: show (customer sees own, tailor sees all)
     * =================================================================== */

    public function show(int $id)
    {
        $booking = DB::table('bookings as b')
            ->join('services as s', 's.service_id', '=', 'b.service_id')
            ->join('users as u', 'u.user_id', '=', 'b.customer_id')
            ->leftJoin('orders as o', 'o.booking_id', '=', 'b.booking_id')
            ->where('b.booking_id', $id)
            ->select(
                'b.*',
                's.sr_serviceName',
                's.sr_startPrice',
                'u.u_name',
                'u.u_phone',
                'o.order_id',
                'o.o_orderNumber',
                'o.o_status',
                'o.o_totalPrice',
                'o.o_depositAmount',
                'o.o_paymentStatus',
                'o.o_expectedCompletion'
            )
            ->first();

        abort_if(!$booking, 404);

        if (!$this->isTailor()) {
            abort_unless((int) $booking->customer_id === (int) Auth::id(), 403);
        }

        $shop = $this->shop();

        // the tailor's approval popup needs this
        // add-ons the customer ticked
        $addons = collect();
        if (Schema::hasTable('booking_addons') && Schema::hasColumn('booking_addons', 'ba_name')) {
            $addons = DB::table('booking_addons')->where('booking_id', $id)->get();
        }

        $unread = (int) ($this->unreadByBooking([$id])[$id] ?? 0);

        return view(
            $this->isTailor() ? 'bookings.tailor.show' : 'bookings.customer.show',
            compact('booking', 'shop', 'addons', 'unread')
        );
    }

    /* ===================================================================
     |  TAILOR
     * =================================================================== */

    public function tailorIndex(Request $request)
    {
        $this->onlyTailor();

        $status = $request->query('status', 'pending');

        $query = DB::table('bookings as b')
            ->join('services as s', 's.service_id', '=', 'b.service_id')
            ->join('users as u', 'u.user_id', '=', 'b.customer_id')
            ->orderByDesc('b.b_createdAt')
            ->select('b.*', 's.sr_serviceName', 'u.u_name');

        if (in_array($status, ['pending', 'approved', 'rejected', 'cancelled'], true)) {
            $query->where('b.b_status', $status);
        }

        $bookings = $query->paginate(15)->withQueryString();

        return view('bookings.tailor.index', compact('bookings', 'status'));
    }

    /** Approve = create the order (Pesanan) with pricing from the popup */
    public function approve(Request $request, int $id)
    {
        $this->onlyTailor();

        $shop = $this->shop();

        $rules = [
            'total_price'   => ['required', 'numeric', 'min:1', 'max:99999999'],
            'expected_date' => ['nullable', 'date', 'after_or_equal:today'],
        ];

        // deposit only applies when the shop allows deposit_or_full
        if ($shop->sp_paymentType === 'deposit_or_full') {
            $rules['deposit_amount'] = ['nullable', 'numeric', 'min:1', 'lt:total_price'];
        }

        $data = $request->validate($rules, [
            'total_price.required'         => 'Sila masukkan jumlah harga.',
            'deposit_amount.lt'            => 'Deposit mesti kurang daripada jumlah harga.',
            'expected_date.after_or_equal' => 'Tarikh siap tidak boleh sebelum hari ini.',
        ]);

        $depositAmount = $shop->sp_paymentType === 'deposit_or_full'
            ? ($data['deposit_amount'] ?? null)
            : null;

        $error   = null;
        $orderId = null;

        DB::transaction(function () use ($id, $shop, $data, $depositAmount, &$error, &$orderId) {
            $booking = DB::table('bookings')->where('booking_id', $id)->lockForUpdate()->first();
            abort_if(!$booking, 404);

            if ($booking->b_status !== 'pending') {
                $error = 'Tempahan ini sudah dijawab atau dibatalkan.';
                return;
            }

            $expected = $data['expected_date'] ?? $booking->b_requestedCompletion;

            $orderId = DB::table('orders')->insertGetId([
                'booking_id'           => $id,
                'o_orderNumber'        => $this->nextOrderNumber(),
                'o_status'             => 'awaiting_fabric_choice',
                'o_totalPrice'         => $data['total_price'],
                'o_depositAmount'      => $depositAmount,
                'o_expectedCompletion' => $expected,
                'o_originalCompletion' => $expected,
            ]);

            DB::table('bookings')->where('booking_id', $id)->update([
                'b_status'      => 'approved',
                'b_respondedAt' => now(),
            ]);

            DB::table('order_status_history')->insert([
                'order_id'      => $orderId,
                'osh_status'    => 'awaiting_fabric_choice',
                'osh_note'      => 'Tempahan diluluskan',
                'osh_changedBy' => Auth::id(),
            ]);

            $this->notify(
                (int) $booking->customer_id,
                'Tempahan diluluskan',
                'Sila buat Pilihan Kain untuk meneruskan pesanan anda.',
                $id,
                $orderId
            );
        });

        if ($error) {
            return back()->withInput()->with('error', $error);
        }

        // WhatsApp: tell the customer to choose their fabric option
        app(CustomerNotifier::class)->send((int) $orderId, 'pilih_kain', [
            'link' => route('tracking.show', $orderId),
        ]);

        return redirect()->route('tailor.bookings.show', $id)
            ->with('success', 'Tempahan diluluskan dan pesanan telah dicipta.');
    }

    public function reject(Request $request, int $id)
    {
        $this->onlyTailor();

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'reason.required' => 'Sila nyatakan sebab penolakan.',
        ]);

        $ok = DB::transaction(function () use ($id, $data) {
            $booking = DB::table('bookings')->where('booking_id', $id)->lockForUpdate()->first();
            abort_if(!$booking, 404);

            if ($booking->b_status !== 'pending') {
                return false;
            }

            DB::table('bookings')->where('booking_id', $id)->update([
                'b_status'          => 'rejected',
                'b_rejectionReason' => $data['reason'],
                'b_respondedAt'     => now(),
            ]);

            $this->notify(
                (int) $booking->customer_id,
                'Tempahan ditolak',
                $data['reason'],
                $id
            );

            return true;
        });

        return $ok
            ? redirect()->route('tailor.bookings.index')->with('success', 'Tempahan ditolak.')
            : back()->with('error', 'Tempahan ini sudah dijawab atau dibatalkan.');
    }
}
