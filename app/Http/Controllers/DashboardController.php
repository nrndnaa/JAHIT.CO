<?php

namespace App\Http\Controllers;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

class DashboardController extends Controller
{
    public function index()
    {
        return Auth::user()->u_role === 'tailor'
            ? $this->tailor()
            : $this->customer();
    }

    /* ======================= shared ======================= */

    private function announcements()
    {
        return DB::table('announcements')
            ->where('a_isActive', 1)
            ->orderByDesc('a_createdAt')
            ->limit(3)
            ->get()
            ->map(function ($a) {
                $a->date = Carbon::parse($a->a_createdAt);
                return $a;
            });
    }

    /* ======================= customer ======================= */

    private function customer()
    {
        $user   = Auth::user();
        $tailor = false;
        $stats  = [];

        $bookings = DB::table('bookings as b')
            ->join('services as s', 's.service_id', '=', 'b.service_id')
            ->join('users as u', 'u.user_id', '=', 'b.customer_id')
            ->leftJoin('orders as o', 'o.booking_id', '=', 'b.booking_id')
            ->where('b.customer_id', $user->user_id)
            ->orderByDesc('b.b_createdAt')
            ->limit(5)
            ->select(
                'b.booking_id',
                'b.b_status',
                'b.b_createdAt',
                's.sr_serviceName',
                'u.u_name',
                'o.order_id',
                'o.o_orderNumber',
                'o.o_status',
                'o.o_expectedCompletion'
            )
            ->get()
            ->map(function ($b) {
                $b->status = $b->o_status ?: $b->b_status;
                $b->code   = $b->o_orderNumber ?: 'B-' . str_pad((string) $b->booking_id, 4, '0', STR_PAD_LEFT);
                $b->date   = Carbon::parse($b->b_createdAt);
                $b->due    = $b->o_expectedCompletion ? Carbon::parse($b->o_expectedCompletion) : null;
                return $b;
            });

        $announcements = $this->announcements();

        return view('dashboard.customer.index', compact('tailor', 'stats', 'bookings', 'announcements'));
    }

    /* ======================= tailor ======================= */

    private function tailor()
    {
        $shop = DB::table('shop_profile')->where('shop_id', 1)->first();

        /* ---- counts ---- */
        $oc = DB::table('orders')
            ->select('o_status', DB::raw('COUNT(*) AS c'))
            ->groupBy('o_status')
            ->pluck('c', 'o_status');

        $pendingRequests = DB::table('bookings')->where('b_status', 'pending')->count();
        $pendingPayments = DB::table('payments')->where('p_status', 'pending')->count();

        $activeOrders = DB::table('orders')
            ->whereNotIn('o_status', ['completed', 'cancelled'])
            ->count();

        // use the real orders page when it exists, otherwise the approved bookings list
        $ordersUrl = Route::has('tailor.orders.index')
            ? route('tailor.orders.index')
            : route('tailor.bookings.index', ['status' => 'approved']);

        $stats = [
            [
                'label' => 'Menunggu semakan',
                'count' => $pendingRequests,
                'note'  => 'Permintaan baharu',
                'url' => route('tailor.bookings.index', ['status' => 'pending'])
            ],
            [
                'label' => 'Menunggu kain',
                'count' => ($oc['awaiting_fabric_choice'] ?? 0) + ($oc['awaiting_fabric'] ?? 0),
                'note'  => 'Pesanan aktif',
                'url' => $ordersUrl
            ],
            [
                'label' => 'Dalam jahitan',
                'count' => ($oc['fabric_received'] ?? 0) + ($oc['in_progress'] ?? 0),
                'note'  => 'Pesanan aktif',
                'url' => $ordersUrl
            ],
            [
                'label' => 'Siap',
                'count' => ($oc['finished'] ?? 0) + ($oc['awaiting_collection'] ?? 0),
                'note'  => 'Menunggu pengambilan',
                'url' => $ordersUrl
            ],
        ];

        /* ---- pending requests (oldest first = fair queue) ---- */
        $requests = DB::table('bookings as b')
            ->join('services as s', 's.service_id', '=', 'b.service_id')
            ->join('users as u', 'u.user_id', '=', 'b.customer_id')
            ->where('b.b_status', 'pending')
            ->orderBy('b.b_createdAt')
            ->limit(5)
            ->select('b.booking_id', 'b.b_quantity', 'b.b_createdAt', 'b.b_requestedCompletion', 's.sr_serviceName', 'u.u_name')
            ->get()
            ->map(function ($r) {
                $r->date = Carbon::parse($r->b_createdAt);
                return $r;
            });

        /* ---- active orders (soonest due date first) ---- */
        $orders = DB::table('orders as o')
            ->join('bookings as b', 'b.booking_id', '=', 'o.booking_id')
            ->join('users as u', 'u.user_id', '=', 'b.customer_id')
            ->join('services as s', 's.service_id', '=', 'b.service_id')
            ->whereNotIn('o.o_status', ['completed', 'cancelled'])
            ->orderByRaw('o.o_expectedCompletion IS NULL, o.o_expectedCompletion ASC')
            ->limit(6)
            ->select(
                'o.order_id',
                'o.booking_id',
                'o.o_orderNumber',
                'o.o_status',
                'o.o_paymentStatus',
                'o.o_expectedCompletion',
                'o.o_isDelayed',
                'u.u_name',
                's.sr_serviceName'
            )
            ->get()
            ->map(function ($o) {
                $o->due = $o->o_expectedCompletion ? Carbon::parse($o->o_expectedCompletion) : null;
                return $o;
            });

        /* ---- upcoming shop visits ---- */
        $appointments = DB::table('appointments as ap')
            ->join('availability_slots as sl', 'sl.slot_id', '=', 'ap.slot_id')
            ->join('orders as o', 'o.order_id', '=', 'ap.order_id')
            ->join('bookings as b', 'b.booking_id', '=', 'o.booking_id')
            ->join('users as u', 'u.user_id', '=', 'b.customer_id')
            ->where('ap.ap_status', 'booked')
            ->where('sl.s_slotDate', '>=', now()->toDateString())
            ->orderBy('sl.s_slotDate')
            ->orderBy('sl.s_startTime')
            ->limit(5)
            ->select(
                'ap.ap_purpose',
                'sl.s_slotDate',
                'sl.s_startTime',
                'sl.s_endTime',
                'o.o_orderNumber',
                'o.booking_id',
                'u.u_name'
            )
            ->get()
            ->map(function ($a) {
                $a->date = Carbon::parse($a->s_slotDate);
                return $a;
            });

        $announcements = $this->announcements();

        return view('dashboard.tailor.index', compact(
            'shop',
            'stats',
            'requests',
            'orders',
            'appointments',
            'announcements',
            'pendingPayments',
            'activeOrders'
        ));
    }
}
