@extends('layouts.app')
@section('title','Profil')
@section('heading','Profil')
@section('content')
<div class="profile-page">

@php
$isOpen = (bool) $shop->sp_profileCompleted;
// reopen the tailor tab if its forms had validation errors
$tailorErrors = $errors->hasAny(['name', 'phone', 'current_password', 'password']);
@endphp

{{-- ============ PROFILE HEADER ============ --}}
<div class="shop-hero">
    <span class="brand-mark">J</span>
    <div>
        <span class="eyebrow">TUKANG JAHIT · {{ strtoupper($user->u_name) }}</span>
        <h2>{{ $shop->sp_shopName === 'Nama Kedai Jahit' ? 'Kedai belum dinamakan' : $shop->sp_shopName }}</h2>
        <p class="muted">
            {{ $shop->sp_location ?: 'Lokasi belum diisi' }}
            @if($shop->sp_phone) · {{ $shop->sp_phone }} @endif
        </p>
    </div>
    <span class="status {{ $isOpen ? 'status-completed' : 'status-cancelled' }}">
        {{ $isOpen ? 'Tempahan dibuka' : 'Tempahan ditutup' }}
    </span>
</div>

@if(count($missing))
    <div class="shop-warning">
        <b>Tempahan masih ditutup kepada pelanggan.</b>
        Lengkapkan: {{ implode(', ', $missing) }}.
    </div>
@endif

{{-- ============ TABS ============ --}}
<div class="tab-bar" role="tablist">
    <button type="button" class="tab-btn {{ $tailorErrors ? '' : 'active' }}" data-tab="kedai" role="tab">Profil kedai</button>
    <button type="button" class="tab-btn {{ $tailorErrors ? 'active' : '' }}" data-tab="tukang-jahit" role="tab">Profil tukang jahit</button>
</div>

{{-- ================= TAB 1: SHOP ================= --}}
<div class="tab-panel" id="tab-kedai" {!! $tailorErrors ? 'hidden' : '' !!}>

    <form method="POST" action="{{ route('profile.shop') }}" enctype="multipart/form-data" class="form-card">
        @csrf @method('PUT')

        <span class="eyebrow">KEDAI</span>
        <h2>Maklumat kedai</h2>
        <p class="muted">Ini dipaparkan kepada pelanggan semasa membuat tempahan.</p>

        <div class="form-grid">
            <label>Nama kedai
                <input name="shop_name" value="{{ old('shop_name', $shop->sp_shopName === 'Nama Kedai Jahit' ? '' : $shop->sp_shopName) }}" required>
                @error('shop_name')<span class="field-error">{{ $message }}</span>@enderror
            </label>

            <label>Penerangan
                <textarea name="shop_description" rows="3">{{ old('shop_description', $shop->sp_description) }}</textarea>
                @error('shop_description')<span class="field-error">{{ $message }}</span>@enderror
            </label>

            <label>Lokasi / alamat kedai
                <input name="shop_location" value="{{ old('shop_location', $shop->sp_location) }}" required>
                @error('shop_location')<span class="field-error">{{ $message }}</span>@enderror
            </label>

            <div class="form-row">
                <label>Telefon kedai
                    <input name="shop_phone" value="{{ old('shop_phone', $shop->sp_phone) }}" required>
                    @error('shop_phone')<span class="field-error">{{ $message }}</span>@enderror
                </label>
            </div>

            <label>Tempoh menunggu kain (hari)
                <input type="number" name="fabric_wait_days" min="1" max="60" value="{{ old('fabric_wait_days', $shop->sp_fabricWaitDays) }}" required>
                <span class="hint">Pesanan dibatalkan automatik jika kain tidak sampai dalam tempoh ini.</span>
                @error('fabric_wait_days')<span class="field-error">{{ $message }}</span>@enderror
            </label>
        </div>

        <hr class="divider">

        <span class="eyebrow">BAYARAN</span>
        <h2>Tetapan bayaran</h2>

        <div class="form-grid">
            <div class="form-row">
                <label>Jenis bayaran
                    <select name="payment_type" id="paymentType">
                        <option value="deposit_or_full" @selected(old('payment_type', $shop->sp_paymentType) === 'deposit_or_full')>Deposit atau bayaran penuh</option>
                        <option value="full_only" @selected(old('payment_type', $shop->sp_paymentType) === 'full_only')>Bayaran penuh sahaja</option>
                    </select>
                    @error('payment_type')<span class="field-error">{{ $message }}</span>@enderror
                </label>
                <label>Kaedah bayaran
                    <select name="payment_method" id="paymentMethod">
                        <option value="both" @selected(old('payment_method', $shop->sp_paymentMethod) === 'both')>Tunai &amp; QR</option>
                        <option value="cash" @selected(old('payment_method', $shop->sp_paymentMethod) === 'cash')>Tunai sahaja</option>
                        <option value="qr"   @selected(old('payment_method', $shop->sp_paymentMethod) === 'qr')>QR sahaja</option>
                    </select>
                    @error('payment_method')<span class="field-error">{{ $message }}</span>@enderror
                </label>
            </div>

            <label id="depositField">Deposit lalai (%)
                <input type="number" step="0.01" min="1" max="99" name="deposit_percentage" value="{{ old('deposit_percentage', $shop->sp_depositPercentage) }}" placeholder="cth: 50">
                <span class="hint">Cadangan sahaja. Anda boleh tukar semasa meluluskan tempahan.</span>
                @error('deposit_percentage')<span class="field-error">{{ $message }}</span>@enderror
            </label>

            <div id="qrFields" class="form-grid">
                <div class="form-row">
                    <label>Nama bank
                        <input name="bank_name" value="{{ old('bank_name', $shop->sp_bankName) }}">
                        @error('bank_name')<span class="field-error">{{ $message }}</span>@enderror
                    </label>
                    <label>No. akaun bank
                        <input name="bank_account" value="{{ old('bank_account', $shop->sp_bankAccount) }}">
                        @error('bank_account')<span class="field-error">{{ $message }}</span>@enderror
                    </label>
                </div>

                <label>Kod QR bayaran
                    @if($shop->sp_qrImage)
                        <span class="qr-preview"><img src="{{ asset('storage/'.$shop->sp_qrImage) }}" alt="Kod QR"></span>
                        <span class="check"><input type="checkbox" name="remove_qr" value="1"> Buang gambar QR semasa</span>
                    @endif
                    <input type="file" name="qr_image" accept="image/*">
                    @error('qr_image')<span class="field-error">{{ $message }}</span>@enderror
                </label>
            </div>
        </div>

        <button class="btn btn-dark">Simpan profil kedai <span>→</span></button>
    </form>
