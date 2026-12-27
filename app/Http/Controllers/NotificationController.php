<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Notifikasi: list, open (marks read and goes to the right page), mark all read. */
class NotificationController extends Controller
{
    public function index()
    {
        $items = DB::table('notifications')
            ->where('user_id', Auth::id())
            ->orderByDesc('n_createdAt')
            ->orderByDesc('notification_id')
            ->paginate(20);

        return view('notification.index', compact('items'));
    }

    public function open(int $id)
    {
        $n = DB::table('notifications')
            ->where('notification_id', $id)
            ->where('user_id', Auth::id())
            ->first();
        abort_if(!$n, 404);

        DB::table('notifications')->where('notification_id', $id)->update(['n_isRead' => 1]);

        $tailor = Auth::user()->u_role === 'tailor';

        if ($n->order_id) {
            return redirect()->to($tailor
                ? route('tailor.orders.show', $n->order_id)
                : route('tracking.show', $n->order_id));
        }
        if ($n->booking_id) {
            return redirect()->to($tailor
                ? route('tailor.bookings.show', $n->booking_id)
                : route('bookings.show', $n->booking_id));
        }

        return redirect()->route('notifications.index');
    }

    public function readAll()
    {
        DB::table('notifications')
            ->where('user_id', Auth::id())
            ->where('n_isRead', 0)
            ->update(['n_isRead' => 1]);

        return back()->with('success', 'Semua notifikasi ditandakan sudah dibaca.');
    }
}
