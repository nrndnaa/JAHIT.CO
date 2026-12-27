@extends('layouts.app')
@section('title','Sejarah transaksi')
@section('heading','Sejarah transaksi')
@section('content')

<style>
.finance-stats strong, .finance-table .amount { font-family: var(--font-display); letter-spacing: -.01em; }
.finance-table .amount { font-size: 17px; font-weight: 600; }
.finance-table .num { text-align: right; }
</style>

@php
$typeLbl   = ['deposit' => 'Deposit', 'balance' => 'Baki', 'full' => 'Penuh', 'postage' => 'Kos pos'];
$statusLbl = ['pending' => 'Perlu disemak', 'confirmed' => 'Diterima', 'rejected' => 'Ditolak'];
@endphp

<div class="finance-wrap">

    <div class="finance-intro">
        <div>
            <span class="eyebrow">KEWANGAN ATELIER</span>
            <h2>Sejarah transaksi</h2>
            <p class="muted">Semak bayaran pelanggan dan status pengesahan.</p>
        </div>
        <a class="btn btn-dark" href="{{ route('tailor.reports.index') }}">Lihat laporan <span>→</span></a>
    </div>

    <div class="finance-stats">
        <article><small>Jumlah direkodkan</small><strong>{{ $totals->count }}</strong><span>transaksi</span></article>
        <article class="stat-good"><small>Bayaran diterima</small><strong>RM{{ number_format($totals->received ?? 0, 2) }}</strong><span>telah disahkan</span></article>
        <article class="{{ $totals->pending > 0 ? 'stat-warn' : '' }}"><small>Perlu disemak</small><strong>{{ $totals->pending }}</strong><span>transaksi menunggu</span></article>
    </div>

    <nav class="finance-tabs">
        @foreach(['semua' => 'Semua', 'pending' => 'Perlu disemak', 'confirmed' => 'Diterima', 'rejected' => 'Ditolak'] as $key => $label)
            <a class="{{ $status === $key ? 'active' : '' }}" href="{{ route('tailor.payments.index', ['status' => $key]) }}">{{ $label }}</a>
        @endforeach
    </nav>

    <div class="finance-table-wrap">
        <table class="finance-table">
            <thead>
                <tr>
                    <th>Tarikh</th><th>Pelanggan / Pesanan</th><th>Jenis</th><th>Kaedah</th>
                    <th class="num">Jumlah</th><th>Status</th>
                </tr>
            </thead>
            <tbody>
            @forelse($payments as $p)
                <tr>
                    <td data-label="Tarikh">
                        {{ \Illuminate\Support\Carbon::parse($p->p_paidAt)->format('d M Y') }}
                        <small>{{ \Illuminate\Support\Carbon::parse($p->p_paidAt)->format('g:i A') }}</small>
                    </td>
                    <td data-label="Pelanggan"><span class="cell-main">{{ $p->u_name }}</span><small>{{ $p->o_orderNumber }}</small></td>
                    <td data-label="Jenis"><span class="type-chip">{{ $typeLbl[$p->p_splitType] ?? $p->p_splitType }}</span></td>
                    <td data-label="Kaedah">{{ $p->p_paymentMethod === 'qr' ? 'QR' : 'Tunai' }}</td>
                    <td data-label="Jumlah" class="num"><span class="amount">RM{{ number_format($p->p_amountPaid, 2) }}</span></td>
                    <td data-label="Status"><span class="finance-status {{ $p->p_status }}">{{ $statusLbl[$p->p_status] ?? $p->p_status }}</span></td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="finance-empty">
                        <div class="empty-icon">⇄</div>
                        <b>Tiada transaksi</b>
                        Belum ada transaksi untuk paparan ini.
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="finance-pager">{{ $payments->links() }}</div>
</div>
@endsection
