<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use App\Models\User;
use App\Services\Notifier;
use App\Services\CustomerNotifier;

/**
 * "Slot masa": the tailor opens time slots (availability_slots).
 * Customers pick a free slot to drop off fabric, bring a sample garment,
 * or be measured at the shop (appointments.ap_purpose = fabric_measurement).
 */
class SlotController extends Controller
{
    private const MAX_DAYS_PER_RUN  = 62;
    private const MAX_SLOTS_PER_RUN = 600;

    private function onlyTailor(): void
    {
        abort_unless(Auth::user()->u_role === 'tailor', 403, 'Akses tukang jahit sahaja.');
    }

    /** Slots that can be deleted: not booked and never linked to an appointment. */
    private function deletable()
    {
        return DB::table('availability_slots')
            ->where('s_isBooked', 0)
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('appointments')
                    ->whereColumn('appointments.slot_id', 'availability_slots.slot_id');
            });
    }

    /* ------------------------------------------------------------------ */

    public function index(Request $request)
    {
        $this->onlyTailor();

        // ?bulan=YYYY-MM (defaults to the current month)
        try {
            $month = Carbon::createFromFormat('Y-m-d', ($request->query('bulan') ?: now()->format('Y-m')) . '-01')->startOfMonth();
        } catch (\Throwable $e) {
            $month = now()->startOfMonth();
        }

        $rows = DB::table('availability_slots as sl')
            ->leftJoin('appointments as ap', function ($j) {
                $j->on('ap.slot_id', '=', 'sl.slot_id')->where('ap.ap_status', '=', 'booked');
            })
            ->leftJoin('orders as o', 'o.order_id', '=', 'ap.order_id')
            ->leftJoin('bookings as b', 'b.booking_id', '=', 'o.booking_id')
            ->leftJoin('users as u', 'u.user_id', '=', 'b.customer_id')
            ->whereBetween('sl.s_slotDate', [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()])
            ->orderBy('sl.s_slotDate')
            ->orderBy('sl.s_startTime')
            ->select('sl.*', 'ap.ap_purpose', 'o.o_orderNumber', 'o.booking_id', 'u.u_name')
            ->get();

        $stats = [
            'total'     => $rows->count(),
            'available' => $rows->where('s_isBooked', 0)->count(),
            'booked'    => $rows->where('s_isBooked', 1)->count(),
        ];

        $days = $rows->groupBy('s_slotDate');

        return view('booking-slot.tailor.index', [
            'days'  => $days,
            'stats' => $stats,
            'month' => $month,
            'prev'  => $month->copy()->subMonth()->format('Y-m'),
            'next'  => $month->copy()->addMonth()->format('Y-m'),
        ]);
    }

    /** Tailor calendar of confirmed appointments, grouped by their booked date. */
    public function appointments(Request $request)
    {
        $this->onlyTailor();

        $monthValue = (string) $request->query('bulan', now()->format('Y-m'));
        try {
            $month = preg_match('/^\d{4}-\d{2}$/', $monthValue)
                ? Carbon::createFromFormat('Y-m-d', $monthValue . '-01')->startOfMonth()
                : now()->startOfMonth();
        } catch (\Throwable $e) {
            $month = now()->startOfMonth();
        }

        $appointments = DB::table('appointments as ap')
            ->join('availability_slots as sl', 'sl.slot_id', '=', 'ap.slot_id')
            ->join('orders as o', 'o.order_id', '=', 'ap.order_id')
            ->join('bookings as b', 'b.booking_id', '=', 'o.booking_id')
            ->join('users as u', 'u.user_id', '=', 'b.customer_id')
            ->where('ap.ap_status', 'booked')
            ->whereBetween('sl.s_slotDate', [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()])
            ->orderBy('sl.s_slotDate')->orderBy('sl.s_startTime')
            ->select('ap.appointment_id', 'ap.ap_purpose', 'sl.s_slotDate', 'sl.s_startTime', 'sl.s_endTime', 'o.o_orderNumber', 'b.booking_id', 'u.u_name')
            ->get()
            ->groupBy('s_slotDate');

        $calendarStart = $month->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $calendarEnd = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        $calendarDays = [];
        for ($day = $calendarStart->copy(); $day->lte($calendarEnd); $day->addDay()) {
            $date = $day->toDateString();
            $calendarDays[] = [
                'date' => $day->copy(),
                'inMonth' => $day->month === $month->month,
                'appointments' => $appointments->get($date, collect()),
            ];
        }

        $feedUrl = URL::signedRoute('tailor.appointments.feed', ['user' => Auth::id()]);

        return view('booking-slot.tailor.appointments', [
            'month' => $month,
            'calendarDays' => $calendarDays,
            'appointmentCount' => $appointments->flatten(1)->count(),
            'prev' => $month->copy()->subMonth()->format('Y-m'),
            'next' => $month->copy()->addMonth()->format('Y-m'),
            'feedUrl' => $feedUrl,
        ]);
    }

    /** Private, signed iCalendar feed for phone and desktop calendar subscriptions. */
    public function appointmentsFeed(int $user)
    {
        User::query()->where('user_id', $user)->where('u_role', 'tailor')->firstOrFail();

        $appointments = DB::table('appointments as ap')
            ->join('availability_slots as sl', 'sl.slot_id', '=', 'ap.slot_id')
            ->join('orders as o', 'o.order_id', '=', 'ap.order_id')
            ->join('bookings as b', 'b.booking_id', '=', 'o.booking_id')
            ->join('users as u', 'u.user_id', '=', 'b.customer_id')
            ->where('ap.ap_status', 'booked')
            ->where('sl.s_slotDate', '>=', now()->toDateString())
            ->orderBy('sl.s_slotDate')->orderBy('sl.s_startTime')
            ->select('ap.appointment_id', 'ap.ap_purpose', 'sl.s_slotDate', 'sl.s_startTime', 'sl.s_endTime', 'o.o_orderNumber', 'u.u_name')
            ->get();

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//JahitCo//Tailor Appointments//MS',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:JahitCo · Tempahan',
            'X-WR-TIMEZONE:' . config('app.timezone', 'Asia/Kuala_Lumpur'),
        ];

        foreach ($appointments as $appointment) {
            $start = Carbon::parse($appointment->s_slotDate . ' ' . $appointment->s_startTime)->utc();
            $end = Carbon::parse($appointment->s_slotDate . ' ' . $appointment->s_endTime)->utc();
            $purpose = $appointment->ap_purpose === 'pickup' ? 'Ambil pesanan' : 'Kain & ukuran';
            $lines = array_merge($lines, [
                'BEGIN:VEVENT',
                'UID:appointment-' . $appointment->appointment_id . '@jahitco',
                'DTSTAMP:' . now()->utc()->format('Ymd\THis\Z'),
                'DTSTART:' . $start->format('Ymd\THis\Z'),
                'DTEND:' . $end->format('Ymd\THis\Z'),
                'SUMMARY:' . $this->escapeCalendarText($purpose . ' · ' . $appointment->o_orderNumber),
                'DESCRIPTION:' . $this->escapeCalendarText('Pelanggan: ' . $appointment->u_name . ' / Rujukan: ' . $appointment->o_orderNumber),
                'END:VEVENT',
            ]);
        }

        $lines[] = 'END:VCALENDAR';

        return response(implode("\r\n", $lines) . "\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="jahitco-tempahan.ics"',
            'Cache-Control' => 'private, no-cache, must-revalidate',
        ]);
    }

    private function escapeCalendarText(string $value): string
    {
        return str_replace(["\\", ";", ",", "\r\n", "\n", "\r"], ["\\\\", "\\;", "\\,", "\\n", "\\n", "\\n"], $value);
    }

    public function store(Request $request)
    {
        $this->onlyTailor();

        $data = $request->validate([
            'date_from'    => ['required', 'date', 'after_or_equal:today'],
            'date_to'      => ['nullable', 'date', 'after_or_equal:date_from'],
            'start_time'   => ['required', 'date_format:H:i'],
            'end_time'     => ['required', 'date_format:H:i', 'after:start_time'],
            'slot_minutes' => ['required', 'in:15,30,45,60,90,120'],
        ], [
            'date_from.required'         => 'Sila pilih tarikh.',
            'date_from.after_or_equal'   => 'Tarikh tidak boleh sebelum hari ini.',
            'date_to.after_or_equal'     => 'Tarikh akhir mesti selepas tarikh mula.',
            'start_time.required'        => 'Sila pilih masa mula.',
            'end_time.required'          => 'Sila pilih masa tamat.',
            'end_time.after'             => 'Masa tamat mesti selepas masa mula.',
            'slot_minutes.required'      => 'Sila pilih tempoh setiap slot.',
        ]);

        $from   = Carbon::parse($data['date_from'])->startOfDay();
        $single = empty($data['date_to']);
        $to     = $single ? $from->copy() : Carbon::parse($data['date_to'])->startOfDay();

        if ($from->diffInDays($to) > self::MAX_DAYS_PER_RUN) {
            return back()->withInput()->withErrors(['date_to' => 'Julat tarikh maksimum ' . self::MAX_DAYS_PER_RUN . ' hari sekali gus.']);
        }

        $minutes = (int) $data['slot_minutes'];
        $rows    = [];
        $now     = now();

        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            $start = Carbon::parse($d->toDateString() . ' ' . $data['start_time']);
            $end   = Carbon::parse($d->toDateString() . ' ' . $data['end_time']);

            for ($t = $start->copy(); $t->copy()->addMinutes($minutes)->lte($end); $t->addMinutes($minutes)) {
                if ($t->lt($now)) {
                    continue; // never create slots in the past
                }

                $rows[] = [
                    's_slotDate'  => $d->toDateString(),
                    's_startTime' => $t->format('H:i:s'),
                    's_endTime'   => $t->copy()->addMinutes($minutes)->format('H:i:s'),
                ];

                if (count($rows) > self::MAX_SLOTS_PER_RUN) {
                    return back()->withInput()->with('error', 'Terlalu banyak slot sekali gus (maksimum ' . self::MAX_SLOTS_PER_RUN . '). Kecilkan julat tarikh atau masa.');
                }
            }
        }

        if (empty($rows)) {
            return back()->withInput()->with('error', 'Tiada slot dapat dijana. Semak tarikh dan masa yang dipilih.');
        }

        $added = 0;
        foreach (array_chunk($rows, 100) as $chunk) {
            $added += DB::table('availability_slots')->insertOrIgnore($chunk); // skips existing date + start time
        }
        $skipped = count($rows) - $added;

        $message = $added === 0
            ? 'Tiada slot baharu ditambah. Semua slot pada tarikh dan masa tersebut sudah wujud.'
            : "{$added} slot ditambah.";
        if ($skipped > 0) {
            $message .= " {$skipped} dilangkau kerana sudah wujud.";
        }

        return redirect()
            ->to(route('tailor.slots.index', ['bulan' => $from->format('Y-m')]) . '#slot-results')
            ->with('success', $message);
    }

    public function destroy(int $id)
    {
        $this->onlyTailor();

        $deleted = $this->deletable()->where('slot_id', $id)->delete();

        return back()->with(
            $deleted ? 'success' : 'error',
            $deleted ? 'Slot dipadam.' : 'Slot ini sudah ditempah atau pernah ditempah, jadi tidak boleh dipadam.'
        );
    }

    public function destroyDay(string $date)
    {
        $this->onlyTailor();

        $deleted = $this->deletable()->where('s_slotDate', $date)->delete();

        return back()->with(
            $deleted ? 'success' : 'error',
            $deleted ? "{$deleted} slot kosong dipadam." : 'Tiada slot kosong untuk dipadam pada tarikh ini.'
        );
    }

    /* =====================================================================
     |  CUSTOMER: Pilihan Kain  +  TAILOR: Kain Diterima
     * ===================================================================== */

    private function onlyCustomer(): void
    {
        abort_if(Auth::user()->u_role === 'tailor', 403, 'Halaman ini untuk pelanggan sahaja.');
    }

    private function myOrder(int $orderId)
    {
        $order = DB::table('orders as o')
            ->join('bookings as b', 'b.booking_id', '=', 'o.booking_id')
            ->where('o.order_id', $orderId)
            ->where('b.customer_id', Auth::id())
            ->select('o.*')
            ->first();

        abort_if(!$order, 404);

        return $order;
    }

    private function notify(int $userId, string $title, ?string $message, ?int $bookingId, ?int $orderId): void
    {
        app(Notifier::class)->send($userId, $title, $message, $bookingId, $orderId);
    }

    public function fabricCreate(int $orderId)
    {
        $this->onlyCustomer();

        $order = $this->myOrder($orderId);

        if ($order->o_status !== 'awaiting_fabric_choice') {
            return redirect()->route('bookings.show', $order->booking_id)
                ->with('error', 'Pilihan kain untuk pesanan ini sudah dibuat.');
        }

        $shop = DB::table('shop_profile')->where('shop_id', 1)->first();

        $today = now()->toDateString();

        $days = DB::table('availability_slots')
            ->where('s_isBooked', 0)
            ->where(function ($q) use ($today) {
                $q->where('s_slotDate', '>', $today)
                    ->orWhere(function ($q2) use ($today) {
                        $q2->where('s_slotDate', $today)->where('s_startTime', '>', now()->format('H:i:s'));
                    });
            })
            ->where('s_slotDate', '<=', now()->addDays(60)->toDateString())
            ->orderBy('s_slotDate')
            ->orderBy('s_startTime')
            ->get()
            ->groupBy('s_slotDate');

        return view('booking-slot.customer.fabric', compact('order', 'shop', 'days'));
    }

    public function fabricStore(Request $request, int $orderId)
    {
        $this->onlyCustomer();

        $order = $this->myOrder($orderId);

        $d = $request->validate([
            'fabric_option'    => ['required', 'in:tailor_fabric,self_bring,post'],
            'handover'         => ['nullable', 'in:slot,post'],
            'measurement_type' => ['nullable', 'in:visit_shop,sample_garment'],
            'slot_id'          => ['nullable', 'integer'],
            'tracking_number'  => ['nullable', 'string', 'max:60'],
            'courier_name'     => ['nullable', 'string', 'max:60'],
        ], [
            'fabric_option.required' => 'Sila pilih jenis kain.',
        ]);

        $option   = $d['fabric_option'];
        $handover = match ($option) {
            'post'       => 'post',
            'self_bring' => 'slot',
            default      => $d['handover'] ?? null,
        };
        $measure  = $handover === 'post' ? 'sample_garment' : ($d['measurement_type'] ?? null);
        $tracking = trim((string) ($d['tracking_number'] ?? ''));

        $errors = [];
        if (!$handover) {
            $errors['handover'] = 'Sila pilih datang ke kedai atau pos.';
        }
        if ($handover && !$measure) {
            $errors['measurement_type'] = 'Sila pilih cara ukuran.';
        }
        if ($handover === 'slot' && empty($d['slot_id'])) {
            $errors['slot_id'] = 'Sila pilih slot masa.';
        }
        if ($handover === 'post') {
            if ($tracking === '') {
                $errors['tracking_number'] = 'Sila masukkan nombor tracking.';
            }
            if (!$request->boolean('sample_sent')) {
                $errors['sample_sent'] = 'Sila sahkan baju contoh dihantar.';
            }
        }
        if ($errors) {
            return back()->withInput()->withErrors($errors);
        }

        $shop  = DB::table('shop_profile')->where('shop_id', 1)->first();
        $error = DB::transaction(function () use ($orderId, $order, $shop, $option, $handover, $measure, $d, $tracking) {
            $locked = DB::table('orders')->where('order_id', $orderId)->lockForUpdate()->first();
            if (!$locked || $locked->o_status !== 'awaiting_fabric_choice') {
                return 'Pilihan kain untuk pesanan ini sudah dibuat.';
            }

            if ($handover === 'slot') {
                $slot = DB::table('availability_slots')->where('slot_id', $d['slot_id'])->lockForUpdate()->first();

                if (
                    !$slot || $slot->s_isBooked
                    || Carbon::parse($slot->s_slotDate . ' ' . $slot->s_startTime)->lt(now())
                ) {
                    return 'Slot ini tidak lagi tersedia. Sila pilih slot lain.';
                }

                DB::table('appointments')->insert([
                    'order_id'   => $orderId,
                    'slot_id'    => $slot->slot_id,
                    'ap_purpose' => 'fabric_measurement',
                ]);
                DB::table('availability_slots')->where('slot_id', $slot->slot_id)->update(['s_isBooked' => 1]);

                $deadline = Carbon::parse($slot->s_slotDate)->endOfDay()->addDays((int) $shop->sp_fabricWaitDays);
            } else {
                $deadline = now()->addDays((int) $shop->sp_fabricWaitDays);
            }

            DB::table('order_fabric')->insert([
                'order_id'            => $orderId,
                'f_fabricOption'      => $option,
                'f_trackingNum'       => $handover === 'post' ? $tracking : null,
                'f_courierName'       => $handover === 'post' ? ($d['courier_name'] ?? null) : null,
                'f_measurementType'   => $measure,
                'f_sampleGarmentSent' => $handover === 'post' ? 1 : 0,
                'f_deadline'          => $deadline,
            ]);

            DB::table('orders')->where('order_id', $orderId)->update(['o_status' => 'awaiting_fabric']);

            DB::table('order_status_history')->insert([
                'order_id'      => $orderId,
                'osh_status'    => 'awaiting_fabric',
                'osh_note'      => 'Pilihan kain dibuat',
                'osh_changedBy' => Auth::id(),
            ]);

            $this->notify(
                (int) $shop->user_id,
                'Pilihan kain dibuat',
                Auth::user()->u_name . ' telah membuat pilihan kain untuk pesanan ' . $locked->o_orderNumber . '.',
                (int) $order->booking_id,
                $orderId
            );

            return null;
        });

        if ($error) {
            return back()->withInput()->with('error', $error);
        }

        return redirect()->route('bookings.show', $order->booking_id)
            ->with('success', 'Pilihan kain disimpan. Kain mesti sampai sebelum tarikh akhir, jika tidak pesanan dibatalkan automatik.');
    }

    /** Tailor presses "Kain diterima" */
    public function fabricReceived(int $orderId)
    {
        $this->onlyTailor();

        $error = DB::transaction(function () use ($orderId) {
            $order = DB::table('orders')->where('order_id', $orderId)->lockForUpdate()->first();
            abort_if(!$order, 404);

            if ($order->o_status !== 'awaiting_fabric') {
                return 'Pesanan ini tidak sedang menunggu kain.';
            }

            DB::table('order_fabric')->where('order_id', $orderId)->update(['f_receivedAt' => now()]);
            DB::table('orders')->where('order_id', $orderId)->update(['o_status' => 'fabric_received']);

            DB::table('appointments')
                ->where('order_id', $orderId)
                ->where('ap_purpose', 'fabric_measurement')
                ->where('ap_status', 'booked')
                ->update(['ap_status' => 'attended']);

            DB::table('order_status_history')->insert([
                'order_id'      => $orderId,
                'osh_status'    => 'fabric_received',
                'osh_note'      => 'Kain diterima',
                'osh_changedBy' => Auth::id(),
            ]);

            $booking = DB::table('bookings')->where('booking_id', $order->booking_id)->first();

            $this->notify(
                (int) $booking->customer_id,
                'Kain diterima',
                'Kain untuk pesanan ' . $order->o_orderNumber . ' telah diterima.',
                (int) $order->booking_id,
                $orderId
            );

            return null;
        });

        if (!$error) {
            app(CustomerNotifier::class)->send($orderId, 'kain_diterima');
        }

        return back()->with($error ? 'error' : 'success', $error ?: 'Kain ditandakan sebagai diterima.');
    }
}
