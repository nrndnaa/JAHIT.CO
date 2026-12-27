<?php

namespace App\Services;

use App\Models\PhoneOtp;
use App\Services\Sms\SmsSender;
use Illuminate\Support\Facades\Hash;

class OtpService
{
    public function __construct(private SmsSender $sms) {}

    public function send(string $phone): void
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        PhoneOtp::where('phone', $phone)->delete();
        PhoneOtp::create([
            'phone'      => $phone,
            'code_hash'  => Hash::make($code),
            'expires_at' => now()->addMinutes(5),
        ]);

        $this->sms->send($phone, "Your verification code is {$code}. It expires in 5 minutes.");
    }

    public function verify(string $phone, string $code): bool
    {
        $otp = PhoneOtp::where('phone', $phone)->whereNull('verified_at')->latest()->first();
        if (!$otp || $otp->expires_at->isPast() || $otp->attempts >= 5) return false;

        $otp->increment('attempts');
        if (!Hash::check($code, $otp->code_hash)) return false;

        $otp->update(['verified_at' => now()]);
        return true;
    }
}
