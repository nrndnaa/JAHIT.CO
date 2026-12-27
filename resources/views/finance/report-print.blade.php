<!doctype html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan {{ $month->locale('ms')->translatedFormat('F Y') }}</title>
    <style>
        *{box-sizing:border-box}body{font:13px Arial,sans-serif;color:#202820;margin:28px auto;max-width:1080px;padding:0 24px;background:#fff}.muted{color:#718071}.eyebrow{font-size:10px;letter-spacing:.16em;font-weight:700;color:#55745a;text-transform:uppercase}.top{display:flex;justify-content:space-between;align-items:center;margin-bottom:18px}h1{font-size:27px;margin:5px 0}.button{border:0;background:#26382c;color:#fff;padding:10px 15px;border-radius:8px;cursor:pointer}.stats{display:grid;grid-template-columns:repeat(5,1fr);gap:10px;margin:18px 0}.stat,.panel{border:1px solid #e2e8e0;border-radius:11px;padding:13px;background:#fff}.stat small{display:block;color:#718071;font-size:11px}.stat b{display:block;font-size:19px;margin-top:7px}.charts{display:grid;grid-template-columns:1.4fr 1fr;gap:12px}.panel{margin-bottom:12px}.panel h2{font-size:14px;margin:0 0 12px}.trend{grid-column:1/-1}.trend svg{width:100%;height:190px;display:block}.chart-grid{stroke:#e8ede7;stroke-width:1}.line{fill:none;stroke:#4d8155;stroke-width:3;stroke-linecap:round;stroke-linejoin:round}.area{fill:url(#areaFill)}.point{fill:#fff;stroke:#4d8155;stroke-width:2}.axis{font-size:10px;fill:#718071}.bottom-charts{display:grid;grid-template-columns:1fr 1fr;gap:12px}.donut-layout{display:flex;align-items:center;gap:20px}.donut{width:132px;height:132px;flex:none}.donut circle{fill:none;stroke-width:13;transform:rotate(-90deg);transform-origin:50% 50%}.legend{display:grid;gap:9px;font-size:11px}.legend-row{display:flex;align-items:center;gap:7px}.swatch{width:9px;height:9px;border-radius:50%;display:inline-block}.bar-row{display:grid;grid-template-columns:112px 1fr 24px;gap:9px;align-items:center;margin:11px 0;font-size:11px}.bar{height:9px;background:#edf1eb;border-radius:10px;overflow:hidden}.bar i{display:block;height:100%;background:#719674;border-radius:10px}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:8px;border-bottom:1px solid #e7ebe5}th{background:#f4f7f3;font-size:11px}td:last-child,th:last-child{text-align:right}.empty{font-size:12px;color:#718071;margin:16px 0}.footer{font-size:10px;margin-top:15px}.services{margin-top:0}
        @media(max-width:700px){body{padding:0 12px}.stats{grid-template-columns:repeat(2,1fr)}.charts,.bottom-charts{grid-template-columns:1fr}.trend{grid-column:auto}.top{align-items:flex-start;gap:12px}.bar-row{grid-template-columns:95px 1fr 20px}}
        @media print{body{margin:0;max-width:none;padding:0;color:#182019;-webkit-print-color-adjust:exact;print-color-adjust:exact}.no-print{display:none!important}.stats{grid-template-columns:repeat(5,1fr)}.charts,.bottom-charts{grid-template-columns:1.4fr 1fr}.trend{grid-column:1/-1}.stat,.panel{break-inside:avoid;box-shadow:none}.services{break-before:auto}thead{display:table-header-group}}
    </style>
</head>
<body>
    @php
        $vals = $charts['trendSales'];
        $maxSale = max(1, ...$vals);
        $points = [];
        foreach ($vals as $i => $value) $points[] = [30 + ($i * 940 / max(1, count($vals) - 1)), 145 - (($value / $maxSale) * 112)];
        $linePath = collect($points)->map(fn($p, $i) => ($i ? 'L' : 'M') . ' ' . round($p[0], 1) . ' ' . round($p[1], 1))->implode(' ');
        $areaPath = $linePath . ' L 970 155 L 30 155 Z';
        $colors = ['#4e8256', '#e6aa57', '#d88a86'];
        $payValues = $charts['paymentValues'];
        $payTotal = max(1, array_sum($payValues));
        $circumference = 2 * pi() * 48;
        $offset = 0;
        $maxOrders = max(1, ...$charts['orderValues']);
    @endphp
    <div class="top"><div><div class="eyebrow">Jahit.Co · Laporan tailor</div><h1>Laporan bulanan</h1><div class="muted">{{ $month->locale('ms')->translatedFormat('F Y') }}</div></div><button class="button no-print" onclick="window.print()">Cetak / Simpan PDF</button></div>

    <div class="stats">
        <div class="stat"><small>Jumlah pesanan</small><b>{{ number_format($summary->orders) }}</b></div>
        <div class="stat"><small>Pesanan selesai</small><b>{{ number_format($summary->completed) }}</b></div>
        <div class="stat"><small>Jumlah jualan</small><b>RM{{ number_format($summary->sales, 2) }}</b></div>
        <div class="stat"><small>Bayaran diterima</small><b>RM{{ number_format($summary->received, 2) }}</b></div>
        <div class="stat"><small>Purata pesanan</small><b>RM{{ number_format($summary->average_order, 2) }}</b></div>
    </div>

    <div class="charts">
        <section class="panel trend"><h2>Trend jualan · 12 bulan</h2>
            @if(array_sum($vals) <= 0)<p class="empty">Belum ada jualan dalam tempoh ini.</p>@else
            <svg viewBox="0 0 1000 185" role="img" aria-label="Carta trend jualan bulanan">
                <defs><linearGradient id="areaFill" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#77a77d" stop-opacity=".28"/><stop offset="1" stop-color="#77a77d" stop-opacity="0"/></linearGradient></defs>
                @foreach([35, 75, 115, 155] as $y)<line class="chart-grid" x1="25" y1="{{ $y }}" x2="980" y2="{{ $y }}"/>@endforeach
                <path class="area" d="{{ $areaPath }}"/><path class="line" d="{{ $linePath }}"/>
                @foreach($points as $i => $p)<circle class="point" cx="{{ round($p[0], 1) }}" cy="{{ round($p[1], 1) }}" r="3.5"/><text class="axis" x="{{ round($p[0], 1) }}" y="176" text-anchor="middle">{{ $charts['trendLabels'][$i] }}</text>@endforeach
            </svg>@endif
        </section>

        <div class="bottom-charts">
            <section class="panel"><h2>Status bayaran · bulan dipilih</h2>
                @if(array_sum($payValues) === 0)<p class="empty">Tiada pesanan untuk dipaparkan.</p>@else
                <div class="donut-layout"><svg class="donut" viewBox="0 0 120 120" role="img" aria-label="Carta status bayaran"><circle cx="60" cy="60" r="48" stroke="#edf1eb"/>
                    @foreach($payValues as $i => $value)
                        @if($value > 0)@php $length = $value / $payTotal * $circumference; @endphp<circle cx="60" cy="60" r="48" stroke="{{ $colors[$i] }}" stroke-dasharray="{{ $length }} {{ $circumference - $length }}" stroke-dashoffset="{{ -$offset }}"/>@php $offset += $length; @endphp @endif
                    @endforeach
                    <text x="60" y="57" text-anchor="middle" font-size="19" font-weight="700" fill="#202820">{{ array_sum($payValues) }}</text><text x="60" y="72" text-anchor="middle" font-size="8" fill="#718071">PESANAN</text>
                </svg><div class="legend">@foreach($charts['paymentLabels'] as $i => $label)<div class="legend-row"><i class="swatch" style="background:{{ $colors[$i] }}"></i>{{ $label }} <strong>{{ $payValues[$i] }}</strong></div>@endforeach</div></div>@endif
            </section>
            <section class="panel"><h2>Status pesanan · semasa</h2>
                @if(array_sum($charts['orderValues']) === 0)<p class="empty">Tiada pesanan untuk dipaparkan.</p>@else
                @foreach($charts['orderLabels'] as $i => $label)<div class="bar-row"><span>{{ $label }}</span><div class="bar"><i style="width:{{ round($charts['orderValues'][$i] / $maxOrders * 100) }}%"></i></div><strong>{{ $charts['orderValues'][$i] }}</strong></div>@endforeach @endif
            </section>
        </div>
    </div>

    <section class="panel services"><h2>Prestasi servis · bulan dipilih</h2>
        @if($services->isEmpty())<p class="empty">Tiada pesanan bagi bulan ini.</p>@else
        <table><thead><tr><th>Servis</th><th>Pesanan</th><th>Jualan</th></tr></thead><tbody>@foreach($services as $s)<tr><td>{{ $s->sr_serviceName }}</td><td>{{ $s->orders }}</td><td>RM{{ number_format($s->sales, 2) }}</td></tr>@endforeach</tbody></table>@endif
    </section>
    <p class="muted footer">Dijana pada {{ now()->locale('ms')->translatedFormat('j F Y, g:i A') }}</p>
</body>
</html>
