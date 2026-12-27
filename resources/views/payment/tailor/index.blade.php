@extends('layouts.app')
@section('title','Sejarah transaksi')
@section('heading','Sejarah transaksi')
@section('content')

@php
    $typeLabels   = ['deposit' => 'Deposit', 'balance' => 'Baki', 'full' => 'Penuh', 'postage' => 'Kos pos'];
    $statusLabels = ['pending' => 'Perlu disemak', 'confirmed' => 'Diterima', 'rejected' => 'Ditolak'];
    $tabs         = ['semua' => 'Semua', 'pending' => 'Perlu disemak', 'confirmed' => 'Diterima', 'rejected' => 'Ditolak'];
@endphp

<div class="finance-wrap">

    {{-- ===== header ===== --}}
    <div class="finance-intro">
        <div>
            <span class="eyebrow">KEWANGAN ATELIER</span>
            <h2>Sejarah transaksi</h2>
            <p class="muted">Semak bayaran pelanggan dan status pengesahan.</p>
        </div>
        <a class="btn btn-dark" href="{{ route('tailor.reports.index') }}">Lihat laporan <span>→</span></a>
    </div>

    {{-- ===== stats ===== --}}
    <div class="finance-stats">
        <article>
            <small>Jumlah direkodkan</small>
            <strong>{{ number_format($totals->count) }}</strong>
            <span>transaksi</span>
        </article>
        <article class="stat-good">
            <small>Bayaran diterima</small>
            <strong>RM{{ number_format($totals->received ?? 0, 2) }}</strong>
            <span>telah disahkan</span>
        </article>
        <article class="{{ $totals->pending > 0 ? 'stat-warn' : '' }}">
            <small>Perlu disemak</small>
            <strong>{{ number_format($totals->pending) }}</strong>
            <span>transaksi menunggu</span>
        </article>
    </div>

    {{-- ===== tabs ===== --}}
    <nav class="finance-tabs">
        @foreach($tabs as $key => $label)
            <a class="{{ $status === $key ? 'active' : '' }}"
               href="{{ route('tailor.payments.index', ['status' => $key]) }}">{{ $label }}</a>
        @endforeach
    </nav>

    {{-- ===== table ===== --}}
    <div class="finance-table-wrap">
        <table class="finance-table">
            <thead>
                <tr>
                    <th>Tarikh</th>
                    <th>Pelanggan / Pesanan</th>
                    <th>Jenis</th>
                    <th>Kaedah</th>
                    <th class="num">Jumlah</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            @forelse($payments as $p)
                @php $paidAt = \Illuminate\Support\Carbon::parse($p->p_paidAt); @endphp
                <tr>
                    <td data-label="Tarikh">
                        <span class="cell-main">{{ $paidAt->format('d M Y') }}</span>
                        <small>{{ $paidAt->format('g:i A') }}</small>
                    </td>
                    <td data-label="Pelanggan">
                        <span class="cell-main">{{ $p->u_name }}</span>
                        <small>{{ $p->o_orderNumber }}</small>
                    </td>
                    <td data-label="Jenis">
                        <span class="type-chip">{{ $typeLabels[$p->p_splitType] ?? $p->p_splitType }}</span>
                    </td>
                    <td data-label="Kaedah">{{ $p->p_paymentMethod === 'qr' ? 'QR' : 'Tunai' }}</td>
                    <td data-label="Jumlah" class="num">
                        <span class="cell-main">RM{{ number_format($p->p_amountPaid, 2) }}</span>
                    </td>
                    <td data-label="Status">
                        <span class="finance-status {{ $p->p_status }}">
                            {{ $statusLabels[$p->p_status] ?? $p->p_status }}
                        </span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="finance-empty">
                        <span class="empty-icon">✳</span>
                        <b>Tiada transaksi</b>
                        <small>Belum ada transaksi untuk paparan ini.</small>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="finance-pager">{{ $payments->withQueryString()->links() }}</div>
</div>
@endsection
