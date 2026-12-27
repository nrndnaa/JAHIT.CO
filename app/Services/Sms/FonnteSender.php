<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FonnteSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        $res = Http::withHeaders(['Authorization' => config('services.fonnte.token')])
            ->asForm()
            ->post(config('services.fonnte.url'), [
                'target' => preg_replace('/\D/', '', $phone),
                'message'     => $message,
                'countryCode' => '60',
            ])->throw();

        Log::info('Fonnte response', $res->json() ?? []);

        if (!$res->json('status')) {
            throw new \RuntimeException('Fonnte failed: ' . $res->json('reason'));
        }
    }
}
