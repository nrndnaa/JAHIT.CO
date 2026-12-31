@extends('layouts.app')
@section('title','Tempahan saya')
@section('heading','Tempahan saya')
@section('content')
<div class="page-medium">

<div class="page-head">
    <div>
        <span class="eyebrow">TEMPAHAN</span>
        <h2>Permintaan &amp; pesanan anda</h2>
        <p class="muted">Semak tempahan mengikut peringkat proses jahitan.</p>
    </div>
    <a class="btn btn-dark" href="{{ route('bookings.create') }}">Buat tempahan <span>→</span></a>
</div>

<nav class="customer-order-filters" aria-label="Tapis pesanan mengikut peringkat">
    <a href="{{ route('bookings.index') }}" @if($status === 'all') aria-current="page" @endif>Semua <span>{{ $bookings->count() }}</span></a>
    @foreach($statuses as $key => $label)
        <a href="{{ route('bookings.index', ['status' => $key]) }}" @if($status === $key) aria-current="page" @endif>{{ $label }} <span>{{ $counts[$key] ?? 0 }}</span></a>
    @endforeach
</nav>

@if($bookings->isEmpty())
    <div class="empty-state">
        <span>✳</span>
        <h3>Belum ada tempahan</h3>
        <p>Tempahan pertama anda hanya beberapa langkah lagi.</p>
    </div>
@elseif($visibleBookings->isEmpty())
    <div class="empty-state"><h3>Tiada rekod untuk status ini</h3><p>Pilih Semua untuk melihat semua tempahan dan pesanan.</p></div>
@else
    <div class="table-card">
        <table>
            <thead><tr><th>KOD</th><th>PERKHIDMATAN</th><th>TARIKH</th><th>STATUS</th><th></th></tr></thead>
            <tbody>
            @foreach($visibleBookings as $b)
                @php $new = $unread[$b->booking_id] ?? 0; @endphp
                <tr>
                    <td data-label="Kod"><b>{{ $b->o_orderNumber ?: 'B-'.str_pad($b->booking_id, 4, '0', STR_PAD_LEFT) }}</b></td>
                    <td data-label="Perkhidmatan">{{ $b->sr_serviceName }}</td>
                    <td data-label="Tarikh">{{ \Illuminate\Support\Carbon::parse($b->b_createdAt)->format('d M Y') }}</td>
                    <td data-label="Status">@include('partials.status', ['s' => $b->o_status ?: $b->b_status])</td>
                    <td class="mobile-table-actions">
                        <div class="row-actions">
                            <a class="btn btn-msg btn-sm" href="{{ route('bookings.messages', $b->booking_id) }}">
                                Mesej @if($new)<span class="msg-badge">{{ $new }}</span>@endif
                            </a>
                            <a class="btn btn-dark btn-sm" href="{{ $b->order_id ? route('tracking.show', $b->order_id) : route('bookings.show', $b->booking_id) }}">Buka</a>
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif

</div>
<style>
    .customer-order-filters { display:flex; flex-wrap:wrap; gap:8px; margin:18px 0; }
    .customer-order-filters a { display:inline-flex; align-items:center; gap:7px; padding:8px 13px; border:1px solid var(--line); border-radius:999px; background:var(--paper); color:var(--ink); text-decoration:none; font-size:13px; font-weight:600; }
    .customer-order-filters a span { padding:1px 6px; border-radius:999px; background:rgba(100,110,105,.12); }
    .customer-order-filters a[aria-current="page"] { background:var(--ink); color:white; border-color:var(--ink); }
    .customer-order-filters a[aria-current="page"] span { background:rgba(255,255,255,.2); }
    .customer-order-filters a:focus-visible { outline:2px solid var(--accent); outline-offset:3px; }
</style>
@endsection
