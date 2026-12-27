@extends('layouts.app')
@section('title','Semak tempahan')
@section('heading','Permintaan pesanan')
@section('content')
<div class="page-narrow tailor-booking-show">

@php
$code      = $booking->o_orderNumber ?: 'B-'.str_pad($booking->booking_id, 4, '0', STR_PAD_LEFT);
$qty       = (int) $booking->b_quantity;
$addonSum  = 0;
$addonOpen = false;
foreach ($addons as $ad) {
    if ($ad->ba_price === null) { $addonOpen = true; continue; }
    $addonSum += $ad->ba_price * ($ad->ba_perPiece ? $qty : 1);
}
$depositOn = $shop->sp_paymentType === 'deposit_or_full';

// fabric choice (only exists once the customer has pressed Pilihan Kain)
$fabric = $booking->order_id
    ? \Illuminate\Support\Facades\DB::table('order_fabric')->where('order_id', $booking->order_id)->first()
    : null;
$fabricSlot = $fabric
    ? \Illuminate\Support\Facades\DB::table('appointments as ap')
        ->join('availability_slots as sl', 'sl.slot_id', '=', 'ap.slot_id')
        ->where('ap.order_id', $booking->order_id)
        ->where('ap.ap_purpose', 'fabric_measurement')
        ->where('ap.ap_status', '!=', 'cancelled')
        ->select('sl.*')->first()
    : null;
$fabricLbl  = ['tailor_fabric' => 'Kain tukang jahit', 'self_bring' => 'Hantar sendiri', 'post' => 'Hantar pos'];
$measureLbl = ['visit_shop' => 'Ambil ukuran di kedai', 'sample_garment' => 'Guna baju contoh'];
@endphp

<a class="back-link booking-back" href="{{ route('tailor.bookings.index') }}">Kembali ke permintaan pesanan</a>

<section class="tailor-booking-hero">
    <div class="tailor-booking-hero-main">
        <div>
            <span class="eyebrow">PERMINTAAN TEMPAHAN · {{ $code }}</span>
            <h1>{{ $booking->sr_serviceName }}</h1>
            <p>{{ $booking->u_name }} <span aria-hidden="true">·</span> {{ $booking->u_phone }}</p>
        </div>
        <div class="tailor-booking-hero-status">
            <small>STATUS</small>
            @include('partials.status', ['s' => $booking->o_status ?: $booking->b_status])
        </div>
    </div>
    <div class="tailor-booking-hero-footer">
        <span>Dihantar {{ \Illuminate\Support\Carbon::parse($booking->b_createdAt)->locale('ms')->translatedFormat('j F Y, g:i A') }}</span>
        <a class="btn btn-msg" href="{{ route('bookings.messages', $booking->booking_id) }}">
            Mesej pelanggan @if($unread)<span class="msg-badge">{{ $unread }}</span>@endif
        </a>
    </div>
</section>

{{-- ============ REQUEST DETAILS ============ --}}
<section class="detail-card tailor-booking-card">
    <div class="booking-section-heading"><span class="booking-section-icon">01</span><div><span class="eyebrow">SPESIFIKASI TEMPAHAN</span><h2>Butiran pakaian</h2></div></div>
    <dl class="tailor-booking-data">
        <div><dt>Gaya</dt><dd>{{ $booking->b_style ?: '—' }}</dd></div>
        <div><dt>Majlis</dt><dd>{{ $booking->b_occasion ?: '—' }}</dd></div>
        <div><dt>Warna</dt><dd>{{ $booking->b_color ?: '—' }}</dd></div>
        <div><dt>Kuantiti</dt><dd>{{ $booking->b_quantity }}</dd></div>
        <div><dt>Tarikh diminta pelanggan</dt><dd>{{ $booking->b_requestedCompletion ? \Illuminate\Support\Carbon::parse($booking->b_requestedCompletion)->format('d M Y') : 'Tiada tarikh diminta' }}</dd></div>
        <div><dt>Harga mula servis</dt><dd>{{ $booking->sr_startPrice !== null ? 'RM'.number_format($booking->sr_startPrice, 2) : '—' }}</dd></div>
    </dl>
    <div class="tailor-customer-contact"><span class="booking-section-icon">☺</span><div><small>PELANGGAN</small><strong>{{ $booking->u_name }}</strong><a href="tel:{{ $booking->u_phone }}">{{ $booking->u_phone }}</a></div></div>
    @if($booking->b_notes)<div class="booking-note"><strong>Catatan pelanggan</strong><p class="pre">{{ $booking->b_notes }}</p></div>@endif
    @if($booking->b_referenceImage)
        <div class="booking-reference"><strong>Gambar rujukan</strong><a href="{{ asset('storage/'.$booking->b_referenceImage) }}" target="_blank" rel="noopener"><img class="ref-img" src="{{ asset('storage/'.$booking->b_referenceImage) }}" alt="Gambar rujukan"></a></div>
    @endif
