<?php

namespace App\Services;

use App\Services\Sms\SmsSender;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CustomerNotifier
{
    public function __construct(private SmsSender $sms) {}

    /**
     * $type: kain_diterima | pesanan_siap | bayaran_diperlukan | pesanan_dipos
     *        | pesanan_siap_diambil | pesanan_selesai
     */
    public function send(int $orderId, string $type, array $v = []): void
    {
        try {
            $c = $this->customerForOrder($orderId);
            if (!$c || !$c->u_phone) {
                return;
            }

            $v['order'] = $v['order'] ?? $c->o_orderNumber;
            $this->sms->send($c->u_phone, $this->message($type, $c->u_name, $v));
        } catch (\Throwable $e) {
            Log::error("Customer notification ({$type}) failed: " . $e->getMessage());
        }
    }

    private function customerForOrder(int $orderId): ?object
    {
        return DB::table('orders as o')
            ->join('bookings as b', 'b.booking_id', '=', 'o.booking_id')
            ->join('users as u', 'u.user_id', '=', 'b.customer_id')
            ->where('o.order_id', $orderId)
            ->select('u.u_name', 'u.u_phone', 'o.o_orderNumber')
            ->first();
    }

    private function message(string $type, string $name, array $v): string
    {
        return match ($type) {
            'pilih_kain' =>
            "Assalamualaikum {$name}, tempahan anda {$v['order']} telah diluluskan. "
                . "Sila pilih pilihan kain anda di laman pesanan"
                . (!empty($v['link']) ? ": {$v['link']}" : '.')
                . " Terima kasih, JahitCo.",
                
            'kain_diterima' =>
            "Assalamualaikum {$name}, kain untuk tempahan {$v['order']} telah kami terima. "
                . "Kami akan mula menjahit dan mengemas kini anda apabila ada perkembangan. Terima kasih, JahitCo.",

            'pesanan_siap' =>
            "Assalamualaikum {$name}, pesanan {$v['order']} anda sudah siap. "
                . (($v['balance'] ?? 0) > 0
                    ? 'Sila jelaskan baki RM' . number_format((float) $v['balance'], 2) . ' kemudian pilih cara ambil order.'
                    : 'Sila pilih cara ambil order.')
                . ' Terima kasih, JahitCo.',

            'bayaran_diperlukan' =>
            "Assalamualaikum {$name}, sila buat bayaran {$v['payment_type']} sebanyak RM{$v['amount']} "
                . "untuk tempahan {$v['order']}."
                . (!empty($v['link']) ? " Buat bayaran di sini: {$v['link']}" : '')
                . ' Terima kasih, JahitCo.',

            'pesanan_dipos' =>
            "Assalamualaikum {$name}, pesanan {$v['order']} telah dipos."
                . (!empty($v['courier']) ? " Kurier: {$v['courier']}." : '')
                . " Nombor tracking: {$v['tracking']}. Terima kasih, JahitCo.",

            'pesanan_siap_diambil' =>
            "Assalamualaikum {$name}, tempahan {$v['order']} anda sudah siap dan boleh diambil. "
                . "Tarikh: {$v['date']} Masa: {$v['time']} Lokasi: {$v['location']} Terima kasih, JahitCo.",

            'pesanan_selesai' =>
            "Assalamualaikum {$name}, terima kasih kerana mengesahkan penerimaan tempahan {$v['order']}. "
                . "Pesanan anda kini telah selesai. Kami harap anda berpuas hati dengan hasil jahitan kami. "
                . "Terima kasih kerana memilih JahitCo!",

            default => throw new \InvalidArgumentException("Unknown notification type: {$type}"),
        };
    }
}
