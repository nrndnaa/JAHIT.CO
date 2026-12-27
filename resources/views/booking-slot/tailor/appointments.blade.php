@extends('layouts.app')
@section('title', 'Slot tempahan')
@section('heading', 'Slot tempahan')
@section('content')
<div class="page-medium appointment-page">
    <section class="board-hero appointment-hero">
        <div>
            <span class="eyebrow">KALENDAR ATELIER</span>
            <h2>Tempahan mengikut tarikh</h2>
            <p class="muted">Semak masa pelanggan datang untuk menghantar kain, ukuran atau mengambil pesanan.</p>
        </div>
        <div class="board-count"><b>{{ $appointmentCount }}</b><small>tempahan bulan ini</small></div>
    </section>

    <section class="calendar-subscribe detail-card">
        <div>
            <span class="eyebrow">KALENDAR TELEFON</span>
            <h3>Segerakkan tempahan ke kalendar anda</h3>
            <p class="muted">Langgan pautan ini sekali di Apple Calendar atau Google Calendar. Tempahan akan diselaraskan apabila aplikasi kalendar menyemak kemas kini.</p>
        </div>
        <div class="calendar-feed-row">
            <input id="calendar-feed-url" type="url" readonly value="{{ $feedUrl }}" aria-label="Pautan langganan kalendar">
            <button class="btn btn-dark" type="button" data-copy-calendar>Salin pautan</button>
            <a class="btn btn-outline" href="{{ $feedUrl }}" target="_blank" rel="noopener">Buka kalendar</a>
        </div>
        <p class="calendar-help"><b>iPhone:</b> Settings → Calendar → Accounts → Add Account → Other → Add Subscribed Calendar, kemudian tampal pautan.<br><b>Google Calendar:</b> buka Calendar di web → Other calendars → From URL, kemudian tampal pautan. Pastikan laman JahitCo boleh dicapai dari internet untuk sync telefon. Pautan ini memberi akses baca kepada jadual pelanggan; simpan secara peribadi.</p>
        <span class="calendar-copy-status" role="status" aria-live="polite"></span>
    </section>

    <div class="calendar-toolbar">
        <a class="btn btn-outline btn-sm" href="{{ route('tailor.appointments.index', ['bulan' => $prev]) }}" aria-label="Bulan sebelumnya">‹</a>
        <h2>{{ $month->copy()->locale('ms')->translatedFormat('F Y') }}</h2>
        <a class="btn btn-outline btn-sm" href="{{ route('tailor.appointments.index', ['bulan' => $next]) }}" aria-label="Bulan seterusnya">›</a>
        @if($month->format('Y-m') !== now()->format('Y-m'))
            <a class="text-link" href="{{ route('tailor.appointments.index') }}">Bulan ini</a>
        @endif
    </div>

    @if($appointmentCount === 0)
        <div class="empty-state calendar-empty">
            <span>▦</span>
            <h3>Belum ada slot ditempah</h3>
            <p>Tempahan pelanggan yang menggunakan slot masa akan muncul di kalendar ini.</p>
            <a class="btn btn-dark" href="{{ route('tailor.slots.index') }}">Urus slot masa</a>
        </div>
    @endif

    <div class="appointment-calendar" role="grid" aria-label="Kalendar tempahan {{ $month->locale('ms')->translatedFormat('F Y') }}">
        @foreach(['Isn', 'Sel', 'Rab', 'Kha', 'Jum', 'Sab', 'Ahd'] as $weekday)
            <div class="calendar-weekday" role="columnheader">{{ $weekday }}</div>
        @endforeach
        @foreach($calendarDays as $day)
            <section class="calendar-day {{ $day['inMonth'] ? '' : 'outside-month' }} {{ $day['date']->isToday() ? 'is-today' : '' }} {{ $day['appointments']->isNotEmpty() ? 'has-appointments' : '' }}" role="gridcell">
                <div class="calendar-day-number"><span>{{ $day['date']->day }}</span>@if($day['date']->isToday())<small>Hari ini</small>@endif</div>
                @foreach($day['appointments'] as $appointment)
                    @php
                        $purpose = $appointment->ap_purpose === 'pickup' ? 'Ambil pesanan' : 'Kain & ukuran';
                        $time = \Illuminate\Support\Carbon::parse($appointment->s_startTime)->format('g:i A');
                    @endphp
                    <a class="calendar-event" href="{{ route('tailor.bookings.show', $appointment->booking_id) }}" title="{{ $appointment->u_name }} · {{ $purpose }} · {{ $appointment->o_orderNumber }}">
                        <b>{{ $time }} · {{ $appointment->u_name }}</b>
                        <small>{{ $purpose }} · {{ $appointment->o_orderNumber }}</small>
                    </a>
                @endforeach
            </section>
        @endforeach
    </div>

    <div class="calendar-legend"><span><i></i> Slot ditempah</span><a href="{{ route('tailor.slots.index', ['bulan' => $month->format('Y-m')]) }}">Lihat semua slot masa →</a></div>
