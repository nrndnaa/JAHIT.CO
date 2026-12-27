@extends('layouts.app')
@section('title','Dashboard')
@section('heading','Dashboard')
@section('content')

@php
$first      = explode(' ', trim(auth()->user()->u_name))[0];
$payLabels  = ['unpaid' => 'Belum bayar', 'deposit_paid' => 'Deposit dibayar', 'fully_paid' => 'Dibayar penuh'];
$payTone    = ['unpaid' => 'pay-none', 'deposit_paid' => 'pay-half', 'fully_paid' => 'pay-full'];
$purposeLbl = ['fabric_measurement' => 'Kain & ukuran', 'pickup' => 'Ambil pesanan'];
$stageMap   = ['awaiting_fabric_choice' => 1, 'awaiting_fabric' => 1, 'fabric_received' => 2, 'in_progress' => 3, 'finished' => 4, 'awaiting_collection' => 5];
$stageName  = [1 => 'Kain', 2 => 'Kain diterima', 3 => 'Jahitan', 4 => 'Siap', 5 => 'Pengambilan'];
$pending    = $stats[0]['count'] ?? 0;
@endphp

<div class="dash">

{{-- ============ HERO: atelier worktable with measuring tape ============ --}}
<section class="atelier-hero">
    <div class="hero-text">
        <span class="eyebrow">MEJA KERJA ATELIER</span>
        <h1>Selamat datang, {{ $first }}.</h1>
        <p>
            @if($pending > 0)
                Ada <b>{{ $pending }} permintaan</b> baharu menunggu semakan anda.
            @else
                Tiada permintaan baharu. Teruskan jahitan hari ini.
            @endif
        </p>
        <div class="hero-actions-row">
            <a class="btn btn-light" href="{{ route('tailor.bookings.index') }}">Semak permintaan <span>→</span></a>
            <a class="btn btn-ghost-light" href="{{ route('tailor.slots.index') }}">Slot masa</a>
        </div>
    </div>

    <div class="day-tag" aria-label="Tarikh hari ini">
        <span>{{ now()->locale('ms')->translatedFormat('l') }}</span>
        <b>{{ now()->format('d') }}</b>
        <small>{{ now()->locale('ms')->translatedFormat('F Y') }}</small>
    </div>

    <div class="tape" aria-hidden="true"><em>cm</em></div>
</section>

{{-- ============ NOTICES ============ --}}
@if(!$shop || !$shop->sp_profileCompleted)
    <div class="notice">
        <span class="pin"></span>
        <div><b>Profil kedai belum lengkap.</b> Tempahan ditutup kepada pelanggan sehingga anda melengkapkan profil.</div>
        <a href="{{ route('profile.edit') }}">Lengkapkan →</a>
    </div>
@endif

@if($pendingPayments > 0)
    <div class="notice info">
        <span class="pin"></span>
        <div><b>{{ $pendingPayments }} bayaran</b> menunggu pengesahan anda.</div>
    </div>
@endif

{{-- ============ PRODUCTION PIPELINE ============ --}}
<div class="pipeline-wrap">
    <div class="pipeline">
        @foreach($stats as $i => $s)
            <a class="pipe-node tone-{{ $i + 1 }} {{ $s['count'] === 0 ? 'is-zero' : '' }}" href="{{ $s['url'] }}">
                <span class="pipe-step">0{{ $i + 1 }}</span>
                <strong>{{ $s['count'] }}</strong>
                <span class="pipe-label">{{ $s['label'] }}</span>
                <small>{{ $s['note'] }}</small>
            </a>
        @endforeach
    </div>

    <div class="spool-card">
        <div class="spool is-open"><b>{{ $activeOrders }}</b></div>
        <div>
            <span class="spool-title">Pesanan</span>
            <strong>{{ $activeOrders }}</strong>
            <small>sedang aktif</small>
        </div>
    </div>
</div>

{{-- ============ NOTICE BOARD ============ --}}
<div class="sec-head">
    <div>
        <span class="eyebrow">PAPAN NOTIS</span>
        <h2>Pengumuman terkini</h2>
    </div>
    <span class="stitch-line"></span>
    <a class="text-link" href="{{ route('announcements.index') }}">Urus pengumuman →</a>
</div>

<div class="noticeboard">
    @forelse($announcements as $a)
        <article class="note">
            <span class="eyebrow">{{ $a->date->locale('ms')->translatedFormat('j M Y') }}</span>
            <h3>{{ $a->a_title }}</h3>
            <p>{{ \Illuminate\Support\Str::limit($a->a_details, 130) }}</p>
        </article>
    @empty
        <div class="note note-empty">Tiada pengumuman buat masa ini.</div>
    @endforelse
</div>

