<?php

namespace App\Http\Controllers;

use App\Models\PhoneOtp;
use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'login'    => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ], [
            'login.required'    => 'Sila masukkan e-mel atau nombor telefon.',
            'password.required' => 'Sila masukkan kata laluan.',
        ]);

        $identifier = trim($data['login']);
        $isEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false;
        $normalizedIdentifier = $isEmail
            ? Str::lower($identifier)
            : PhoneNumber::normalize($identifier);

        // max 5 attempts per minute per identifier + IP
        $key = Str::lower($identifier) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            return back()->withInput($request->only('login'))
                ->withErrors(['login' => "Terlalu banyak percubaan. Cuba lagi dalam {$seconds} saat."]);
        }

        $user = $isEmail
            ? User::where('u_email', $normalizedIdentifier)->first()
            : $this->findUserByPhone($normalizedIdentifier);

        if (!$user || !Hash::check($data['password'], $user->u_password)) {
            RateLimiter::hit($key, 60);
            return back()->withInput($request->only('login'))
                ->withErrors(['login' => 'E-mel/nombor telefon atau kata laluan tidak betul.']);
        }

        if (!$user->u_isActive) {
            return back()->withInput($request->only('login'))
                ->withErrors(['login' => 'Akaun ini telah dinyahaktifkan.']);
        }

        RateLimiter::clear($key);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect($this->homeFor($user));
    }

    /** Public registration always creates a CUSTOMER. The tailor is seeded in SQL. */
    public function register(Request $request)
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:120'],
            'email'    => ['required', 'email', 'max:150'],
            'phone'    => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{9,20}$/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required'      => 'Sila masukkan nama.',
            'email.required'     => 'Sila masukkan e-mel.',
            'email.unique'       => 'E-mel ini sudah didaftarkan.',
            'phone.required'     => 'Sila masukkan nombor telefon.',
            'phone.regex'        => 'Nombor telefon tidak sah.',
            'password.min'       => 'Kata laluan minimum 8 aksara.',
            'password.confirmed' => 'Pengesahan kata laluan tidak sepadan.',
        ]);

        $data['email'] = Str::lower(trim($data['email']));

        if (User::whereRaw('LOWER(u_email) = ?', [$data['email']])->exists()) {
            return back()->withErrors(['email' => 'E-mel ini sudah didaftarkan.'])->withInput();
        }

        // --- phone must be verified by WhatsApp OTP in the last 10 minutes ---
        $phone = PhoneNumber::normalize($data['phone']);

        if (User::where('u_phone', $phone)->exists()) {
            return back()->withErrors(['phone' => 'Nombor telefon ini sudah didaftarkan.'])->withInput();
        }

        $verified = PhoneOtp::where('phone', $phone)
            ->whereNotNull('verified_at')
            ->where('verified_at', '>=', now()->subMinutes(10))
            ->exists();

        if (!$verified) {
            return back()
                ->withErrors(['phone' => 'Sila sahkan nombor telefon dengan kod WhatsApp.'])
                ->withInput();
        }

        $user = User::create([
            'u_name'     => $data['name'],
            'u_email'    => $data['email'],
            'u_phone'    => $phone,                       // normalized, e.g. +60123456789
            'u_password' => Hash::make($data['password']),
            'u_role'     => 'customer',
        ]);

        // the OTP is single-use: remove it so it can't verify another signup
        PhoneOtp::where('phone', $phone)->delete();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect($this->homeFor($user))->with('success', 'Akaun berjaya didaftarkan.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function homeFor(User $user): string
    {
        // both roles land on the dashboard; the dashboard shows the right view per role
        return route('dashboard');
    }

    private function findUserByPhone(string $normalizedPhone): ?User
    {
        $digits = preg_replace('/\D/', '', $normalizedPhone);
        $localDigits = str_starts_with($digits, '60') ? '0' . substr($digits, 2) : $digits;

        // Older accounts may have been saved as 01..., 601..., or with separators.
        return User::whereRaw(
            "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(u_phone, '+', ''), '-', ''), ' ', ''), '(', ''), ')', '') IN (?, ?)",
            [$digits, $localDigits]
        )->first();
    }
}
