@extends('layouts.app')
@section('title','Slot tempahan')
@section('heading','Slot tempahan')
@section('content')
<div class="page-wide">

@php
$purposeLbl = ['fabric_measurement' => 'Kain & ukuran', 'pickup' => 'Ambil pesanan'];
$dayNames   = ['Isn', 'Sel', 'Rab', 'Kha', 'Jum', 'Sab', 'Ahd'];
$monthKey   = $month->format('Y-m');

$chipClass = function ($a) {
    if ($a->ap_status === 'attended') return 'chip-ok';
    if ($a->ap_status === 'missed')   return 'chip-miss';
    return $a->ap_purpose === 'pickup' ? 'chip-pickup' : 'chip-fabric';
};
@endphp

<div class="page-head">
    <div>
        <span class="eyebrow">JADUAL</span>
        <h2>Kalendar temujanji</h2>
        <p class="muted">Setiap kali pelanggan memilih slot, temujanji itu ditanda dalam kalendar dengan sendirinya.</p>
    </div>
    <a class="btn btn-outline" href="{{ route('tailor.slots.index', ['bulan' => $monthKey]) }}">Urus slot masa</a>
</div>

{{-- ============ SUMMARY ============ --}}
<div class="stat-grid">
    <div class="stat-card"><span>Bulan ini</span><strong>{{ $stats['month'] }}</strong><small>Temujanji ditempah</small></div>
    <div class="stat-card"><span>Hari ini</span><strong>{{ $stats['today'] }}</strong><small>Pelanggan datang</small></div>
    <div class="stat-card"><span>7 hari akan datang</span><strong>{{ $stats['week'] }}</strong><small>Belum berlaku</small></div>
    <div class="stat-card"><span>Tidak hadir</span><strong>{{ $stats['missed'] }}</strong><small>Bulan ini</small></div>
</div>

{{-- ============ MONTH NAV ============ --}}
<div class="slot-nav">
    <a class="btn btn-outline btn-sm" href="{{ route('tailor.appointments.index', ['bulan' => $prev]) }}" aria-label="Bulan sebelum">‹</a>
    <strong>{{ $month->copy()->locale('ms')->translatedFormat('F Y') }}</strong>
    <a class="btn btn-outline btn-sm" href="{{ route('tailor.appointments.index', ['bulan' => $next]) }}" aria-label="Bulan seterusnya">›</a>
    @if($monthKey !== now()->format('Y-m'))
        <a class="text-link" href="{{ route('tailor.appointments.index') }}">Bulan ini</a>
    @endif
</div>