</section>

{{-- ============ ADD-ONS ============ --}}
@if($addons->isNotEmpty())
    <section class="detail-card tailor-booking-card">
        <div class="booking-section-heading"><span class="booking-section-icon">＋</span><div><span class="eyebrow">PILIHAN TAMBAHAN</span><h2>Add-on dipilih</h2></div></div>
        <ul class="addon-lines">
            @foreach($addons as $ad)
                <li>
                    <span>{{ $ad->ba_name }}@if($ad->ba_price !== null && $ad->ba_perPiece) <small class="muted">(RM{{ number_format($ad->ba_price, 2) }} × {{ $qty }})</small>@endif</span>
                    <b>{{ $ad->ba_price === null ? 'Ikut rekaan' : 'RM'.number_format($ad->ba_price * ($ad->ba_perPiece ? $qty : 1), 2) }}</b>
                </li>
            @endforeach
        </ul>
        <p class="addon-total">Jumlah add-on: <b>RM{{ number_format($addonSum, 2) }}</b>@if($addonOpen) <span class="muted">+ add-on ikut rekaan</span>@endif</p>
    </section>
@endif

{{-- ============ OUTCOME ============ --}}
@if($booking->b_status === 'rejected')
    <div class="form-alert"><b>Ditolak.</b> {{ $booking->b_rejectionReason }}</div>
@endif

@if($booking->order_id)
    <section class="detail-card quote-card tailor-booking-card">
        <div class="booking-section-heading"><span class="booking-section-icon">RM</span><div><span class="eyebrow">RINGKASAN HARGA</span><h2>Sebut harga</h2></div></div>
        <dl class="tailor-booking-data">
            <div><dt>Jumlah harga</dt><dd><b>RM{{ number_format($booking->o_totalPrice, 2) }}</b></dd></div>
            @if($booking->o_depositAmount !== null)
                <div><dt>Deposit</dt><dd>RM{{ number_format($booking->o_depositAmount, 2) }}</dd></div>
            @endif
            <div><dt>Jangkaan siap</dt><dd>{{ $booking->o_expectedCompletion ? \Illuminate\Support\Carbon::parse($booking->o_expectedCompletion)->format('d M Y') : '—' }}</dd></div>
        </dl>
    </section>
@endif

{{-- ============ FABRIC (Pilihan Kain) ============ --}}
@if($booking->order_id)
    <section class="detail-card tailor-booking-card">
        <div class="booking-section-heading"><span class="booking-section-icon">✂</span><div><span class="eyebrow">BAHAN TEMPAHAN</span><h2>Maklumat kain</h2></div></div>

        @if($booking->o_status === 'awaiting_fabric_choice')
            <p class="muted">Menunggu pelanggan membuat Pilihan Kain.</p>
        @elseif($fabric)
            <dl class="tailor-booking-data fabric-data-grid">
                <div><dt>Jenis kain</dt><dd>{{ $fabricLbl[$fabric->f_fabricOption] ?? '—' }}</dd></div>
                <div><dt>Ukuran</dt><dd>{{ $measureLbl[$fabric->f_measurementType] ?? '—' }}</dd></div>
                @if($fabricSlot)
                    <div><dt>Slot masa</dt><dd>{{ \Illuminate\Support\Carbon::parse($fabricSlot->s_slotDate)->locale('ms')->translatedFormat('l, j F Y') }}, {{ substr($fabricSlot->s_startTime, 0, 5) }} – {{ substr($fabricSlot->s_endTime, 0, 5) }}</dd></div>
                @endif
                @if($fabric->f_trackingNum)
                    <div><dt>Pos</dt><dd>{{ $fabric->f_courierName ? $fabric->f_courierName.' · ' : '' }}{{ $fabric->f_trackingNum }}</dd></div>
                    <div><dt>Baju contoh</dt><dd>{{ $fabric->f_sampleGarmentSent ? 'Dihantar bersama' : '—' }}</dd></div>
                @endif
                <div><dt>Tarikh akhir kain</dt><dd>{{ $fabric->f_deadline ? \Illuminate\Support\Carbon::parse($fabric->f_deadline)->format('d M Y') : '—' }}</dd></div>
                @if($fabric->f_receivedAt)
                    <div><dt>Kain diterima</dt><dd>{{ \Illuminate\Support\Carbon::parse($fabric->f_receivedAt)->format('d M Y, h:i A') }}</dd></div>
                @endif
            </dl>

            @if($booking->o_status === 'awaiting_fabric')
                <form method="POST" action="{{ route('tailor.fabric.received', $booking->order_id) }}" data-confirm="Tandakan kain sebagai diterima?">
                    @csrf
                    <button class="btn btn-dark">Kain diterima <span>→</span></button>
                </form>
            @endif
        @endif
    </section>
