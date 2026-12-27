@extends('layouts.app')
@section('title','Jejak pesanan')
@section('heading','Jejak pesanan')
@section('content')
@php
    $labels = [
        'awaiting_fabric_choice' => ['Menunggu pilihan kain', 'warn'],
        'awaiting_fabric' => ['Menunggu kain', 'warn'],
        'fabric_received' => ['Kain diterima', 'ok'],
        'in_progress' => ['Dalam jahitan', 'ok'],
        'finished' => ['Siap', 'ok'],
        'awaiting_collection' => ['Menunggu pengambilan', 'warn'],
        'completed' => ['Selesai', 'ok'],
        'cancelled' => ['Dibatalkan', 'bad'],
    ];
    $bookingLabels = [
        'pending' => ['Menunggu semakan', 'warn'],
        'rejected' => ['Ditolak', 'bad'],
        'cancelled' => ['Dibatalkan', 'bad'],
    ];
@endphp

<div class="page-medium tracking-page">
    <section class="board-hero tracking-hero">
        <div>
            <span class="eyebrow">RUJUKAN JAHITAN ANDA</span>
            <h2>Jejak pesanan</h2>
            <p class="muted">Semak perkembangan tempahan, bayaran dan pesanan anda di satu tempat.</p>
        </div>
        <div class="board-count"><b>{{ $orders->count() + $requests->count() }}</b><small>rekod anda</small></div>
    </section>

    @if($requests->isNotEmpty())
        <section class="tracking-section">
            <div class="section-head">
                <div><span class="eyebrow">PERMINTAAN TEMPAHAN</span><h2>Menunggu atau belum menjadi pesanan</h2></div>
                <a class="text-link" href="{{ route('bookings.index') }}">Lihat semua tempahan →</a>
            </div>
            <div class="tracking-grid tracking-request-grid">
                @foreach($requests as $requestItem)
                    @php [$requestText, $requestTone] = $bookingLabels[$requestItem->b_status] ?? [$requestItem->b_status, '']; @endphp
                    <article class="tracking-card request-card">
                        <div class="request-info">
                        <div class="tracking-card-top"><span class="eyebrow">B-{{ str_pad((string) $requestItem->booking_id, 4, '0', STR_PAD_LEFT) }}</span><span class="tk-pill {{ $requestTone }}">{{ $requestText }}</span></div>
                        <h3>{{ $requestItem->sr_serviceName }}@if($requestItem->b_style) — {{ $requestItem->b_style }}@endif</h3>
                        <p>{{ $requestItem->b_quantity }} helai · Dihantar {{ \Illuminate\Support\Carbon::parse($requestItem->b_createdAt)->format('d M Y') }}</p>
                        </div>
                        <a class="btn btn-dark btn-sm" href="{{ route('bookings.show', $requestItem->booking_id) }}">Buka permintaan →</a>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <section class="tracking-section">
        <div class="section-head">
            <div><span class="eyebrow">PESANAN ANDA</span><h2>Perkembangan jahitan</h2></div>
            <a class="btn btn-dark btn-sm" href="{{ route('bookings.create') }}">＋ Tempah jahitan</a>
        </div>

        @if($orders->isEmpty())
            <div class="empty-state tracking-empty">
                <span>✂</span><h3>Belum ada pesanan</h3>
                <p>Selepas permintaan diluluskan oleh tukang jahit, pesanan dan statusnya akan dipaparkan di sini.</p>
                <a class="btn btn-dark" href="{{ route('bookings.index') }}">Lihat tempahan saya →</a>
            </div>
        @else
            <div class="tracking-tools">
                <label for="trackingSearch">Cari pesanan</label>
                <input id="trackingSearch" type="search" placeholder="Nombor pesanan atau nama servis" autocomplete="off">
                <label for="trackingFilter">Status</label>
                <select id="trackingFilter">
                    <option value="all">Semua pesanan</option>
                    <option value="active">Dalam proses</option>
                    <option value="cancelled">Dibatalkan</option>
                </select>
            </div>
            <p id="trackingNoResults" class="tracking-no-results" role="status" hidden>Tiada pesanan sepadan. Cuba carian atau status lain.</p>
            <div class="tracking-grid">
                @foreach($orders as $order)
                    @php
                        [$statusText, $statusTone] = $labels[$order->o_status] ?? [$order->o_status, ''];
                        $stage = match ($order->o_status) {
                            'awaiting_fabric_choice', 'awaiting_fabric' => 0,
                            'fabric_received' => 1,
                            'in_progress' => 2,
                            'finished', 'awaiting_collection' => 3,
                            'completed' => 4,
                            default => -1,
                        };
                        $filterStatus = in_array($order->o_status, ['completed', 'cancelled'], true) ? $order->o_status : 'active';
                    @endphp
                    <article class="tracking-card order-track-card" data-status="{{ $filterStatus }}" data-search="{{ $order->o_orderNumber }} {{ $order->sr_serviceName }} {{ $order->b_style }}">
                        <div class="tracking-list-info">
                        <div class="tracking-card-top">
                            <span class="eyebrow">{{ $order->o_orderNumber }}</span>
                            <span class="tk-pill {{ $statusTone }}">{{ $statusText }}</span>
                        </div>
                        <h3>{{ $order->sr_serviceName }}@if($order->b_style) — {{ $order->b_style }}@endif</h3>
                        <p class="tracking-meta">{{ $order->b_quantity }} helai @if($order->o_expectedCompletion) · Jangkaan siap {{ \Illuminate\Support\Carbon::parse($order->o_expectedCompletion)->format('d M Y') }} @endif</p>
                        </div>
                        <div class="tracking-card-bottom">
                            <div><strong>RM{{ number_format($order->o_totalPrice, 2) }}</strong><small>Dibayar RM{{ number_format($order->o_amountPaid, 2) }}</small></div>
                            <a class="btn btn-dark btn-sm" href="{{ route('tracking.show', $order->order_id) }}" aria-label="Jejak pesanan {{ $order->o_orderNumber }}">Jejak pesanan →</a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</div>

