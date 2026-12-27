<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;

class LogSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        Log::info("OTP to {$phone}: {$message}");
    }
}