{{-- ============ MAIN GRID ============ --}}
<div class="dash-grid">

    <div class="dash-main">

        {{-- ---------- requests as order tags ---------- --}}
        <div class="sec-head">
            <div>
                <span class="eyebrow">PERLU TINDAKAN</span>
                <h2>Permintaan menunggu semakan</h2>
            </div>
            <span class="stitch-line"></span>
            <a class="text-link" href="{{ route('tailor.bookings.index') }}">Semua →</a>
        </div>

        @if($requests->isEmpty())
            <div class="all-clear">✓ Semua permintaan sudah disemak.</div>
        @else
            <div class="ticket-list">
                @foreach($requests as $r)
                    <a class="ticket" href="{{ route('tailor.bookings.show', $r->booking_id) }}">
                        <div class="ticket-main">
                            <span class="ticket-code">B-{{ str_pad($r->booking_id, 4, '0', STR_PAD_LEFT) }}</span>
                            <strong>{{ $r->u_name }}</strong>
                            <small>{{ $r->sr_serviceName }} · {{ $r->b_quantity }} helai</small>
                            @if($r->b_requestedCompletion)<small class="due due-late">Pelanggan perlukan sebelum {{ \Illuminate\Support\Carbon::parse($r->b_requestedCompletion)->format('d M Y') }}</small>@endif
                        </div>
                        <div class="ticket-side">
                            <span>{{ $r->date->diffForHumans() }}</span>
                            <b>Semak →</b>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif

        {{-- ---------- active orders with stage tape ---------- --}}
        <div class="sec-head">
            <div>
                <span class="eyebrow">PESANAN AKTIF</span>
                <h2>Jahitan sedang berjalan</h2>
            </div>
            <span class="stitch-line"></span>
            <a class="text-link" href="{{ \Illuminate\Support\Facades\Route::has('tailor.orders.index') ? route('tailor.orders.index') : route('tailor.bookings.index', ['status' => 'approved']) }}">Semua →</a>
        </div>

        @if($orders->isEmpty())
            <div class="all-clear muted-clear">Tiada pesanan aktif buat masa ini.</div>
        @else
            <div class="order-list">
                @foreach($orders as $o)
                    @php
                    $stage    = $stageMap[$o->o_status] ?? 0;
                    $daysLeft = $o->due ? (int) now()->startOfDay()->diffInDays($o->due->copy()->startOfDay(), false) : null;
                    $late     = $o->o_isDelayed || ($daysLeft !== null && $daysLeft < 0);
                    @endphp

                    <a class="order-row {{ $late ? 'is-late' : '' }}" href="{{ \Illuminate\Support\Facades\Route::has('tailor.orders.show') ? route('tailor.orders.show', $o->order_id) : route('tailor.bookings.show', $o->booking_id) }}">
                        <div class="order-id">
                            <span class="ticket-code">{{ $o->o_orderNumber }}</span>
                            <strong>{{ $o->u_name }}</strong>
                            <small>{{ $o->sr_serviceName }}</small>
                        </div>

                        <div class="order-stage">
                            <div class="stage-bar" title="{{ $stageName[$stage] ?? '' }}">
                                @for($n = 1; $n <= 5; $n++)
                                    <i class="{{ $n < $stage ? 'on' : ($n === $stage ? 'now' : '') }}"></i>
                                @endfor
                            </div>
                            @include('partials.status', ['s' => $o->o_status])
                        </div>

                        <div class="order-meta">
                            <span class="due {{ $late ? 'due-late' : '' }}">
                                @if($daysLeft === null) —
                                @elseif($daysLeft < 0) Lewat {{ abs($daysLeft) }} hari
                                @elseif($daysLeft === 0) Siap hari ini
                                @elseif($daysLeft === 1) Siap esok
                                @else {{ $daysLeft }} hari lagi
                                @endif
                            </span>
                            <span class="pay {{ $payTone[$o->o_paymentStatus] ?? 'pay-none' }}">{{ $payLabels[$o->o_paymentStatus] ?? $o->o_paymentStatus }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    {{-- ---------- side: shop visits ---------- --}}
    <aside class="dash-side">
        <div class="sec-head">
            <div>
                <span class="eyebrow">TEMUJANJI</span>
                <h2>Pelanggan akan datang</h2>
            </div>
        </div>

        @if($appointments->isEmpty())
            <div class="all-clear muted-clear">Tiada temujanji akan datang.</div>
        @else
            <div class="visit-list">
                @foreach($appointments as $ap)
                    <a class="visit-item" href="{{ route('tailor.bookings.show', $ap->booking_id) }}">
                        <div class="visit-date"><b>{{ $ap->date->format('d') }}</b><span>{{ $ap->date->format('M') }}</span></div>
                        <div>
                            <strong>{{ $ap->u_name }}</strong>
                            <small>{{ $purposeLbl[$ap->ap_purpose] ?? $ap->ap_purpose }} · {{ $ap->o_orderNumber }}</small>
                        </div>
                        <span class="visit-time">{{ substr($ap->s_startTime, 0, 5) }}</span>
                    </a>
                @endforeach
            </div>
        @endif
    </aside>

</div>
</div>
@endsection