</div>

{{-- ================= TAB 2: TAILOR ================= --}}
<div class="tab-panel" id="tab-tukang-jahit" {!! $tailorErrors ? '' : 'hidden' !!}>

    <form method="POST" action="{{ route('profile.account') }}" class="form-card">
        @csrf @method('PUT')
        <span class="eyebrow">AKAUN</span>
        <h2>Maklumat tukang jahit</h2>

        <div class="form-grid">
            <label>E-mel (log masuk)
                <input value="{{ $user->u_email }}" disabled>
            </label>
            <div class="form-row">
                <label>Nama
                    <input name="name" value="{{ old('name', $user->u_name) }}" required>
                    @error('name')<span class="field-error">{{ $message }}</span>@enderror
                </label>
                <label>Telefon
                    <input name="phone" value="{{ old('phone', $user->u_phone) }}" required>
                    @error('phone')<span class="field-error">{{ $message }}</span>@enderror
                </label>
            </div>
        </div>
        <button class="btn btn-dark">Simpan akaun</button>
    </form>

    <form method="POST" action="{{ route('profile.password') }}" class="form-card">
        @csrf @method('PUT')
        <span class="eyebrow">KESELAMATAN</span>
        <h2>Tukar kata laluan</h2>

        <div class="form-grid">
            <label>Kata laluan semasa
                <input type="password" name="current_password" required>
                @error('current_password')<span class="field-error">{{ $message }}</span>@enderror
            </label>
            <div class="form-row">
                <label>Kata laluan baharu
                    <input type="password" name="password" minlength="8" required>
                    @error('password')<span class="field-error">{{ $message }}</span>@enderror
                </label>
                <label>Sahkan kata laluan
                    <input type="password" name="password_confirmation" required>
                </label>
            </div>
        </div>
        <button class="btn btn-outline">Tukar kata laluan</button>
    </form>
</div>

<script>
(function () {
    /* ---- payment field toggles ---- */
    var type = document.getElementById('paymentType');
    var method = document.getElementById('paymentMethod');
    var deposit = document.getElementById('depositField');
    var qr = document.getElementById('qrFields');
    function sync() {
        deposit.style.display = type.value === 'deposit_or_full' ? '' : 'none';
        qr.style.display = method.value === 'cash' ? 'none' : '';
    }
    type.addEventListener('change', sync);
    method.addEventListener('change', sync);
    sync();

    /* ---- tabs ---- */
    var buttons = document.querySelectorAll('.tab-btn');
    var panels  = document.querySelectorAll('.tab-panel');

    function show(name) {
        buttons.forEach(function (b) { b.classList.toggle('active', b.dataset.tab === name); });
        panels.forEach(function (p) { p.hidden = p.id !== 'tab-' + name; });
    }

    buttons.forEach(function (b) {
        b.addEventListener('click', function () {
            show(b.dataset.tab);
            history.replaceState(null, '', '#' + b.dataset.tab);
        });
    });

    // open the tab from the URL hash (e.g. after saving the account)
    var hash = location.hash.replace('#', '');
    if (hash === 'kedai' || hash === 'tukang-jahit') show(hash);
})();
</script>

</div>
@endsection
