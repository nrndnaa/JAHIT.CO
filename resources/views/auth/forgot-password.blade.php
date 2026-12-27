@extends('layouts.app')
@section('title','Lupa kata laluan')
@section('content')
<div class="auth-split">
    <div class="auth-side">
        <a class="brand" href="{{ route('home') }}">
            <span class="brand-mark">J</span>
            <span>jahit<span class="brand-light">co.</span><small>ATELIER ONLINE</small></span>
        </a>
        <div class="auth-card recovery-card">
            <a class="recovery-back" href="{{ route('login.show') }}">← Kembali ke log masuk</a>
            <span class="eyebrow">PEMULIHAN AKAUN</span>
            <h1>Lupa kata laluan?</h1>
            <p>Masukkan nombor WhatsApp yang digunakan semasa pendaftaran untuk menetapkan kata laluan baharu.</p>
            <div class="recovery-steps" aria-label="Langkah pemulihan">
                <span class="current">01 Nombor</span><span>02 Kod</span><span>03 Kata laluan</span>
            </div>
            <form id="recovery-preview">
                <div data-recovery-step="0">
                    <label>Nombor WhatsApp
                        <input type="tel" name="phone" placeholder="cth: 0123456789" autocomplete="tel" required>
                    </label>
                    <button class="btn btn-dark btn-block" type="submit">Hantar kod WhatsApp →</button>
                </div>
                <div data-recovery-step="1" hidden>
                    <label>Kod pengesahan
                        <input inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="123456" disabled required>
                    </label>
                    <button class="btn btn-dark btn-block" type="submit">Sahkan kod →</button>
                </div>
                <div data-recovery-step="2" hidden>
                    <label>Kata laluan baharu
                        <input type="password" minlength="8" disabled required>
                    </label>
                    <label>Sahkan kata laluan baharu
                        <input type="password" minlength="8" disabled required>
                    </label>
                    <button class="btn btn-dark btn-block" type="submit">Simpan kata laluan</button>
                </div>
                <p class="recovery-note">Pratonton antaramuka. Kod WhatsApp tidak dihantar dan kata laluan tidak disimpan.</p>
            </form>
        </div>
        <div class="auth-mini-features"><div><b>JahitCo</b> Atelier Online</div></div>
    </div>
    <div class="auth-art">
        <span class="pill"><span class="dot"></span> JAHITAN DENGAN SENTUHAN PERIBADI</span>
        <h2>Akaun anda,<br><em>mudah diakses semula.</em></h2>
        <p>Ikuti langkah pemulihan menggunakan nombor WhatsApp anda.</p>
        <div class="hero-art" aria-hidden="true">
            <div class="fabric fabric-back"></div>
            <div class="fabric fabric-front"><div class="stitch"></div><span>CRAFTED<br>WITH CARE</span></div>
            <div class="art-tag">JAHITAN<br><b>ISTIMEWA</b></div>
            <div class="art-circle">BUATAN<br>TANGAN<br>✳</div>
        </div>
    </div>
</div>
<script>
    (() => {
        const form = document.getElementById('recovery-preview');
        const panels = [...form.querySelectorAll('[data-recovery-step]')];
        const steps = [...document.querySelectorAll('.recovery-steps span')];
        let current = 0;
        form.addEventListener('submit', event => {
            event.preventDefault();
            if (current === panels.length - 1) return;
            panels[current].querySelectorAll('input').forEach(input => input.disabled = true);
            panels[current].hidden = true;
            current++;
            panels[current].hidden = false;
            panels[current].querySelectorAll('input').forEach(input => input.disabled = false);
            steps.forEach((step, index) => step.classList.toggle('current', index === current));
        });
    })();
</script>
<style>
    .forgot-password-link { justify-self:end; margin-top:-8px; font-size:14px; color:var(--accent); text-decoration:underline; text-underline-offset:3px; }
    .recovery-back { display:inline-flex; align-items:center; gap:8px; margin-bottom:20px; padding:9px 14px; border:1px solid var(--line); border-radius:999px; background:var(--paper); color:var(--ink); font-size:13px; font-weight:600; text-decoration:none; transition:background .2s, border-color .2s; }
    .recovery-back:hover { background:var(--bg); border-color:var(--accent); }
    .recovery-back:focus-visible { outline:2px solid var(--accent); outline-offset:3px; }
    .recovery-card > .eyebrow { display:block; }
    .recovery-card .recovery-back { display:flex; width:fit-content; }
    .recovery-steps { display:flex; flex-wrap:wrap; gap:6px; margin:0 0 20px; }
    .recovery-steps span { padding:5px 9px; border-radius:999px; background:var(--bg); color:var(--muted); font-size:11px; }
    .recovery-steps .current { background:#dce9de; color:#294a36; font-weight:700; }
    .recovery-card [data-recovery-step]:not([hidden]) { display:grid; gap:12px; }
    .recovery-note { color:var(--muted); font-size:12px; line-height:1.5; margin:0; }
</style>
@endsection
