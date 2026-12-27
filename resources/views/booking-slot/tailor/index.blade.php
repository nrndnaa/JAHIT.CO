@extends('layouts.app')
@section('title','Slot masa')
@section('heading','Slot masa')
@section('content')
<div class="page-medium">

@php
$purposeLbl = ['fabric_measurement' => 'Kain & ukuran', 'pickup' => 'Ambil pesanan'];
$dayNames   = [1 => 'Isn', 2 => 'Sel', 3 => 'Rab', 4 => 'Kha', 5 => 'Jum', 6 => 'Sab', 7 => 'Ahd'];
$today      = now()->toDateString();
@endphp

<div class="page-head">
    <div>
        <span class="eyebrow">JADUAL</span>
        <h2>Slot masa kedai</h2>
        <p class="muted">Pelanggan memilih slot kosong untuk menghantar kain, menghantar sampel pakaian, atau diukur di kedai.</p>
    </div>
</div>

{{-- ============ ADD ============ --}}
<details class="panel add-service" id="slot-form" {{ $errors->any() || session('error') || $stats['total'] === 0 ? 'open' : '' }}>
    <summary class="btn btn-dark">＋ Tambah slot</summary>

    <form method="POST" action="{{ route('tailor.slots.store') }}" novalidate>
        @csrf
        @if($errors->any())
            <div class="alert error" role="alert">
                <strong>Slot belum dijana.</strong>
                <ul>
                    @foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach
                </ul>
            </div>
        @endif
        @if(session('error'))<div class="alert error" role="alert">{{ session('error') }}</div>@endif

        <div class="form-row">
            <label>Tarikh mula
                <input type="date" name="date_from" min="{{ $today }}" value="{{ old('date_from') }}" required>
                @error('date_from')<span class="field-error">{{ $message }}</span>@enderror
            </label>
            <label>Tarikh akhir (pilihan)
                <input type="date" name="date_to" min="{{ $today }}" value="{{ old('date_to') }}">
                <span class="hint">Kosongkan untuk satu hari sahaja. Julat tarikh menjana slot setiap hari.</span>
                @error('date_to')<span class="field-error">{{ $message }}</span>@enderror
            </label>
        </div>

        <div class="form-row">
            <label>Masa mula
                <input type="time" name="start_time" value="{{ old('start_time', '10:00') }}" required>
                @error('start_time')<span class="field-error">{{ $message }}</span>@enderror
            </label>
            <label>Masa tamat
                <input type="time" name="end_time" value="{{ old('end_time', '17:00') }}" required>
                @error('end_time')<span class="field-error">{{ $message }}</span>@enderror
            </label>
        </div>

        <label>Tempoh setiap slot
            <select name="slot_minutes" required>
                @foreach([15 => '15 minit', 30 => '30 minit', 45 => '45 minit', 60 => '1 jam', 90 => '1 jam 30 minit', 120 => '2 jam'] as $m => $label)
                    <option value="{{ $m }}" @selected((int) old('slot_minutes', 30) === $m)>{{ $label }}</option>
                @endforeach
            </select>
            <span class="hint">Slot dijana berturut-turut dari masa mula hingga masa tamat.</span>
            @error('slot_minutes')<span class="field-error">{{ $message }}</span>@enderror
        </label>

        <button class="btn btn-dark">Jana slot</button>
    </form>
</details>

{{-- ============ MONTH NAV ============ --}}
<div id="slot-results">
    @if(session('success'))<p class="hint" role="status">{{ session('success') }}</p>@endif
</div>
<div class="slot-nav">
    <a class="btn btn-outline btn-sm" href="{{ route('tailor.slots.index', ['bulan' => $prev]) }}">‹</a>
    <strong>{{ $month->copy()->locale('ms')->translatedFormat('F Y') }}</strong>
    <a class="btn btn-outline btn-sm" href="{{ route('tailor.slots.index', ['bulan' => $next]) }}">›</a>
    @if($month->format('Y-m') !== now()->format('Y-m'))
        <a class="text-link" href="{{ route('tailor.slots.index') }}">Bulan ini</a>
    @endif
</div>

<div class="stat-grid">
    <div class="stat-card"><span>Jumlah slot</span><strong>{{ $stats['total'] }}</strong><small>Bulan ini</small></div>
    <div class="stat-card"><span>Kosong</span><strong>{{ $stats['available'] }}</strong><small>Boleh dipilih pelanggan</small></div>
    <div class="stat-card"><span>Ditempah</span><strong>{{ $stats['booked'] }}</strong><small>Sudah dipilih</small></div>
</div>

{{-- ============ DAYS ============ --}}
@if($days->isEmpty())
    <div class="empty-state">
        <span>◔</span>
        <h3>Tiada slot bulan ini</h3>
        <p>Tambah slot supaya pelanggan boleh menghantar kain atau diukur.</p>
    </div>
@else
    @foreach($days as $date => $slots)
        @php
        $d       = \Illuminate\Support\Carbon::parse($date);
        $isPast  = $date < $today;
        $freeCnt = $slots->where('s_isBooked', 0)->count();
        @endphp

        <div class="slot-day {{ $isPast ? 'is-past' : '' }}">
            <div class="slot-day-head">
                <div>
                    <strong>{{ $d->copy()->locale('ms')->translatedFormat('l, j F Y') }}</strong>
                    <small class="muted">{{ $freeCnt }} kosong · {{ $slots->count() - $freeCnt }} ditempah</small>
                </div>
                @if(!$isPast && $freeCnt > 0)
                    <form method="POST" action="{{ route('tailor.slots.destroyDay', $date) }}" data-confirm="Padam semua slot kosong pada {{ $d->format('j/n/Y') }}?">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-danger-text">Padam slot kosong</button>
                    </form>
                @endif
            </div>

            <div class="slot-grid">
                @foreach($slots as $s)
                    @php
                    $time = \Illuminate\Support\Carbon::parse($s->s_startTime)->format('g:i A')
                          . ' – ' . \Illuminate\Support\Carbon::parse($s->s_endTime)->format('g:i A');
                    @endphp

                    @if($s->s_isBooked)
                        <a class="slot-chip slot-booked" href="{{ $s->booking_id ? route('tailor.bookings.show', $s->booking_id) : '#' }}">
                            <b>{{ $time }}</b>
                            <small>{{ $s->u_name ?? 'Ditempah' }}@if($s->ap_purpose) · {{ $purposeLbl[$s->ap_purpose] ?? $s->ap_purpose }}@endif</small>
                        </a>
                    @else
                        <div class="slot-chip slot-free">
                            <b>{{ $time }}</b>
                            @unless($isPast)
                                <form method="POST" action="{{ route('tailor.slots.destroy', $s->slot_id) }}" data-confirm="Padam slot masa ini?">
                                    @csrf @method('DELETE')
                                    <button class="chip-x" title="Padam slot" aria-label="Padam slot">×</button>
                                </form>
                            @endunless
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    @endforeach
@endif

</div>
@endsection
