<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * "Ukuran": the tailor records each customer's measurements per order (measurements table).
 * OrderController::finish() refuses "Order siap" until this has been filled in.
 */
class MeasurementController extends Controller
{
    /** form field => [column, label] */
    private const FIELDS = [
        'chest'        => ['m_chest',        'Lilit dada'],
        'waist'        => ['m_waist',        'Lilit pinggang'],
        'hips'         => ['m_hips',         'Lilit pinggul'],
        'shoulder'     => ['m_shoulder',     'Lebar bahu'],
        'armhole'      => ['m_armhole',      'Lubang lengan'],
        'sleeve_length' => ['m_sleeveLength', 'Panjang lengan'],
        'dress_length' => ['m_dressLength',  'Panjang baju / gaun'],
    ];

    /** SQL: at least one measurement value is filled in (alias m = measurements) */
    private const MEASURED_SQL = 'COALESCE(m.m_chest, m.m_waist, m.m_hips, m.m_sleeveLength, m.m_shoulder, m.m_armhole, m.m_dressLength) IS NOT NULL';

    private function onlyTailor(): void
    {
        abort_unless(Auth::user()->u_role === 'tailor', 403, 'Akses tukang jahit sahaja.');
    }

    public function customerShow(int $orderId)
    {
        abort_unless(Auth::user()->u_role === 'customer', 403);
        $order = DB::table('orders as o')
            ->join('bookings as b', 'b.booking_id', '=', 'o.booking_id')
            ->join('services as s', 's.service_id', '=', 'b.service_id')
            ->where('o.order_id', $orderId)
            ->where('b.customer_id', Auth::id())
            ->select('o.order_id', 'o.booking_id', 'o.o_orderNumber', 'o.o_status', 's.sr_serviceName')
            ->first();
        abort_if(!$order, 404);

        return view('measurements.customer.show', [
            'order' => $order,
            'measurement' => DB::table('measurements')->where('order_id', $orderId)->first(),
            'fields' => self::FIELDS,
        ]);
    }

    private function loadOrder(int $orderId)
    {
        $order = DB::table('orders as o')
            ->join('bookings as b', 'b.booking_id', '=', 'o.booking_id')
            ->join('services as s', 's.service_id', '=', 'b.service_id')
            ->join('users as u', 'u.user_id', '=', 'b.customer_id')
            ->where('o.order_id', $orderId)
            ->select(
                'o.order_id',
                'o.o_orderNumber',
                'o.o_status',
                'o.booking_id',
                'b.b_quantity',
                'b.b_style',
                's.sr_serviceName',
                'u.u_name',
                'u.u_phone'
            )
            ->first();

        abort_if(!$order, 404);

        return $order;
    }

    /** Only accept a "back" URL that belongs to this site. */
    private function safeBack(?string $url): ?string
    {
        return ($url && str_starts_with($url, url('/'))) ? $url : null;
    }

    /* ------------------------------------------------------------------ */