@endif

{{-- ============ APPROVE / REJECT ============ --}}
@if($booking->b_status === 'pending')

    <div class="action-grid">

        <details class="panel" {{ $errors->has('total_price') || $errors->has('deposit_amount') || $errors->has('expected_date') ? 'open' : '' }}>
            <summary class="btn btn-dark">Luluskan &amp; beri sebut harga</summary>

            <form method="POST" action="{{ route('tailor.bookings.approve', $booking->booking_id) }}">
                @csrf

                <label>Jumlah harga / sebut harga (RM)
                    <input type="number" step="0.01" min="1" name="total_price" id="totalPrice" value="{{ old('total_price') }}" required>
                    @if($addons->isNotEmpty())
                        <span class="hint">Add-on dipilih bernilai RM{{ number_format($addonSum, 2) }}{{ $addonOpen ? ' (+ add-on ikut rekaan)' : '' }}. Masukkan jumlah penuh termasuk harga asas.</span>
                    @endif
                    @error('total_price')<span class="field-error">{{ $message }}</span>@enderror
                </label>

                @if($depositOn)
                    <label>Deposit (RM)
                        <input type="number" step="0.01" min="1" name="deposit_amount" id="depositAmount"
                               data-pct="{{ $shop->sp_depositPercentage ?? 0 }}" value="{{ old('deposit_amount') }}">
                        <span class="hint">
                            Kedai anda menerima deposit.
                            @if($shop->sp_depositPercentage)Dikira automatik {{ rtrim(rtrim($shop->sp_depositPercentage, '0'), '.') }}% daripada jumlah, boleh diubah.@endif
                            Kosongkan jika pelanggan perlu bayar penuh.
                        </span>
                        @error('deposit_amount')<span class="field-error">{{ $message }}</span>@enderror
                    </label>
                @else
                    <p class="hint">Kedai anda menerima bayaran penuh sahaja, jadi tiada deposit.</p>
                @endif

                <label>Tarikh siap dijangka (pilihan)
                    <input type="date" name="expected_date" min="{{ now()->toDateString() }}" value="{{ old('expected_date', $booking->b_requestedCompletion) }}">
                    <span class="hint">Semak tarikh diminta pelanggan; tarikh ini ialah janji siap yang akan dipaparkan pada jejak pesanan.</span>
                    @error('expected_date')<span class="field-error">{{ $message }}</span>@enderror
                </label>

                <button class="btn btn-dark">Sahkan kelulusan</button>
            </form>
        </details>

        <details class="panel" {{ $errors->has('reason') ? 'open' : '' }}>
            <summary class="btn btn-outline">Tolak tempahan</summary>

            <form method="POST" action="{{ route('tailor.bookings.reject', $booking->booking_id) }}">
                @csrf

                <label>Sebab penolakan (wajib)
                    <textarea name="reason" id="reasonBox" rows="3" maxlength="500" required>{{ old('reason') }}</textarea>
                    @error('reason')<span class="field-error">{{ $message }}</span>@enderror
                </label>

                <div class="chip-row">
                    @foreach(['Kapasiti tempahan penuh', 'Rekaan di luar kepakaran kami', 'Tempoh siap tidak mencukupi', 'Maklumat tidak mencukupi'] as $r)
                        <button type="button" class="chip-btn" data-reason="{{ $r }}">{{ $r }}</button>
                    @endforeach
                </div>

                <button class="btn btn-outline">Sahkan penolakan</button>
            </form>
        </details>
    </div>

    <script>
    (function () {
        // deposit follows the price (default % from shop profile), until the tailor edits it
        var total = document.getElementById('totalPrice');
        var dep   = document.getElementById('depositAmount');
        if (total && dep) {
            var pct = parseFloat(dep.dataset.pct || 0), touched = dep.value !== '';
            dep.addEventListener('input', function () { touched = true; });
            total.addEventListener('input', function () {
                if (!pct || touched) return;
                var v = parseFloat(total.value);
                dep.value = v > 0 ? (Math.round(v * pct) / 100).toFixed(2) : '';
            });
        }
        // quick rejection reasons
        var box = document.getElementById('reasonBox');
        document.querySelectorAll('[data-reason]').forEach(function (b) {
            b.addEventListener('click', function () { box.value = b.dataset.reason; box.focus(); });
        });
    })();
    </script>
@endif

</div>
@endsection
