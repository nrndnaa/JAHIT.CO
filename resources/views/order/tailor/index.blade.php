@extends('layouts.app')
@section('title','Pesanan')
@section('heading','Pesanan')
@section('content')

<style>
.to { width: 100%; max-width: none; }
.to-tabs { display: flex; gap: 8px; margin-bottom: 18px; flex-wrap: wrap; }
.to-tabs a { padding: 7px 16px; border: 1px solid #d9d5cc; border-radius: 999px; text-decoration: none; color: #1c1c1c; font-size: 14px; }
.to-tabs a.on { background: #1c1c1c; color: #fff; border-color: #1c1c1c; }
.to-card { display: flex; align-items: center; gap: 18px; background: #fff; border: 1px solid #e7e4de; border-radius: 16px; padding: 16px 22px; margin-bottom: 12px; }
.to-main { flex: 1; min-width: 0; }
.to-main h3 { margin: 2px 0 2px; font-size: 16px; }
.to-pill { display: inline-block; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 600; background: #f1eee8; color: #5b574f; }
.to-pill.ok { background: #e4f3e7; color: #1f6b34; } .to-pill.warn { background: #fff1d6; color: #8a5a00; } .to-pill.bad { background: #fbe3e1; color: #a12b22; }
.to-empty { background: #fff; border: 1px solid #e7e4de; border-radius: 16px; padding: 32px; text-align: center; color: #8a857c; }
</style>

@php
$label = [
    'awaiting_fabric_choice' => ['Menunggu pilihan kain', 'warn'], 'awaiting_fabric' => ['Menunggu kain', 'warn'],
    'fabric_received' => ['Kain diterima', 'ok'], 'in_progress' => ['Dalam jahitan', 'ok'], 'finished' => ['Siap', 'ok'],
    'awaiting_collection' => ['Menunggu pengambilan', 'warn'], 'completed' => ['Selesai', 'ok'], 'cancelled' => ['Dibatalkan', 'bad'],
];
@endphp

<div class="to">
    <section class="board-hero tailor-page-hero">
        <div>
            <span class="eyebrow">URUSAN ATELIER</span>
            <h2>Pesanan pelanggan</h2>
            <p class="muted">Semak status kerja dan tindakan yang diperlukan untuk setiap tempahan.</p>
        </div>
        <div class="board-count"><b>{{ $orders->total() }}</b><small>jumlah pesanan</small></div>
    </section>
    <div class="to-tabs">
        @foreach(['aktif' => 'Aktif', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan', 'semua' => 'Semua'] as $k => $t)
            <a class="{{ $filter === $k ? 'on' : '' }}" href="{{ route('tailor.orders.index', ['status' => $k]) }}">{{ $t }}</a>
        @endforeach
    </div>

    @forelse($orders as $o)
        @php [$text, $tone] = $label[$o->o_status] ?? [$o->o_status, '']; @endphp
        <div class="to-card">
            <div class="to-main">
                <span class="eyebrow">{{ $o->o_orderNumber }}</span>
                <h3>{{ $o->sr_serviceName }} — {{ $o->u_name }}</h3>
                <small class="muted">{{ $o->b_quantity }} helai · RM{{ number_format($o->o_totalPrice, 2) }}</small>
            </div>
            <div>
                <span class="to-pill {{ $tone }}">{{ $text }}</span>
                @if($o->pending_pay > 0)<span class="to-pill warn">Bayaran perlu disemak</span>@endif
            </div>
            <a class="btn btn-outline" href="{{ route('tailor.orders.show', $o->order_id) }}">Buka</a>
        </div>
    @empty
        <div class="to-empty">Tiada pesanan.</div>
    @endforelse

    {{ $orders->links() }}
</div>
@endsection