    public function index(Request $request)
    {
        $this->onlyTailor();

        $filter = $request->query('status', 'belum');
        $m      = self::MEASURED_SQL;

        $q = DB::table('orders as o')
            ->join('bookings as b', 'b.booking_id', '=', 'o.booking_id')
            ->join('services as s', 's.service_id', '=', 'b.service_id')
            ->join('users as u', 'u.user_id', '=', 'b.customer_id')
            ->leftJoin('measurements as m', 'm.order_id', '=', 'o.order_id')
            ->where('o.o_status', '!=', 'cancelled')
            ->orderByRaw("o.o_status = 'completed', o.o_createdAt DESC")
            ->select(
                'o.order_id',
                'o.o_orderNumber',
                'o.o_status',
                'b.b_quantity',
                's.sr_serviceName',
                'u.u_name',
                'm.m_updatedAt'
            )
            ->selectRaw("CASE WHEN {$m} THEN 1 ELSE 0 END AS measured");

        if ($filter === 'belum') {
            $q->whereRaw("NOT ({$m})")->where('o.o_status', '!=', 'completed');
        } elseif ($filter === 'sudah') {
            $q->whereRaw($m);
        } else {
            $filter = 'semua';
        }

        $c = DB::table('orders as o')
            ->leftJoin('measurements as m', 'm.order_id', '=', 'o.order_id')
            ->where('o.o_status', '!=', 'cancelled')
            ->selectRaw("COUNT(*) AS semua,
                         SUM(CASE WHEN {$m} THEN 1 ELSE 0 END) AS sudah,
                         SUM(CASE WHEN NOT ({$m}) AND o.o_status != 'completed' THEN 1 ELSE 0 END) AS belum")
            ->first();

        return view('measurements.tailor.index', [
            'orders' => $q->paginate(15)->withQueryString(),
            'filter' => $filter,
            'counts' => ['semua' => (int) $c->semua, 'sudah' => (int) $c->sudah, 'belum' => (int) $c->belum],
        ]);
    }

    public function edit(Request $request, int $orderId)
    {
        $this->onlyTailor();

        $order = $this->loadOrder($orderId);

        $slot = DB::table('appointments as ap')
            ->join('availability_slots as sl', 'sl.slot_id', '=', 'ap.slot_id')
            ->where('ap.order_id', $orderId)
            ->where('ap.ap_purpose', 'fabric_measurement')
            ->orderByDesc('ap.appointment_id')
            ->select('sl.*', 'ap.ap_status')
            ->first();

        return view('measurements.tailor.edit', [
            'order'       => $order,
            'measurement' => DB::table('measurements')->where('order_id', $orderId)->first(),
            'previousMeasurement' => DB::table('measurements as m')
                ->join('orders as po', 'po.order_id', '=', 'm.order_id')
                ->join('bookings as pb', 'pb.booking_id', '=', 'po.booking_id')
                ->where('pb.customer_id', DB::table('bookings')->where('booking_id', $order->booking_id)->value('customer_id'))
                ->where('m.order_id', '!=', $orderId)
                ->whereRaw('COALESCE(m.m_chest, m.m_waist, m.m_hips, m.m_sleeveLength, m.m_shoulder, m.m_armhole, m.m_dressLength) IS NOT NULL')
                ->orderByDesc('m.m_updatedAt')->select('m.*', 'po.o_orderNumber', 'po.o_createdAt')->first(),
            'fabric'      => DB::table('order_fabric')->where('order_id', $orderId)->first(),
            'slot'        => $slot,
            'fields'      => self::FIELDS,
            'locked'      => in_array($order->o_status, ['completed'], true),
            'editing'     => $request->query('mode') === 'edit' && $order->o_status !== 'completed',
            'back'        => $this->safeBack($request->query('back')),
        ]);
    }

    public function update(Request $request, int $orderId)
    {
        $this->onlyTailor();

        $order = $this->loadOrder($orderId);

        if ($order->o_status === 'completed') {
            return back()->with('error', 'Pesanan ini sudah selesai, ukuran tidak boleh diubah.');
        }

        $rules = [
            'unit'  => ['required', 'in:cm,inch'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
        foreach (array_keys(self::FIELDS) as $name) {
            $rules[$name] = ['nullable', 'numeric', 'min:1', 'max:999', 'decimal:0,1'];
        }

        $data = $request->validate($rules, [
            'unit.required' => 'Sila pilih unit ukuran.',
            '*.numeric'     => 'Masukkan nombor sahaja.',
            '*.min'         => 'Ukuran tidak sah.',
            '*.max'         => 'Ukuran terlalu besar.',
            '*.decimal'     => 'Maksimum satu tempat perpuluhan (cth: 36.5).',
        ]);

        $row = [];
        foreach (self::FIELDS as $name => [$column]) {
            $row[$column] = ($data[$name] ?? '') === '' ? null : $data[$name];
        }

        if (collect($row)->filter(fn($v) => $v !== null)->isEmpty()) {
            return back()->withInput()->with('error', 'Sila masukkan sekurang-kurangnya satu ukuran.');
        }

        $row['m_unit']  = $data['unit'];
        $row['m_notes'] = $data['notes'] ?? null;

        $exists = DB::table('measurements')->where('order_id', $orderId)->exists();

        if ($exists) {
            DB::table('measurements')->where('order_id', $orderId)->update($row);
        } else {
            DB::table('measurements')->insert($row + ['order_id' => $orderId, 'm_takenAt' => now()]);
        }

        DB::table('order_status_history')->insert([
            'order_id'      => $orderId,
            'osh_status'    => $order->o_status,
            'osh_note'      => $exists ? 'Ukuran dikemas kini' : 'Ukuran direkodkan',
            'osh_changedBy' => Auth::id(),
        ]);

        $back = $this->safeBack($request->input('back'));

        return ($back ? redirect($back) : redirect()->route('tailor.measurements.index'))
            ->with('success', 'Ukuran untuk ' . $order->o_orderNumber . ' disimpan.');
    }
}