</div>
<style>
    .appointment-hero { margin-bottom:18px; }
    .calendar-subscribe { max-width:none; padding:20px 22px; margin-bottom:20px; }
    .calendar-subscribe h3 { margin:3px 0 4px; font-family:var(--font-display); }
    .calendar-subscribe p { margin:0; }
    .calendar-feed-row { display:flex; gap:9px; margin:14px 0 10px; }
    .calendar-feed-row input { flex:1; min-width:0; padding:10px 12px; border:1px solid var(--line); border-radius:10px; background:var(--bg); font:13px var(--font-body); }
    .calendar-help { font-size:12px; line-height:1.7; }
    .calendar-copy-status { display:block; min-height:1em; color:var(--accent); font-size:12px; }
    .calendar-toolbar { display:flex; align-items:center; justify-content:center; gap:12px; margin:20px 0 14px; }
    .calendar-toolbar h2 { min-width:190px; margin:0; text-align:center; text-transform:capitalize; font-size:23px; }
    .calendar-toolbar .text-link { margin-left:8px; }
    .appointment-calendar { display:grid; grid-template-columns:repeat(7,minmax(0,1fr)); gap:1px; overflow:hidden; border:1px solid var(--line); border-radius:16px; background:var(--line); }
    .calendar-weekday { padding:10px 8px; background:var(--paper); color:var(--muted); text-align:center; font-size:11px; font-weight:700; letter-spacing:.08em; text-transform:uppercase; }
    .calendar-day { min-height:126px; padding:8px; background:var(--paper); }
    .calendar-day.outside-month { background:color-mix(in srgb,var(--paper) 65%,var(--bg)); }
    .calendar-day.outside-month .calendar-day-number { color:#a5aaa6; }
    .calendar-day.is-today { box-shadow:inset 0 0 0 2px var(--accent); }
    .calendar-day-number { display:flex; justify-content:space-between; align-items:center; margin-bottom:7px; font-size:13px; font-weight:700; }
    .calendar-day-number small { color:var(--accent); font-size:10px; }
    .calendar-event { display:block; margin:4px 0; padding:6px 7px; overflow:hidden; border-left:3px solid var(--accent); border-radius:6px; background:var(--accent-soft); color:var(--ink); line-height:1.3; }
    .calendar-event b,.calendar-event small { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .calendar-event b { font-size:11px; }
    .calendar-event small { margin-top:2px; color:var(--muted); font-size:10px; }
    .calendar-legend { display:flex; justify-content:space-between; align-items:center; gap:12px; margin-top:12px; color:var(--muted); font-size:12px; }
    .calendar-legend span { display:flex; align-items:center; gap:7px; }
    .calendar-legend i { width:10px; height:10px; border-radius:3px; background:var(--accent-soft); border-left:3px solid var(--accent); }
    .calendar-empty { margin:16px 0; }
    @media(max-width:760px) {
        .calendar-feed-row { flex-wrap:wrap; }
        .calendar-feed-row input { flex:1 1 100%; }
        .appointment-calendar { grid-template-columns:1fr; gap:0; border:0; border-radius:0; background:transparent; overflow:visible; }
        .calendar-weekday { display:none; }
        .calendar-day { display:none; min-height:0; margin-bottom:8px; padding:12px; border:1px solid var(--line); border-radius:12px; }
        .calendar-day.has-appointments { display:block; }
        .calendar-day.outside-month { display:none; }
        .calendar-event { padding:8px 10px; }
        .calendar-event b,.calendar-event small { white-space:normal; }
        .calendar-toolbar h2 { min-width:145px; font-size:20px; }
    }
    @media(max-width:430px) { .calendar-legend { align-items:flex-start; flex-direction:column; } }
</style>
<script>
    document.querySelector('[data-copy-calendar]')?.addEventListener('click', async (event) => {
        const input = document.getElementById('calendar-feed-url');
        const status = document.querySelector('.calendar-copy-status');
        try {
            await navigator.clipboard.writeText(input.value);
            status.textContent = 'Pautan kalendar disalin.';
        } catch (_) {
            input.select();
            document.execCommand('copy');
            status.textContent = 'Pautan kalendar disalin.';
        }
    });
</script>
@endsection
