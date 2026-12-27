<?php

namespace App\Http\Controllers;

use App\Services\OtpService;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OtpController extends Controller
{
    public function send(Request $request, OtpService $otp)
    {
        $data = $request->validate([
            'phone' => ['required', 'regex:/^\+60\d{8,10}$/'],
            'email' => ['required', 'email', 'max:150'],
        ]);

        $email = Str::lower(trim($data['email']));
        if (User::whereRaw('LOWER(u_email) = ?', [$email])->exists()) {
            return response()->json(['message' => 'E-mel ini sudah didaftarkan. Sila log masuk atau gunakan e-mel lain.'], 422);
        }
        if (User::where('u_phone', $data['phone'])->exists()) {
            return response()->json(['message' => 'Nombor telefon ini sudah didaftarkan. Sila log masuk atau gunakan nombor lain.'], 422);
        }

        $otp->send($data['phone']);

        return response()->json(['message' => 'OTP sent']);
    }

    public function verify(Request $request, OtpService $otp)
    {
        $data = $request->validate([
            'phone' => 'required',
            'code'  => 'required|digits:6',
        ]);

        if ($otp->verify($data['phone'], $data['code'])) {
            return response()->json(['verified' => true]);
        }

        return response()->json(['message' => 'Invalid or expired code'], 422);
    }
}
