@extends('layouts.app')
@section('title','Profil')
@section('heading','Profil')
@section('content')
<div class="page-narrow">

@php
$typeLbl   = ['deposit_or_full' => 'Deposit atau bayaran penuh', 'full_only' => 'Bayaran penuh sahaja'];
$methodLbl = ['cash' => 'Tunai', 'qr' => 'QR', 'both' => 'Tunai & QR'];
$open      = (bool) $shop->sp_profileCompleted;
@endphp

{{-- ============ HERO: shop + tailor ============ --}}
<div class="shop-hero">
    <span class="brand-mark">J</span>
    <div>
        <span class="eyebrow">TUKANG JAHIT{{ $tailorUser ? ' · '.strtoupper($tailorUser->u_name) : '' }}</span>
        <h2>{{ $shop->sp_shopName }}</h2>
        @if($shop->sp_location)<p class="muted">{{ $shop->sp_location }}</p>@endif
    </div>
    <span class="status {{ $open ? 'status-completed' : 'status-cancelled' }}">
        {{ $open ? 'Tempahan dibuka' : 'Tempahan ditutup' }}
    </span>
</div>

@if($shop->sp_description)
    <div class="detail-card">
        <h4>Tentang kedai</h4>
        <p>{{ $shop->sp_description }}</p>
    </div>
@endif

{{-- ============ INFO ============ --}}
<div class="detail-card">
    <h4>Maklumat kedai</h4>
    <dl>
        @if($tailorUser)<div><dt>Tukang jahit</dt><dd>{{ $tailorUser->u_name }}</dd></div>@endif
        <div><dt>Telefon</dt><dd>{{ $shop->sp_phone ?: '—' }}</dd></div>
        <div><dt>Lokasi</dt><dd>{{ $shop->sp_location ?: '—' }}</dd></div>
        <div><dt>Tempoh kain sampai</dt><dd>{{ $shop->sp_fabricWaitDays }} hari</dd></div>
        <div><dt>Jenis bayaran</dt><dd>{{ $typeLbl[$shop->sp_paymentType] ?? '—' }}</dd></div>
        <div><dt>Kaedah bayaran</dt><dd>{{ $methodLbl[$shop->sp_paymentMethod] ?? '—' }}</dd></div>
    </dl>
</div>

{{-- ============ SERVICES ============ --}}
<div class="section-head">
    <div>
        <span class="eyebrow">PERKHIDMATAN</span>
        <h2>Servis ditawarkan</h2>
    </div>
</div>

@if($services->isEmpty())
    <div class="empty-state compact">Belum ada servis disenaraikan.</div>
@else
    <div class="service-list">
        @foreach($services as $s)
            <div class="service-item">
                <div>
                    <strong>{{ $s->sr_serviceName }}</strong>
                    @if($s->sr_description)<small>{{ $s->sr_description }}</small>@endif
                    @if($s->sr_referencePhoto)<img src="{{ asset('storage/'.$s->sr_referencePhoto) }}" alt="Contoh {{ $s->sr_serviceName }}" style="display:block;width:100%;max-width:220px;aspect-ratio:4/3;object-fit:cover;border-radius:12px;margin-top:10px">@endif
                </div>
                <div class="service-meta">
                    @if($s->sr_startPrice !== null)<b>Mula RM{{ number_format($s->sr_startPrice, 2) }}</b>@endif
                    @if($s->sr_duration)<span>~{{ $s->sr_duration }} hari</span>@endif
                </div>
            </div>
        @endforeach
    </div>
@endif

{{-- ============ ACTION ============ --}}
<div class="shop-actions">
    @if($open)
        <a class="btn btn-dark" href="{{ route('bookings.create') }}">Buat tempahan <span>→</span></a>
    @else
        <span class="muted">Tempahan akan dibuka tidak lama lagi.</span>
    @endif
</div>

</div>
@endsection
