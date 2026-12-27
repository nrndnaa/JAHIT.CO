<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * One place for notifications:
 *   1. saves the in-app notification (notifications table)
 * Notifications are stored in-app.
 */
class Notifier
{
    public function send(
        int $userId,
        string $title,
        ?string $message,
        ?int $bookingId = null,
        ?int $orderId = null
    ): void {
        DB::table('notifications')->insert([
            'user_id'    => $userId,
            'booking_id' => $bookingId,
            'order_id'   => $orderId,
            'n_title'    => $title,
            'n_message'  => $message,
        ]);

    }
}
