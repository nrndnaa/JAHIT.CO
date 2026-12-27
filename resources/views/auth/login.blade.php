@extends('layouts.app')
@section('title','Log masuk')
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
            <span class="eyebrow">SELAMAT KEMBALI</span>
            <h1>Log masuk</h1>
            <p>Masuk untuk mengurus tempahan jahitan anda.</p>

            <form method="POST" action="{{ route('login') }}">
                @csrf
                @error('login')<div class="form-alert">{{ $message }}</div>@enderror
                <label>E-mel atau nombor telefon
                    <input type="text" name="login" value="{{ old('login') }}" autocomplete="username" required autofocus>
                </label>
                <label>Kata laluan
                    <input type="password" name="password" required>
                </label>
                <a class="forgot-password-link" href="{{ route('password.forgot') }}">Lupa kata laluan?</a>
                <button class="btn btn-dark btn-block">Log masuk <span>→</span></button>
            </form>

            <div class="auth-foot">
                Belum ada akaun? <a href="{{ route('register.show') }}">Daftar di sini</a>
            </div>
        </div>

        <div class="auth-mini-features">
            <div><b>01</b> Pilih servis</div>
            <div><b>02</b> Bincang terus</div>
            <div><b>03</b> Jejak pesanan</div>
        </div>
    </div>

    {{-- RIGHT: same artwork as the welcome page --}}
    <div class="auth-art">
        <span class="pill"><span class="dot"></span> JAHITAN DENGAN SENTUHAN PERIBADI</span>
        <h2>Pakaian sempurna,<br><em>bermula di sini.</em></h2>
        <p>Ikuti setiap langkah pesanan anda dalam satu tempat.</p>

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
@endsection
