<?php

namespace App\Http\Controllers;

use App\Services\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Chat between the customer and the tailor.
 * One conversation per booking (messages.booking_id), so it works before approval.
 */
class MessageController extends Controller
{
    private function isTailor(): bool
    {
        return Auth::user()->u_role === 'tailor';
    }

    private function loadBooking(int $id)
    {
        $booking = DB::table('bookings as b')
            ->join('services as s', 's.service_id', '=', 'b.service_id')
            ->join('users as u', 'u.user_id', '=', 'b.customer_id')
            ->leftJoin('orders as o', 'o.booking_id', '=', 'b.booking_id')
            ->where('b.booking_id', $id)
            ->select('b.*', 's.sr_serviceName', 'u.u_name as customer_name', 'o.o_orderNumber', 'o.o_status')
            ->first();

        abort_if(!$booking, 404);

        // a customer can only open their own conversation; the tailor can open all
        if (!$this->isTailor()) {
            abort_unless((int) $booking->customer_id === (int) Auth::id(), 403);
        }

        return $booking;
    }

    /** Rejected / cancelled / finished requests are read-only. */
    private function isClosed($booking): bool
    {
        return in_array($booking->b_status, ['rejected', 'cancelled'], true)
            || in_array($booking->o_status, ['completed', 'cancelled'], true);
    }

    /* ------------------------------------------------------------------ */

    public function show(int $id)
    {
        $booking = $this->loadBooking($id);

        // opening the chat marks the other person's messages as read
        DB::table('messages')
            ->where('booking_id', $id)
            ->where('sender_id', '!=', Auth::id())
            ->whereNull('msg_readAt')
            ->update(['msg_readAt' => now()]);

        $messages = DB::table('messages as m')
            ->join('users as u', 'u.user_id', '=', 'm.sender_id')
            ->where('m.booking_id', $id)
            ->orderBy('m.msg_sendAt')
            ->orderBy('m.message_id')
            ->select('m.*', 'u.u_name')
            ->get()
            ->map(function ($m) {
                $m->time = Carbon::parse($m->msg_sendAt);
                return $m;
            });

        $shopName = DB::table('shop_profile')->where('shop_id', 1)->value('sp_shopName') ?: 'Tukang jahit';

        return view('messages.index', [
            'booking'  => $booking,
            'messages' => $messages,
            'closed'   => $this->isClosed($booking),
            'isTailor' => $this->isTailor(),
            'shopName' => $shopName,
        ]);
    }

    public function send(Request $request, int $id)
    {
        $booking = $this->loadBooking($id);

        if ($this->isClosed($booking)) {
            return back()->with('error', 'Perbualan ini sudah ditutup.');
        }

        $data = $request->validate([
            'content'    => ['nullable', 'string', 'max:2000'],
            'attachment' => ['nullable', 'image', 'max:4096'],
        ], [
            'content.max'      => 'Mesej maksimum 2000 aksara.',
            'attachment.image' => 'Lampiran mesti gambar.',
            'attachment.max'   => 'Gambar maksimum 4MB.',
        ]);

        $content = trim((string) ($data['content'] ?? ''));

        if ($content === '' && !$request->hasFile('attachment')) {
            return back()->with('error', 'Sila tulis mesej atau lampirkan gambar.');
        }

        $path = $request->hasFile('attachment')
            ? $request->file('attachment')->store('chat', 'public')
            : null;

        DB::table('messages')->insert([
            'booking_id'     => $id,
            'sender_id'      => Auth::id(),
            'msg_content'    => $content !== '' ? $content : null,
            'msg_attachment' => $path,
        ]);

        // notify the other person
        $recipientId = $this->isTailor()
            ? (int) $booking->customer_id
            : (int) DB::table('shop_profile')->where('shop_id', 1)->value('user_id');

        if ($recipientId) {
            app(Notifier::class)->send(
                $recipientId,
                'Mesej baharu daripada ' . Auth::user()->u_name,
                $content !== '' ? mb_strimwidth($content, 0, 120, '…') : 'Menghantar gambar',
                $id
            );
        }

        return redirect()->route('bookings.messages', $id);
    }
}
