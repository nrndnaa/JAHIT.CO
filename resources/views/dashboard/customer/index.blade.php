@extends('layouts.app')
@section('title','Dashboard')
@section('heading','Dashboard')
@section('content')

@php
$first     = explode(' ', trim(auth()->user()->u_name))[0];
$stageMap  = ['awaiting_fabric_choice' => 1, 'awaiting_fabric' => 1, 'fabric_received' => 2, 'in_progress' => 3, 'finished' => 4, 'awaiting_collection' => 5, 'completed' => 6];
$stageName = [1 => 'Kain', 2 => 'Kain diterima', 3 => 'Jahitan', 4 => 'Siap', 5 => 'Pengambilan', 6 => 'Selesai'];

// what the customer should do next, by order status
$actions = [
    'awaiting_fabric_choice' => ['Pilih kain & cara ukuran',   'Tempahan anda diluluskan. Pilih kain dan cara ukuran untuk meneruskan.'],
    'awaiting_fabric'        => ['Pastikan kain sampai',       'Kain perlu sampai sebelum tarikh akhir supaya pesanan tidak dibatalkan.'],
    'fabric_received'        => ['Mulakan pembayaran',         'Kain sudah diterima. Buat bayaran untuk mula dijahit.'],
    'finished'               => ['Pesanan anda sudah siap',    'Jelaskan baki bayaran dan pilih cara ambil order.'],
    'awaiting_collection'    => ['Sahkan penerimaan',          'Tekan sahkan selepas anda menerima pesanan.'],
];

$hasTracking = \Illuminate\Support\Facades\Route::has('tracking.show');
$link = function ($b) use ($hasTracking) {
    return ($hasTracking && ($b->order_id ?? null))
        ? route('tracking.show', $b->order_id)
        : route('bookings.show', $b->booking_id);
};

$active  = $bookings->filter(fn ($b) => $b->o_status && !in_array($b->o_status, ['completed', 'cancelled']))->count();
$waiting = $bookings->where('b_status', 'pending')->count();
$next    = $bookings->first(fn ($b) => isset($actions[$b->o_status ?? '']));
@endphp

<div class="dash">

{{-- ============ HERO ============ --}}
<section class="atelier-hero">
    <div class="hero-text">
        <span class="eyebrow">RUANG TEMPAHAN ANDA</span>
        <h1>Salam, {{ $first }}.</h1>
        <p>
            @if($active > 0)
                Anda ada <b>{{ $active }} pesanan</b> yang sedang berjalan.
            @elseif($waiting > 0)
                Permintaan anda sedang disemak oleh tukang jahit.
            @else
                Jahit sesuatu yang terasa seperti anda. Mulakan tempahan pertama.
            @endif
        </p>
        <div class="hero-actions-row">
            <a class="btn btn-light" href="{{ route('bookings.create') }}">Buat tempahan <span>→</span></a>
            <a class="btn btn-ghost-light" href="{{ route('bookings.index') }}">Tempahan saya</a>
        </div>
    </div>

    <div class="day-tag" aria-label="Tarikh hari ini">
        <span>{{ now()->locale('ms')->translatedFormat('l') }}</span>
        <b>{{ now()->format('d') }}</b>
        <small>{{ now()->locale('ms')->translatedFormat('F Y') }}</small>
    </div>

    <div class="tape" aria-hidden="true"><em>cm</em></div>
</section>

{{-- ============ NEXT STEP ============ --}}
@if($next)
    <a class="next-step" href="{{ $link($next) }}">
        <span class="needle" aria-hidden="true">✂</span>
        <div>
            <span class="next-tag">LANGKAH SETERUSNYA</span>
            <strong>{{ $actions[$next->o_status][0] }}</strong>
            <p>{{ $next->code }} · {{ $next->sr_serviceName }}. {{ $actions[$next->o_status][1] }}</p>
        </div>
        <b>Teruskan →</b>
    </a>
@elseif($waiting > 0)
    <div class="notice info">
        <span class="pin"></span>
        <div><b>{{ $waiting }} permintaan</b> menunggu semakan tukang jahit. Anda akan dimaklumkan sebaik sahaja ia dijawab.</div>
    </div>
@endif

{{-- ============ NOTICE BOARD ============ --}}
<div class="sec-head">
    <div>
        <span class="eyebrow">DARI ATELIER</span>
        <h2>Pengumuman terkini</h2>
    </div>
    <span class="stitch-line"></span>
    <a class="text-link" href="{{ route('announcements.index') }}">Semua →</a>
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

{{-- ============ MY ORDERS ============ --}}
<div class="sec-head">
    <div>
        <span class="eyebrow">KEMAS KINI</span>
        <h2>Pesanan anda</h2>
    </div>
    <span class="stitch-line"></span>
    <a class="text-link" href="{{ route('bookings.index') }}">Lihat semua →</a>
</div>

@if($bookings->isEmpty())

    <div class="how-card">
        <h3>Bagaimana ia berfungsi</h3>
        <ol class="how-steps">
            <li><b>1</b><strong>Hantar permintaan</strong><small>Pilih servis dan ceritakan rekaan anda.</small></li>
            <li><b>2</b><strong>Sebut harga</strong><small>Tukang jahit meluluskan dan memberi harga.</small></li>
            <li><b>3</b><strong>Kain &amp; ukuran</strong><small>Hantar kain atau sampel, atau datang diukur.</small></li>
            <li><b>4</b><strong>Jahitan</strong><small>Jejak setiap langkah di sini.</small></li>
            <li><b>5</b><strong>Ambil pesanan</strong><small>Ambil sendiri atau minta dipos.</small></li>
        </ol>
        <a class="btn btn-dark" href="{{ route('bookings.create') }}">Buat tempahan pertama <span>→</span></a>
    </div>

@else

    <div class="order-list">
        @foreach($bookings as $b)
            @php
            $stage    = $stageMap[$b->o_status ?? ''] ?? 0;
            $due      = $b->due ?? null;
            $daysLeft = $due ? (int) now()->startOfDay()->diffInDays($due->copy()->startOfDay(), false) : null;
            $needsYou = isset($actions[$b->o_status ?? '']);
            @endphp

            <a class="order-row {{ $needsYou ? 'is-action' : '' }}" href="{{ $link($b) }}">
                <div class="order-id">
                    <span class="ticket-code">{{ $b->code }}</span>
                    <strong>{{ $b->sr_serviceName }}</strong>
                    <small>Dihantar {{ $b->date->format('d M Y') }}</small>
                </div>

                <div class="order-stage">
                    @if($stage)
                        <div class="stage-bar" title="{{ $stageName[$stage] ?? '' }}">
                            @for($n = 1; $n <= 5; $n++)
                                <i class="{{ $n < $stage ? 'on' : ($n === $stage ? 'now' : '') }}"></i>
                            @endfor
                        </div>
                    @endif
                    @include('partials.status', ['s' => $b->status])
                </div>

                <div class="order-meta">
                    @if($needsYou)
                        <span class="due due-late">Perlu tindakan</span>
                    @elseif($daysLeft !== null && $stage && $stage < 4)
                        <span class="due">
                            @if($daysLeft < 0) Dilewatkan
                            @elseif($daysLeft === 0) Siap hari ini
                            @elseif($daysLeft === 1) Siap esok
                            @else Siap dalam {{ $daysLeft }} hari
                            @endif
                        </span>
                    @else
                        <span class="pay">{{ $b->date->diffForHumans() }}</span>
                    @endif
                </div>
            </a>
        @endforeach
    </div>

@endif

</div>
@endsection