<style>
    .tracking-page { max-width:none; width:100%; }
    .tracking-hero { margin-bottom:18px; }
    .tracking-section { margin-top:24px; }
    .tracking-section > .section-head { margin-top:0; }
    .tracking-section .section-head h2 { margin:4px 0 0; }
    .tracking-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; }
    .tracking-card { min-width:0; padding:18px 20px; background:var(--paper); border:1px solid var(--line); border-radius:16px; box-shadow:0 8px 24px -22px rgba(32,43,60,.45); }
    .tracking-card-top { display:flex; align-items:center; justify-content:space-between; gap:10px; }
    .tracking-card h3 { margin:12px 0 4px; font:600 19px/1.3 var(--font-display); }
    .tracking-card p { margin:0; color:var(--muted); font-size:13px; }
    .tracking-card .tk-pill { display:inline-block; padding:4px 11px; border-radius:999px; font-size:11px; font-weight:700; background:var(--bg); color:var(--muted); white-space:nowrap; }
    .tracking-card .tk-pill.ok { background:#e4f3e7; color:#1f6b34; }
    .tracking-card .tk-pill.warn { background:#fff1d6; color:#8a5a00; }
    .tracking-card .tk-pill.bad { background:#fbe3e1; color:#a12b22; }
    .tracking-card-bottom { display:flex; justify-content:space-between; align-items:center; gap:12px; margin-top:16px; padding-top:12px; border-top:1px dashed var(--line); }
    .tracking-card-bottom strong,.tracking-card-bottom small { display:block; }
    .tracking-card-bottom small { margin-top:2px; color:var(--muted); font-size:12px; }
    .request-card { display:flex; flex-direction:column; align-items:flex-start; }
    .request-card .text-link { margin-top:12px; }
    .tracking-empty { margin:12px 0; }
    .tracking-tools { display:flex; align-items:center; flex-wrap:wrap; gap:10px 14px; margin:0 0 16px; }
    .tracking-tools label { font-size:14px; font-weight:600; color:var(--ink); }
    .tracking-tools input,.tracking-tools select { min-height:44px; padding:9px 12px; border:1px solid var(--line); border-radius:10px; background:var(--paper); color:var(--ink); font:inherit; }
    .tracking-tools input { flex:1; min-width:180px; }
    .tracking-tools :focus-visible,.tracking-card a:focus-visible { outline:2px solid var(--accent); outline-offset:3px; }
    .tracking-steps { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); list-style:none; padding:0; margin:18px 0 0; gap:4px; }
    .tracking-steps li { border-top:4px solid var(--line); padding-top:6px; font-size:11px; color:var(--muted); }
    .tracking-steps .done { border-color:#71917d; }
    .tracking-steps .current { border-color:var(--accent); color:var(--ink); font-weight:700; }
    .tracking-no-results { color:var(--muted); }
    .order-track-card[hidden] { display:none; }
    .tracking-grid { grid-template-columns: minmax(0,1fr); gap:0; background:var(--paper); border:1px solid var(--line); border-radius:16px; overflow:hidden; }
    .tracking-grid:empty { display:none; }
    .tracking-grid .tracking-card { border:0; border-radius:0; box-shadow:none; padding:18px 22px; }
    .tracking-grid .tracking-card + .tracking-card { border-top:1px solid var(--line); }
    .order-track-card { display:flex; align-items:center; justify-content:space-between; gap:24px; }
    .tracking-list-info { flex:1; min-width:0; }
    .tracking-list-info .tracking-card-top { justify-content:flex-start; flex-wrap:wrap; }
    .tracking-list-info h3 { margin:6px 0 4px; }
    .order-track-card .tracking-card-bottom { border:0; padding:0; margin:0; gap:20px; }
    .tracking-request-grid .request-card .tracking-card-top { width:100%; }
    .tracking-request-grid .request-card { flex-direction:row; align-items:center; justify-content:space-between; gap:16px; }
    .request-info { flex:1; min-width:0; }
    .tracking-request-grid .request-card .btn { margin:0; flex-shrink:0; }
    @media(max-width:800px) {
        .order-track-card { flex-wrap:wrap; gap:12px; }
        .tracking-list-info { flex-basis:100%; }
        .order-track-card .tracking-card-bottom { width:100%; justify-content:space-between; }
        .tracking-request-grid .request-card { flex-wrap:wrap; }
    }
    @media(max-width:640px) { .tracking-grid { grid-template-columns:1fr; } .tracking-card { padding:16px; } }
</style>
<script>
    (() => {
        const search = document.getElementById('trackingSearch');
        const filter = document.getElementById('trackingFilter');
        if (!search || !filter) return;
        const cards = [...document.querySelectorAll('.order-track-card')];
        const update = () => {
            const term = search.value.trim().toLocaleLowerCase();
            let visible = 0;
            cards.forEach(card => {
                const match = card.dataset.search.toLocaleLowerCase().includes(term)
                    && (filter.value === 'all' || card.dataset.status === filter.value);
                card.hidden = !match;
                if (match) visible++;
            });
            document.getElementById('trackingNoResults').hidden = visible > 0;
        };
        search.addEventListener('input', update);
        filter.addEventListener('change', update);
    })();
</script>
@endsection
