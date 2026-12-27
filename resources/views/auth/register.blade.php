@extends('layouts.app')
@section('title','Daftar pelanggan')
@section('content')
<div class="auth-split">

    {{-- LEFT: form --}}
    <div class="auth-side">
        <a class="brand" href="{{ route('home') }}">
            <span class="brand-mark">J</span>
            <span>jahit<span class="brand-light">co.</span>
                <small>ATELIER ONLINE</small>
            </span>
        </a>

        <div class="auth-card">
            <span class="eyebrow">MARI MULAKAN</span>
            <h1>Cipta akaun</h1>
            <p>Akaun pelanggan untuk tempahan dengan JahitCo.</p>

            <form method="POST" action="{{ route('register') }}">
                @csrf
                <label>Nama penuh
                    <input name="name" value="{{ old('name') }}" required autofocus>
                    @error('name')<span class="field-error">{{ $message }}</span>@enderror
                </label>
                <label>Alamat e-mel
                    <input type="email" name="email" value="{{ old('email') }}" required>
                    @error('email')<span class="field-error">{{ $message }}</span>@enderror
                </label>

                <label>Nombor telefon
                    <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" placeholder="0123456789" required>
                    @error('phone')<span class="field-error">{{ $message }}</span>@enderror
                </label>

                <div id="otpBox">
                    <button type="button" class="btn btn-block" id="sendOtpBtn" onclick="sendOtp()">Hantar kod WhatsApp</button>

                    <label style="margin-top:10px">Kod pengesahan (6 digit)
                        <input type="text" id="otpCode" maxlength="6" inputmode="numeric" placeholder="123456">
                    </label>
                    <button type="button" class="btn btn-block" onclick="verifyOtp()">Sahkan kod</button>

                    <span id="otpMsg" class="field-error" style="display:block;margin-top:6px"></span>
                </div>

                <label>Kata laluan
                    <input type="password" name="password" required minlength="8">
                    @error('password')<span class="field-error">{{ $message }}</span>@enderror
                </label>
                <label>Sahkan kata laluan
                    <input type="password" name="password_confirmation" required>
                </label>
                <button class="btn btn-dark btn-block" id="registerBtn" disabled>Daftar akaun <span>→</span></button>
            </form>

            <div class="auth-foot">
                Sudah ada akaun? <a href="{{ route('login.show') }}">Log masuk</a>
            </div>
        </div>

        <div class="auth-mini-features">
            <div><b>01</b> Pilih servis</div>
            <div><b>02</b> Bincang terus</div>
            <div><b>03</b> Jejak pesanan</div>
        </div>
    </div>

    {{-- RIGHT: artwork --}}
    <div class="auth-art">
        <span class="pill"><span class="dot"></span> JAHITAN DENGAN SENTUHAN PERIBADI</span>
        <h2>Pakaian sempurna,<br><em>bermula di sini.</em></h2>
        <p>Tempah jahitan terus dengan tukang jahit kami.</p>

        <div class="hero-art">
            <div class="fabric fabric-back"></div>
            <div class="fabric fabric-front">
                <div class="stitch"></div>
                <span>CRAFTED<br>WITH CARE</span>
            </div>
            <div class="art-tag">JAHITAN<br><b>ISTIMEWA</b></div>
            <div class="art-circle">BUATAN<br>TANGAN<br>✳</div>
        </div>
    </div>

</div>

<script>
let verifiedPhone = null;
let cooldown = null;

function normalizePhone(v) {
    let d = v.replace(/\D/g, '');
    if (d.startsWith('0')) d = '60' + d.slice(1);
    else if (!d.startsWith('60')) d = '60' + d;
    return '+' + d;
}

async function postJson(url, data) {
    const res = await fetch(url, {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
        body: JSON.stringify(data),
    });
    return { ok: res.ok, body: await res.json().catch(() => ({})) };
}

function setMsg(text, good = false) {
    const el = document.getElementById('otpMsg');
    el.textContent = text;
    el.style.color = good ? 'green' : '';
}

async function sendOtp() {
    const phone = normalizePhone(document.getElementById('phone').value);
    const btn = document.getElementById('sendOtpBtn');
    btn.disabled = true;
    setMsg('Menghantar kod...', true);

    const email = document.querySelector('input[name="email"]').value.trim();
    const r = await postJson('{{ url('/api/otp/send') }}', { phone, email });
    if (r.ok) {
        setMsg('Kod telah dihantar ke WhatsApp anda.', true);
        let s = 60;
        clearInterval(cooldown);
        cooldown = setInterval(() => {
            btn.textContent = 'Hantar semula (' + (--s) + 's)';
            if (s <= 0) {
                clearInterval(cooldown);
                btn.disabled = false;
                btn.textContent = 'Hantar kod WhatsApp';
            }
        }, 1000);
    } else {
        setMsg(r.body.message || 'Gagal menghantar kod. Cuba lagi.');
        btn.disabled = false;
    }
}

async function verifyOtp() {
    const phone = normalizePhone(document.getElementById('phone').value);
    const code = document.getElementById('otpCode').value.trim();
    const r = await postJson('{{ url('/api/otp/verify') }}', { phone, code });

    if (r.ok) {
        verifiedPhone = phone;
        document.getElementById('registerBtn').disabled = false;
        setMsg('Nombor telefon disahkan ✓', true);
    } else {
        setMsg(r.body.message || 'Kod tidak sah atau telah tamat tempoh.');
    }
}

// if the number changes after verifying, require verification again
document.getElementById('phone').addEventListener('input', () => {
    if (verifiedPhone && normalizePhone(document.getElementById('phone').value) !== verifiedPhone) {
        verifiedPhone = null;
        document.getElementById('registerBtn').disabled = true;
        setMsg('Sila sahkan nombor telefon yang baharu.');
    }
});
</script>
@endsection
