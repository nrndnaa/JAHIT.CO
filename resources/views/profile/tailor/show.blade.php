@extends('layouts.app')
@section('title','Profil')
@section('heading','Profil')
@section('content')

<style>
.pv { width:100%; max-width:none; }
.pv-tabs { display: flex; gap: 4px; margin: 24px 0 20px; border-bottom: 1px solid #e7e4de; }
.pv-tab {
    background: none; border: 0; padding: 10px 18px; cursor: pointer; font: inherit;
    font-weight: 600; color: #8a857c; border-bottom: 2px solid transparent; margin-bottom: -1px;
}
.pv-tab:hover { color: #1c1c1c; }
.pv-tab.active { color: #1c1c1c; border-bottom-color: #1c1c1c; }
.pv-panel[hidden] { display: none; }

.pv-card { background: #fff; border: 1px solid #e7e4de; border-radius: 16px; padding: 8px 28px 12px; margin-bottom: 18px; }
.pv-card-head { display: flex; align-items: center; justify-content: space-between; padding: 18px 0 14px; border-bottom: 1px solid #efece6; }
.pv-card-head h3 { margin: 0; font-size: 16px; }
.pv-edit { font-size: 13px; font-weight: 600; color: #1c1c1c; text-decoration: none; padding: 6px 14px; border: 1px solid #d9d5cc; border-radius: 999px; }
.pv-edit:hover { background: #f4f2ee; }

.pv-list { margin: 0; }
.pv-row { display: grid; grid-template-columns: 200px 1fr; gap: 16px; padding: 14px 0; border-bottom: 1px solid #f1eee8; align-items: start; }
.pv-row:last-child { border-bottom: 0; }
.pv-row dt { color: #8a857c; font-size: 13px; margin: 0; }
.pv-row dd { margin: 0; font-weight: 500; overflow-wrap: anywhere; }
.pv-empty { color: #b3aea4; }

.pv-qr { display: inline-block; width: 160px; height: 160px; object-fit: contain; border: 1px solid #e7e4de; border-radius: 12px; padding: 8px; background: #fff; }
.pv-qr-missing { color: #b3aea4; font-size: 13px; }

.pv-service { display: flex; justify-content: space-between; gap: 16px; padding: 14px 0; border-bottom: 1px solid #f1eee8; }
.pv-service:last-child { border-bottom: 0; }
.pv-service strong { display: block; }
.pv-service small { color: #8a857c; }
.pv-service-meta { text-align: right; white-space: nowrap; }
.pv-service-meta span { display: block; color: #8a857c; font-size: 13px; }
.pv-none { padding: 18px 0; color: #8a857c; }

.pv-hero-side { display: flex; flex-direction: column; align-items: flex-end; gap: 10px; margin-left: auto; }

@media (max-width: 640px) {
    .pv-row { grid-template-columns: 1fr; gap: 4px; }
    .pv-card { padding: 4px 18px 8px; }
}
</style>

<div class="pv">

@php
$isOpen    = (bool) $shop->sp_profileCompleted;
$typeLbl   = ['deposit_or_full' => 'Deposit atau bayaran penuh', 'full_only' => 'Bayaran penuh sahaja'];
$methodLbl = ['cash' => 'Tunai', 'qr' => 'QR', 'both' => 'Tunai & QR'];
$since     = $user->u_createdAt ? \Illuminate\Support\Carbon::parse($user->u_createdAt)->format('d/m/Y') : null;
$shopName  = $shop->sp_shopName === 'Nama Kedai Jahit' ? null : $shop->sp_shopName;
$deposit   = $shop->sp_depositPercentage !== null ? rtrim(rtrim($shop->sp_depositPercentage, '0'), '.').'%' : null;
@endphp

{{-- ============ HERO ============ --}}
<div class="shop-hero">
    <span class="brand-mark">J</span>
    <div>
        <span class="eyebrow">TUKANG JAHIT · {{ strtoupper($user->u_name) }}</span>
        <h2>{{ $shopName ?? 'Kedai belum dinamakan' }}</h2>
        <p class="muted">
            {{ $shop->sp_location ?: 'Lokasi belum diisi' }}
            @if($shop->sp_phone) · {{ $shop->sp_phone }} @endif
        </p>
    </div>
    <div class="pv-hero-side">
        <span class="status {{ $isOpen ? 'status-completed' : 'status-cancelled' }}">
            {{ $isOpen ? 'Tempahan dibuka' : 'Tempahan ditutup' }}
        </span>
        <a class="btn btn-dark" href="{{ route('profile.edit') }}">Edit profil <span>→</span></a>
    </div>
</div>

@if(count($missing))
    <div class="shop-warning">
        <b>Tempahan masih ditutup kepada pelanggan.</b>
        Lengkapkan: {{ implode(', ', $missing) }}.
    </div>
@endif

{{-- ============ TABS ============ --}}
<div class="pv-tabs" role="tablist">
    <button type="button" class="pv-tab active" data-tab="kedai" role="tab">Profil kedai</button>
    <button type="button" class="pv-tab" data-tab="tukang-jahit" role="tab">Profil tukang jahit</button>
</div>

{{-- ================= TAB 1: SHOP ================= --}}
<div class="pv-panel" id="tab-kedai">

    {{-- shop info --}}
    <section class="pv-card">
        <div class="pv-card-head">
            <h3>Maklumat kedai</h3>
            <a class="pv-edit" href="{{ route('profile.edit') }}#kedai">Edit</a>
        </div>
        <dl class="pv-list">
            <div class="pv-row"><dt>Nama kedai</dt><dd>{!! $shopName ? e($shopName) : '<span class="pv-empty">—</span>' !!}</dd></div>
            <div class="pv-row"><dt>Telefon</dt><dd>{!! $shop->sp_phone ? e($shop->sp_phone) : '<span class="pv-empty">—</span>' !!}</dd></div>
            <div class="pv-row"><dt>Lokasi</dt><dd>{!! $shop->sp_location ? e($shop->sp_location) : '<span class="pv-empty">—</span>' !!}</dd></div>
            @if($shop->sp_description)
                <div class="pv-row"><dt>Penerangan</dt><dd>{{ $shop->sp_description }}</dd></div>
            @endif
            <div class="pv-row"><dt>Tempoh kain sampai</dt><dd>{{ $shop->sp_fabricWaitDays }} hari</dd></div>
        </dl>
    </section>

    {{-- payment --}}
    <section class="pv-card">
        <div class="pv-card-head">
            <h3>Tetapan bayaran</h3>
            <a class="pv-edit" href="{{ route('profile.edit') }}#kedai">Edit</a>
        </div>
        <dl class="pv-list">
            <div class="pv-row"><dt>Jenis bayaran</dt><dd>{{ $typeLbl[$shop->sp_paymentType] ?? '—' }}</dd></div>
            <div class="pv-row"><dt>Kaedah bayaran</dt><dd>{{ $methodLbl[$shop->sp_paymentMethod] ?? '—' }}</dd></div>
            <div class="pv-row"><dt>Deposit lalai</dt><dd>{!! $deposit ? e($deposit) : '<span class="pv-empty">—</span>' !!}</dd></div>
            <div class="pv-row"><dt>Bank</dt><dd>{!! $shop->sp_bankName ? e($shop->sp_bankName) : '<span class="pv-empty">—</span>' !!}</dd></div>
            <div class="pv-row"><dt>No. akaun</dt><dd>{!! $shop->sp_bankAccount ? e($shop->sp_bankAccount) : '<span class="pv-empty">—</span>' !!}</dd></div>
            <div class="pv-row">
                <dt>Kod QR</dt>
                <dd>
                    @if($shop->sp_qrImage)
                        <img class="pv-qr" src="{{ asset('storage/'.$shop->sp_qrImage) }}" alt="Kod QR"
                             onerror="this.style.display='none';this.nextElementSibling.style.display='block'">
                        <span class="pv-qr-missing" style="display:none">Gambar QR tidak dapat dimuatkan.</span>
                    @else
                        <span class="pv-empty">Belum dimuat naik</span>
                    @endif
                </dd>
            </div>
        </dl>
    </section>

    {{-- services --}}
    <section class="pv-card">
        <div class="pv-card-head">
            <h3>Servis ditawarkan</h3>
        </div>
        @if($services->isEmpty())
            <div class="pv-none">Belum ada servis disenaraikan.</div>
        @else
            @foreach($services as $s)
                <div class="pv-service">
                    <div>
                        <strong>{{ $s->sr_serviceName }}</strong>
                        @if($s->sr_description)<small>{{ $s->sr_description }}</small>@endif
                    </div>
                    <div class="pv-service-meta">
                        @if($s->sr_startPrice !== null)<b>Mula RM{{ number_format($s->sr_startPrice, 2) }}</b>@endif
                        @if($s->sr_duration)<span>~{{ $s->sr_duration }} hari</span>@endif
                    </div>
                </div>
            @endforeach
        @endif
    </section>
</div>

{{-- ================= TAB 2: TAILOR ================= --}}
<div class="pv-panel" id="tab-tukang-jahit" hidden>
    <section class="pv-card">
        <div class="pv-card-head">
            <h3>Maklumat tukang jahit</h3>
            <a class="pv-edit" href="{{ route('profile.edit') }}#tukang-jahit">Edit</a>
        </div>
        <dl class="pv-list">
            <div class="pv-row"><dt>Nama</dt><dd>{{ $user->u_name }}</dd></div>
            <div class="pv-row"><dt>E-mel</dt><dd>{{ $user->u_email }}</dd></div>
            <div class="pv-row"><dt>Telefon</dt><dd>{!! $user->u_phone ? e($user->u_phone) : '<span class="pv-empty">—</span>' !!}</dd></div>
            <div class="pv-row"><dt>Peranan</dt><dd>Tukang jahit</dd></div>
            <div class="pv-row"><dt>Ahli sejak</dt><dd>{!! $since ? e($since) : '<span class="pv-empty">—</span>' !!}</dd></div>
        </dl>
    </section>
</div>

<script>
(function () {
    var buttons = document.querySelectorAll('.pv-tab');
    var panels  = document.querySelectorAll('.pv-panel');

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

    var hash = location.hash.replace('#', '');
    if (hash === 'kedai' || hash === 'tukang-jahit') show(hash);
})();
</script>

</div>
@endsection
