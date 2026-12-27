@extends('layouts.app')
@section('title','Ukuran')
@section('heading','Ukuran')
@section('content')

<style>
.ms { width: 100%; max-width: none; }
.ms-tabs { display: flex; gap: 8px; margin-bottom: 18px; flex-wrap: wrap; }
.ms-tabs a { padding: 7px 16px; border: 1px solid #d9d5cc; border-radius: 999px; text-decoration: none; color: #1c1c1c; font-size: 14px; }
.ms-tabs a.on { background: #1c1c1c; color: #fff; border-color: #1c1c1c; }
.ms-card { display: flex; align-items: center; gap: 18px; background: #fff; border: 1px solid #e7e4de; border-radius: 16px; padding: 16px 22px; margin-bottom: 12px; }
.ms-main { flex: 1; min-width: 0; }
.ms-main h3 { margin: 2px 0 2px; font-size: 16px; }
.ms-pill { display: inline-block; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 600; background: #f1eee8; color: #5b574f; }
.ms-pill.ok { background: #e4f3e7; color: #1f6b34; }
.ms-pill.warn { background: #fff1d6; color: #8a5a00; }
.ms-empty { background: #fff; border: 1px solid #e7e4de; border-radius: 16px; padding: 32px; text-align: center; color: #8a857c; }
@media (max-width: 640px) { .ms-card { flex-wrap: wrap; } }
</style>

<div class="ms">
    <section class="board-hero tailor-page-hero">
        <div>
            <span class="eyebrow">REKOD PELANGGAN</span>
            <h2>Ukuran jahitan</h2>
            <p class="muted">Simpan dan semak ukuran pelanggan untuk setiap tempahan.</p>
        </div>
        <div class="board-count"><b>{{ $counts['semua'] }}</b><small>rekod tempahan</small></div>
    </section>
    <div class="ms-tabs">
        @foreach(['belum' => 'Belum diukur', 'sudah' => 'Sudah diukur', 'semua' => 'Semua'] as $k => $t)
            <a class="{{ $filter === $k ? 'on' : '' }}" href="{{ route('tailor.measurements.index', ['status' => $k]) }}">{{ $t }} ({{ $counts[$k] }})</a>
        @endforeach
    </div>

    @forelse($orders as $o)
        <div class="ms-card">
            <div class="ms-main">
                <span class="eyebrow">{{ $o->o_orderNumber }}</span>
                <h3>{{ $o->u_name }}</h3>
                <small class="muted">
                    {{ $o->sr_serviceName }} · {{ $o->b_quantity }} helai
                    @if($o->m_updatedAt && $o->measured) · Dikemas kini {{ \Illuminate\Support\Carbon::parse($o->m_updatedAt)->format('d M Y') }}@endif
                </small>
            </div>
            <div>
                @include('partials.status', ['s' => $o->o_status])
                <span class="ms-pill {{ $o->measured ? 'ok' : 'warn' }}">{{ $o->measured ? 'Sudah diukur' : 'Belum diukur' }}</span>
            </div>
            <a class="btn btn-outline" href="{{ route('tailor.measurements.edit', $o->order_id) }}">
                {{ $o->measured ? 'Lihat ukuran' : 'Lihat rekod' }} <span>→</span>
            </a>
        </div>
    @empty
        <div class="ms-empty">Tiada pesanan dalam senarai ini.</div>
    @endforelse

    {{ $orders->links() }}
</div>
@endsection
