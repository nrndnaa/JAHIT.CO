@extends('layouts.app')
@section('title','Ukuran pelanggan')
@section('heading','Ukuran')
@section('content')
<div class="page-narrow">
<style>
    .measurement-summary { padding:clamp(20px,4vw,32px); }
    .measurement-summary h2 { margin:5px 0 18px; padding-bottom:16px; border-bottom:1px solid var(--line); }
    .measurement-summary dl { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:0 24px; margin:0 0 14px; border-top:1px solid var(--line); }
    .measurement-summary dl > div { display:flex; justify-content:space-between; align-items:baseline; gap:12px; padding:14px 0; border:0; border-bottom:1px solid var(--line); border-radius:0; min-width:0; }
    .measurement-summary dt { color:var(--muted); font-size:14px; letter-spacing:normal; }
    .measurement-summary dd { margin:0; font-weight:600; text-align:right; overflow-wrap:anywhere; }
    .measurement-summary .btn { margin-top:12px; }
    @media(max-width:640px) { .measurement-summary dl { grid-template-columns:1fr; } }
    .measurement-context { padding: 24px; }
    .measurement-context h3 { margin: 4px 0 18px; font-size: 18px; }
    .measurement-context dl { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px 24px; margin: 0; }
    .measurement-context dl > div { padding: 0; border: 0; min-width: 0; }
    .measurement-context dt { color: var(--muted); font-size: 12px; font-weight: 600; letter-spacing: .04em; margin-bottom: 5px; }
    .measurement-context dd { margin: 0; color: var(--ink); font-size: 15px; font-weight: 500; overflow-wrap: anywhere; }
    .measurement-context .measurement-appointment { display: grid; gap: 4px; margin: 20px 0 0; padding: 14px 16px; border: 1px solid #d6e2d8; border-radius: 12px; background: #f1f6f0; color: #34513e; }
    .measurement-appointment span { font-size: 12px; font-weight: 600; }
    @media (max-width: 640px) { .measurement-context { padding: 18px; } .measurement-context dl { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; } }
</style>

@php
$unit        = old('unit', $measurement->m_unit ?? 'cm');
$fabricLbl   = ['tailor_fabric' => 'Kain daripada tukang jahit', 'self_bring' => 'Pelanggan bawa sendiri', 'post' => 'Pelanggan pos kain'];
$measureLbl  = ['visit_shop' => 'Ukur di kedai', 'sample_garment' => 'Ikut sampel pakaian'];
$hasValues   = $measurement && collect(['m_chest','m_waist','m_hips','m_shoulder','m_armhole','m_sleeveLength','m_dressLength'])->contains(fn ($c) => $measurement->$c !== null);
@endphp

<p><a class="back-link" href="{{ $back ?: route('tailor.measurements.index') }}">Kembali</a></p>

<div class="page-head">
    <div>
        <span class="eyebrow">{{ $order->o_orderNumber }}</span>
        <h2>{{ $order->u_name }}</h2>
    </div>
    @include('partials.status', ['s' => $order->o_status])
</div>

{{-- ============ ORDER CONTEXT ============ --}}
<section class="detail-card measurement-context" aria-label="Butiran pesanan">
    <span class="eyebrow">PESANAN</span>
    <h3>Butiran jahitan</h3>
    <dl>
        <div><dt>Servis</dt><dd>{{ $order->sr_serviceName }}</dd></div>
        <div><dt>Gaya</dt><dd>{{ $order->b_style ?: '—' }}</dd></div>
        <div><dt>Kuantiti</dt><dd>{{ $order->b_quantity }} helai</dd></div>
        <div><dt>Telefon pelanggan</dt><dd>{{ $order->u_phone }}</dd></div>
        <div><dt>Cara ukuran</dt><dd>{{ $fabric ? ($measureLbl[$fabric->f_measurementType] ?? '—') : 'Belum dipilih' }}</dd></div>
        <div><dt>Kain</dt><dd>{{ $fabric ? ($fabricLbl[$fabric->f_fabricOption] ?? '—') : 'Belum dipilih' }}</dd></div>
    </dl>
    @if($slot)
        <p class="measurement-appointment">
            <span>Temujanji di kedai</span>
            <b>{{ \Illuminate\Support\Carbon::parse($slot->s_slotDate)->locale('ms')->translatedFormat('l, j F Y') }},
            {{ \Illuminate\Support\Carbon::parse($slot->s_startTime)->format('g:i A') }}</b>
        </p>
    @endif
</section>

@if($previousMeasurement)
<section class="detail-card">
    <span class="eyebrow">SEJARAH UKURAN</span>
    <h3>Rekod terdahulu · {{ $previousMeasurement->o_orderNumber }}</h3>
    <p class="muted">{{ \Illuminate\Support\Carbon::parse($previousMeasurement->m_updatedAt)->format('d M Y') }} · Unit {{ $previousMeasurement->m_unit }}. Semak semula ukuran dengan pelanggan sebelum digunakan.</p>
    <dl>
        @foreach($fields as [$column, $label])
            @if($previousMeasurement->$column !== null)
                <div><dt>{{ $label }}</dt><dd>{{ $previousMeasurement->$column }} {{ $previousMeasurement->m_unit }}</dd></div>
            @endif
        @endforeach
    </dl>
</section>
@endif

@unless($hasValues)
    <div class="shop-warning">
        <b>Ukuran belum diisi.</b> Pesanan ini tidak boleh ditandakan <b>siap</b> sehingga ukuran direkodkan.
    </div>
@endunless

@if($locked)
    <div class="shop-warning info">Pesanan ini sudah selesai, jadi ukuran hanya boleh dilihat.</div>
@endif

@unless($editing)
<section class="detail-card measurement-summary">
    <span class="eyebrow">UKURAN BADAN</span>
    <h2>Rekod ukuran</h2>
    @if($hasValues)
        <dl>
            @foreach($fields as [$column, $label])
                <div><dt>{{ $label }}</dt><dd>{{ $measurement->$column !== null ? $measurement->$column.' '.$measurement->m_unit : 'Belum diisi' }}</dd></div>
            @endforeach
            <div><dt>Catatan</dt><dd>{{ $measurement->m_notes ?: 'Tiada catatan' }}</dd></div>
        </dl>
        @if($measurement->m_takenAt)
            <p class="hint">Direkodkan {{ \Illuminate\Support\Carbon::parse($measurement->m_takenAt)->format('d M Y, g:i A') }}</p>
        @endif
    @else
        <p class="muted">Belum ada ukuran direkodkan untuk pesanan ini.</p>
    @endif
    @unless($locked)
        <a class="btn btn-dark" href="{{ route('tailor.measurements.edit', ['orderId' => $order->order_id, 'mode' => 'edit', 'back' => $back]) }}">
            {{ $hasValues ? 'Ubah ukuran' : 'Isi ukuran' }} →
        </a>
    @endunless
</section>
@else
{{-- ============ FORM ============ --}}
<form method="POST" action="{{ route('tailor.measurements.update', $order->order_id) }}" class="form-card">
    @csrf @method('PUT')
    @if($back)<input type="hidden" name="back" value="{{ $back }}">@endif

    <span class="eyebrow">UKURAN BADAN</span>
    <h2>Masukkan ukuran</h2>

    <fieldset class="plain" {{ $locked ? 'disabled' : '' }}>
        <div class="form-grid">
            <label>Unit ukuran
                <select name="unit" id="unitSelect">
                    <option value="cm"   @selected($unit === 'cm')>Sentimeter (cm)</option>
                    <option value="inch" @selected($unit === 'inch')>Inci (inch)</option>
                </select>
                @error('unit')<span class="field-error">{{ $message }}</span>@enderror
            </label>

            <div class="measure-grid">
                @foreach($fields as $name => [$column, $label])
                    <label>{{ $label }}
                        <span class="input-unit">
                            <input type="number" step="0.1" min="1" max="999" inputmode="decimal"
                                   name="{{ $name }}" value="{{ old($name, $measurement->$column ?? '') }}">
                            <em class="unit-text">{{ $unit }}</em>
                        </span>
                        @error($name)<span class="field-error">{{ $message }}</span>@enderror
                    </label>
                @endforeach
            </div>

            <label>Catatan (pilihan)
                <input name="notes" maxlength="255" value="{{ old('notes', $measurement->m_notes ?? '') }}" placeholder="cth: Bahu kanan lebih tinggi, selesa longgar sedikit">
                @error('notes')<span class="field-error">{{ $message }}</span>@enderror
            </label>
        </div>
    </fieldset>

    @if($measurement && $measurement->m_takenAt)
        <p class="hint">Direkodkan {{ \Illuminate\Support\Carbon::parse($measurement->m_takenAt)->format('d M Y, g:i A') }}@if($measurement->m_updatedAt) · Dikemas kini {{ \Illuminate\Support\Carbon::parse($measurement->m_updatedAt)->format('d M Y, g:i A') }}@endif</p>
    @endif

    @unless($locked)
        <button class="btn btn-dark">Simpan ukuran</button>
        <a class="btn btn-outline" href="{{ route('tailor.measurements.edit', ['orderId' => $order->order_id, 'back' => $back]) }}">Batal</a>
    @endunless
</form>
@endunless

</div>
<script>
(function () {
    var sel = document.getElementById('unitSelect');
    if (!sel) return;
    function sync() { document.querySelectorAll('.unit-text').forEach(function (e) { e.textContent = sel.value; }); }
    sel.addEventListener('change', sync);
    sync();
})();
</script>
@endsection
