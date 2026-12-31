<section class="report-card analytics-section">
    <div class="report-card-head"><div><span class="eyebrow">ANALITIK PERNIAGAAN</span><h3>Trend pesanan &amp; hasil</h3><p class="muted">12 bulan berakhir pada bulan dipilih. Hasil ialah bayaran disahkan, tidak termasuk kos pos.</p></div></div>
    <div class="finance-table-wrap"><table class="finance-table">
        <thead><tr><th>Bulan</th><th class="num">Pesanan baharu</th><th class="num">Hasil diterima</th><th>Trend hasil</th></tr></thead>
        <tbody>
        @php $maxRevenue = max(1, max(array_column($analytics['months'], 'revenue'))); @endphp
        @foreach($analytics['months'] as $item)
            <tr><td data-label="Bulan">{{ $item['label'] }}</td><td data-label="Pesanan baharu" class="num">{{ $item['orders'] }}</td><td data-label="Hasil diterima" class="num">RM{{ number_format($item['revenue'], 2) }}</td>
            <td data-label="Trend hasil"><span class="share-track"><i style="width:{{ min(100, $item['revenue'] / $maxRevenue * 100) }}%"></i></span></td></tr>
        @endforeach
        </tbody>
    </table></div>
</section>
<div class="modern-chart-grid analytics-section">
    <section class="modern-chart-card">
        <h3>Waktu tempahan paling sibuk</h3>
        <p class="modern-chart-subtitle">Berdasarkan waktu pelanggan menghantar permintaan pada bulan dipilih.</p>
        @if($analytics['peakDay']['total'] > 0)
            <p><b>{{ $analytics['peakDay']['label'] }}</b> · {{ $analytics['peakDay']['total'] }} tempahan<br>
            <b>{{ $analytics['peakHour']['label'] }}</b> · {{ $analytics['peakHour']['total'] }} tempahan pada jam tersebut</p>
        @else
            <p class="muted">Tiada tempahan pada bulan ini.</p>
        @endif
        <details><summary>Lihat pecahan hari dan jam</summary>
            <div class="analytics-breakdown">
                <div><h4>Mengikut hari</h4><dl>
                @foreach($analytics['bookingDays'] as $item)<div><dt>{{ $item['label'] }}</dt><dd>{{ $item['total'] }}</dd></div>@endforeach
                </dl></div>
                <div><h4>Mengikut jam</h4><dl>
                @foreach($analytics['bookingHours'] as $item)<div><dt>{{ $item['label'] }}</dt><dd>{{ $item['total'] }}</dd></div>@endforeach
                </dl></div>
            </div>
        </details>
    </section>
    <section class="modern-chart-card">
        <h3>Beban kerja tukang jahit</h3>
        <p class="modern-chart-subtitle">Keadaan semasa untuk semua bulan.</p>
        <div class="workload-stats">
            <div><small>Pesanan aktif</small><b>{{ $analytics['active']->active }}</b></div>
            <div><small>Dalam jahitan</small><b>{{ $analytics['active']->sewing }}</b></div>
            <div><small>Lewat</small><b>{{ $analytics['active']->overdue }}</b></div>
            <div><small>Siap dalam 7 hari</small><b>{{ $analytics['active']->due_soon }}</b></div>
        </div>
        <h4>Jahitan mengikut servis</h4>
        @forelse($analytics['workload'] as $item)
            <div class="workload-row"><span>{{ $item->service }}</span><b>{{ $item->pieces }} helai · {{ $item->orders }} pesanan</b></div>
        @empty
            <p class="muted">Tiada pesanan sedang dijahit.</p>
        @endforelse
    </section>
</div>
<style>
.analytics-section { margin:14px 0; }
.analytics-breakdown { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
.analytics-breakdown dl { max-height:260px; overflow:auto; }
.analytics-breakdown dl > div, .workload-row { display:flex; justify-content:space-between; gap:10px; border-bottom:1px solid var(--line); padding:6px 0; font-size:13px; }
.analytics-breakdown dd { margin:0; font-weight:600; }
.analytics-section summary { cursor:pointer; color:var(--ink); font-weight:600; }
.workload-stats { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; margin:14px 0; }
.workload-stats > div { padding:12px; border:1px solid var(--line); border-radius:10px; }
.workload-stats small,.workload-stats b { display:block; }
.workload-stats b { font-size:22px; }
</style>
