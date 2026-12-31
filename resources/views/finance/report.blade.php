@extends('layouts.app')
@section('title','Laporan')
@section('heading','Laporan')
@section('content')

<style>
.finance-stats strong, .report-card .amount { font-family: var(--font-display); letter-spacing: -.01em; }
.report-stats { grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 10px; margin-bottom: 12px; }
.report-stats article { padding: 12px 14px; }
.report-stats strong { font-size: 21px; }
.report-stats span { display: none; }
.report-card { padding: 18px 20px; margin-bottom: 14px; }
.report-card-head { margin-bottom: 13px; }
.report-card-head .muted { font-size: 12px; }
.modern-chart-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; }
.modern-chart-card { min-width:0; padding:18px 20px; border:1px solid #e7e9e4; border-radius:16px; background:linear-gradient(180deg,#fff 0%,#fcfdfb 100%); box-shadow:0 10px 28px -24px rgba(28,47,36,.35); }
.modern-chart-card h3 { margin:0 0 3px; font-size:16px; }
.modern-chart-subtitle { margin:0; color:#87918a; font-size:12px; }
.modern-chart-head { display:flex; justify-content:space-between; align-items:flex-start; gap:10px; margin-bottom:16px; }
.chart-period-tag { display:inline-flex; align-items:center; white-space:nowrap; padding:6px 9px; border-radius:999px; background:#f0f5ef; color:#52745f; font-size:11px; font-weight:700; }
.chart-canvas-wrap { position:relative; height:280px; }
.chart-canvas-wrap canvas { width:100%!important; height:100%!important; }
.monthly-trend-card { margin-bottom:14px; }
.monthly-trend-card .chart-canvas-wrap { height:300px; }
.payment-chart-body { display:grid; grid-template-columns:minmax(150px,.95fr) minmax(120px,1fr); align-items:center; gap:12px; }
.payment-donut-wrap { position:relative; height:220px; }
.payment-donut-wrap canvas { width:100%!important; height:100%!important; }
.donut-center-total { position:absolute; inset:0; display:flex; flex-direction:column; align-items:center; justify-content:center; pointer-events:none; color:#24352a; font:600 27px var(--font-display); }
.donut-center-total small { margin-top:2px; color:#87918a; font:500 11px var(--font-body); }
.payment-legend { display:grid; gap:13px; margin:0; padding:0; list-style:none; }
.payment-legend li { display:grid; grid-template-columns:10px 1fr auto; align-items:center; gap:8px; color:#68746d; font-size:12px; }
.payment-legend i { width:9px; height:9px; border-radius:50%; }
.payment-legend b { color:#25332a; font-size:13px; }
.chart-empty { display:grid; place-items:center; height:100%; padding:15px; color:#87918a; text-align:center; font-size:13px; }
.service-report-card { margin-top:14px; }
@media (max-width: 900px) { .report-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 760px) { .modern-chart-grid { grid-template-columns:1fr; } .chart-canvas-wrap { height:250px; } .monthly-trend-card .chart-canvas-wrap { height:260px; } }
@media (max-width: 700px) { .report-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 440px) { .payment-chart-body { grid-template-columns:1fr; } .payment-donut-wrap { height:210px; } .payment-legend { grid-template-columns:1fr 1fr; } .report-stats article { padding:11px; } .report-stats strong { font-size:18px; } }
</style>

<div class="finance-wrap">

    <div class="finance-intro">
        <div>
            <span class="eyebrow">KEWANGAN ATELIER</span>
            <h2>Laporan bulanan</h2>
            <p class="muted">Ringkasan jualan, bayaran dan servis bagi bulan dipilih.</p>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
            <a class="btn btn-outline" href="{{ route('tailor.reports.print', ['bulan' => $month->format('Y-m')]) }}" target="_blank">Cetak / PDF</a>
            <a class="btn btn-outline" href="{{ route('tailor.reports.xlsx', ['bulan' => $month->format('Y-m')]) }}">Muat turun Excel</a>
            <a class="btn btn-dark" href="{{ route('tailor.payments.index') }}">Sejarah transaksi <span>→</span></a>
        </div>
    </div>

    {{-- month switcher --}}
    <form method="GET" action="{{ route('tailor.reports.index') }}" class="month-nav">
        @if($canPrev)
            <a class="month-btn" href="{{ route('tailor.reports.index', ['bulan' => $prev]) }}" aria-label="Bulan sebelum">‹</a>
        @else
            <span class="month-btn is-disabled">‹</span>
        @endif

        <label class="month-current">
            <strong>{{ $month->copy()->locale('ms')->translatedFormat('F Y') }}</strong>
            <input type="month" name="bulan" value="{{ $month->format('Y-m') }}" max="{{ now()->format('Y-m') }}" onchange="this.form.submit()">
        </label>

        @if($canNext)
            <a class="month-btn" href="{{ route('tailor.reports.index', ['bulan' => $next]) }}" aria-label="Bulan seterusnya">›</a>
        @else
            <span class="month-btn is-disabled">›</span>
        @endif
    </form>

    {{-- KPI --}}
    <div class="finance-stats report-stats">
        <article><small>Jumlah pesanan</small><strong>{{ $summary->orders }}</strong><span>tidak termasuk dibatalkan</span></article>
        <article class="stat-good"><small>Pesanan selesai</small><strong>{{ $summary->completed }}</strong><span>telah diterima pelanggan</span></article>
        <article><small>Jumlah jualan</small><strong>RM{{ number_format($summary->sales, 2) }}</strong><span>nilai pesanan</span></article>
        <article class="stat-good"><small>Bayaran diterima</small><strong>RM{{ number_format($summary->received, 2) }}</strong><span>telah dibayar</span></article>
        <article><small>Purata nilai pesanan</small><strong>RM{{ number_format($summary->average_order, 2) }}</strong><span>purata setiap pesanan bulan ini</span></article>
    </div>

    <section class="modern-chart-card monthly-trend-card">
        <div class="modern-chart-head">
            <div><h3>Trend jualan bulanan</h3><p class="modern-chart-subtitle">Jumlah nilai pesanan setiap bulan untuk 12 bulan berakhir pada {{ $month->locale('ms')->translatedFormat('F Y') }}.</p></div>
            <span class="chart-period-tag">12 bulan</span>
        </div>
        <div class="chart-canvas-wrap"><canvas id="monthlySalesChart" role="img" aria-label="Carta garis trend jualan bulanan 12 bulan"></canvas></div>
    </section>

    <div class="modern-chart-grid">
        <section class="modern-chart-card">
            <div class="modern-chart-head"><div><h3>Status pembayaran</h3><p class="modern-chart-subtitle">Taburan pesanan dalam bulan dipilih.</p></div><span class="chart-period-tag">{{ $month->format('M Y') }}</span></div>
            @php $paymentTotal = array_sum($paymentChart['values']); @endphp
            <div class="payment-chart-body">
                <div class="payment-donut-wrap">
                    <canvas id="paymentStatusChart" role="img" aria-label="Carta donat taburan status pembayaran"></canvas>
                    <span class="donut-center-total" id="paymentDonutCenter">{{ $paymentTotal }}<small>pesanan</small></span>
                </div>
                <ul class="payment-legend">
                    @foreach($paymentChart['labels'] as $i => $label)
                        <li><i style="background:{{ ['#5c8b68','#d6a35d','#d97a6c'][$i] }}"></i><span>{{ $label }}</span><b>{{ $paymentChart['values'][$i] }}</b></li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section class="modern-chart-card">
            <div class="modern-chart-head"><div><h3>Status pesanan</h3><p class="modern-chart-subtitle">Beban pesanan semasa, semua bulan.</p></div><span class="chart-period-tag">Semua pesanan</span></div>
            <div class="chart-canvas-wrap"><canvas id="orderStatusChart" role="img" aria-label="Carta bar mendatar jumlah pesanan mengikut status"></canvas></div>
        </section>
    </div>

    @include('finance.analytics')
    {{-- services --}}
    <section class="report-card service-report-card">
        <div class="report-card-head">
            <div>
                <h3>Jualan mengikut servis</h3>
                <p class="muted">Disusun mengikut bilangan pesanan; nilai jualan berdasarkan harga pesanan.</p>
            </div>
        </div>

        @if($services->isEmpty())
            <p class="muted">Tiada pesanan bulan ini.</p>
        @else
            <div class="finance-table-wrap">
                <table class="finance-table">
                    <thead>
                        <tr><th>Servis</th><th class="num">Pesanan</th><th class="num">Jualan</th><th>Bahagian</th></tr>
                    </thead>
                    <tbody>
                    @foreach($services as $s)
                        @php $share = $salesSum > 0 ? round(($s->sales / $salesSum) * 100) : 0; @endphp
                        <tr>
                            <td data-label="Servis"><span class="cell-main">{{ $s->sr_serviceName }}</span></td>
                            <td data-label="Pesanan" class="num">{{ $s->orders }}</td>
                            <td data-label="Jualan" class="num"><b>RM{{ number_format($s->sales, 2) }}</b></td>
                            <td data-label="Bahagian" class="share-cell">
                                <span class="share-track"><i style="width: {{ $share }}%"></i></span>
                                <small>{{ $share }}%</small>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td data-label="Jumlah"><b>Jumlah</b></td>
                            <td data-label="Pesanan" class="num"><b>{{ $services->sum('orders') }}</b></td>
                            <td data-label="Jualan" class="num"><b>RM{{ number_format($salesSum, 2) }}</b></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </section>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.6.2/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (!window.Chart) return;

    const money = new Intl.NumberFormat('ms-MY', { maximumFractionDigits: 0 });
    const monthlyCanvas = document.getElementById('monthlySalesChart');
    if (monthlyCanvas) {
        const ctx = monthlyCanvas.getContext('2d');
        const fill = ctx.createLinearGradient(0, 0, 0, 300);
        fill.addColorStop(0, 'rgba(83, 126, 91, .24)');
        fill.addColorStop(1, 'rgba(83, 126, 91, 0)');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: @json($trendLabels),
                datasets: [{
                    label: 'Jualan',
                    data: @json($trendSales),
                    borderColor: '#527a5b',
                    backgroundColor: fill,
                    fill: true,
                    tension: .38,
                    borderWidth: 3,
                    pointRadius: 3,
                    pointHoverRadius: 6,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: '#527a5b',
                    pointBorderWidth: 2,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { intersect: false, mode: 'index' },
                plugins: {
                    legend: { display: false },
                    tooltip: { displayColors: false, callbacks: { label: item => ' RM' + money.format(item.parsed.y) } }
                },
                scales: {
                    x: { grid: { display: false }, border: { display: false }, ticks: { color: '#87918a', maxRotation: 0, autoSkip: false } },
                    y: { beginAtZero: true, border: { display: false, dash: [4, 4] }, grid: { color: 'rgba(48,70,54,.07)' }, ticks: { color: '#87918a', maxTicksLimit: 5, callback: value => 'RM' + money.format(value) } }
                }
            }
        });
    }

    const paymentCanvas = document.getElementById('paymentStatusChart');
    if (paymentCanvas) {
        new Chart(paymentCanvas, {
            type: 'doughnut',
            data: {
                labels: @json($paymentChart['labels']),
                datasets: [{ data: @json($paymentChart['values']), backgroundColor: ['#5c8b68','#d6a35d','#d97a6c'], borderWidth: 0, hoverOffset: 7, spacing: 3 }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '76%',
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: item => ' ' + item.label + ': ' + item.raw + ' pesanan' } }
                }
            }
        });
    }

    const statusCanvas = document.getElementById('orderStatusChart');
    if (statusCanvas) {
        new Chart(statusCanvas, {
            type: 'bar',
            data: {
                labels: @json($orderChart['labels']),
                datasets: [{
                    label: 'Pesanan',
                    data: @json($orderChart['values']),
                    backgroundColor: ['#91aa91','#78977d','#5f8469','#456e54','#c99d5c','#314f3c'],
                    borderRadius: 7,
                    borderSkipped: false,
                    barThickness: 17,
                    maxBarThickness: 20,
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { displayColors: false, callbacks: { label: item => ' ' + item.parsed.x + ' pesanan' } }
                },
                scales: {
                    x: { beginAtZero: true, border: { display: false }, grid: { color: 'rgba(48,70,54,.07)' }, ticks: { color: '#87918a', precision: 0, stepSize: 1 } },
                    y: { border: { display: false }, grid: { display: false }, ticks: { color: '#66736a', font: { size: 11 } } }
                }
            }
        });
    }
});
</script>
@endsection