<div class="cal-layout">

    {{-- ============ CALENDAR ============ --}}
    <div>
        <div class="cal-wrap">
            <div class="cal-head">
                @foreach($dayNames as $n)<span>{{ $n }}</span>@endforeach
            </div>

            <div class="cal-grid">
                @foreach($cells as $c)
                    @if(!$c)
                        <div class="cal-cell is-empty"></div>
                    @else
                        <a class="cal-cell {{ $c['isToday'] ? 'is-today' : '' }} {{ $c['isPast'] ? 'is-past' : '' }} {{ $c['key'] === $selectedKey ? 'is-selected' : '' }} {{ $c['booked']->isNotEmpty() ? 'has-booked' : '' }}"
                           href="{{ route('tailor.appointments.index', ['bulan' => $monthKey, 'tarikh' => $c['key']]) }}"
                           aria-label="{{ $c['date']->format('j') }}: {{ $c['booked']->count() }} temujanji">
                            <span class="cal-top">
                                <span class="cal-num">{{ $c['date']->day }}</span>
                                @if($c['booked']->isNotEmpty())<span class="cal-count">{{ $c['booked']->count() }}</span>@endif
                            </span>

                            <span class="cal-chips">
                                @foreach($c['booked']->take(2) as $a)
                                    <span class="cal-chip {{ $chipClass($a) }}">{{ substr($a->s_startTime, 0, 5) }} {{ explode(' ', $a->u_name)[0] }}</span>
                                @endforeach
                                @if($c['booked']->count() > 2)<span class="cal-more">+{{ $c['booked']->count() - 2 }} lagi</span>@endif
                            </span>

                            @if($c['free'] > 0)<span class="cal-free">{{ $c['free'] }} kosong</span>@endif
                        </a>
                    @endif
                @endforeach
            </div>
        </div>

        <div class="cal-legend">
            <span><i class="lg lg-fabric"></i> Kain &amp; ukuran</span>
            <span><i class="lg lg-pickup"></i> Ambil pesanan</span>
            <span><i class="lg lg-ok"></i> Hadir</span>
            <span><i class="lg lg-miss"></i> Tidak hadir</span>
            <span><i class="lg lg-free"></i> Slot kosong</span>
        </div>
    </div>

    {{-- ============ SELECTED DAY ============ --}}
    <aside class="agenda-card">
        <span class="eyebrow">{{ $selected->copy()->locale('ms')->translatedFormat('l') }}</span>
        <h3>{{ $selected->copy()->locale('ms')->translatedFormat('j F Y') }}</h3>

        @if($agenda->isEmpty())
            <div class="all-clear muted-clear">
                Tiada slot pada tarikh ini.
                <div style="margin-top:8px"><a class="text-link" href="{{ route('tailor.slots.index', ['bulan' => $monthKey]) }}">Tambah slot masa →</a></div>
            </div>
        @else
            <div class="agenda-list">
                @foreach($agenda as $s)
                    @php
                    $time   = \Illuminate\Support\Carbon::parse($s->s_startTime)->format('g:i A').' – '.\Illuminate\Support\Carbon::parse($s->s_endTime)->format('g:i A');
                    $isDay  = $selectedKey <= $today;   // can be marked on/after the visit day
                    @endphp

                    @if($s->appointment_id)
                        <div class="agenda-item {{ $chipClass($s) }}-edge">
                            <div class="agenda-row">
                                <b class="agenda-time">{{ $time }}</b>
                                @if($s->ap_status === 'attended')<span class="status status-completed">Hadir</span>
                                @elseif($s->ap_status === 'missed')<span class="status status-cancelled">Tidak hadir</span>
                                @else<span class="status status-pending">Ditempah</span>@endif
                            </div>

                            <strong>{{ $s->u_name }}</strong>
                            <small class="muted">{{ $purposeLbl[$s->ap_purpose] ?? $s->ap_purpose }} · {{ $s->o_orderNumber }}</small>

                            <div class="agenda-actions">
                                @if($s->ap_status === 'booked')
                                    @if($isDay)
                                        <form method="POST" action="{{ route('tailor.appointments.mark', $s->appointment_id) }}">@csrf
                                            <input type="hidden" name="status" value="attended">
                                            <button class="btn btn-dark btn-sm">✓ Hadir</button>
                                        </form>
                                        <form method="POST" action="{{ route('tailor.appointments.mark', $s->appointment_id) }}">@csrf
                                            <input type="hidden" name="status" value="missed">
                                            <button class="btn btn-outline btn-sm">Tidak hadir</button>
                                        </form>
                                    @endif
                                @else
                                    <form method="POST" action="{{ route('tailor.appointments.mark', $s->appointment_id) }}">@csrf
                                        <input type="hidden" name="status" value="booked">
                                        <button class="btn btn-outline btn-sm">Batal tanda</button>
                                    </form>
                                @endif

                                <a class="btn btn-msg btn-sm" href="{{ route('bookings.messages', $s->booking_id) }}">Mesej</a>
                                <a class="text-link" href="{{ route('tailor.bookings.show', $s->booking_id) }}">Butiran →</a>
                            </div>
                        </div>
                    @else
                        <div class="agenda-item is-free">
                            <div class="agenda-row">
                                <b class="agenda-time">{{ $time }}</b>
                                <span class="muted">Kosong</span>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        @endif
    </aside>

</div>
</div>
@endsection
