@extends('layouts.app')
@section('title','Butiran tempahan')
@section('heading','Butiran tempahan')
@section('content')
<div class="page-narrow booking-show">

@php
$qty       = (int) $booking->b_quantity;
$addonSum  = 0;
$addonOpen = false;
foreach ($addons as $ad) {
    if ($ad->ba_price === null) { $addonOpen = true; continue; }
    $addonSum += $ad->ba_price * ($ad->ba_perPiece ? $qty : 1);
}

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
$bookingStatus = $booking->o_status ?: $booking->b_status;
$progressSteps = ['Permintaan' => 0, 'Diluluskan' => 1, 'Dalam jahitan' => 2, 'Siap' => 3];
$progressIndex = match ($bookingStatus) {
    'pending' => 0,
    'approved', 'awaiting_fabric_choice', 'awaiting_fabric' => 1,
    'fabric_received', 'in_progress' => 2,
    'finished', 'awaiting_collection', 'completed' => 3,
    default => -1,
};
@endphp

<a class="back-link booking-back" href="{{ route('bookings.index') }}">Kembali ke senarai tempahan</a>

<section class="booking-hero">
    <div class="booking-hero-main">
        <div class="booking-hero-copy">
            <span class="eyebrow">BUTIRAN TEMPAHAN</span>
            <h1>{{ $booking->sr_serviceName }}</h1>
            <p>Kod tempahan <strong>{{ $booking->o_orderNumber ?: 'B-'.str_pad($booking->booking_id, 4, '0', STR_PAD_LEFT) }}</strong></p>
        </div>
        <div class="booking-hero-status">
            <span class="booking-status-label">STATUS SEMASA</span>
            @include('partials.status', ['s' => $bookingStatus])
        </div>
    </div>
    <div class="booking-hero-footer">
        <span>Tempahan dihantar {{ \Illuminate\Support\Carbon::parse($booking->b_createdAt)->locale('ms')->translatedFormat('j F Y') }}</span>
        <a class="btn btn-msg" href="{{ route('bookings.messages', $booking->booking_id) }}">
            Mesej tukang jahit @if($unread)<span class="msg-badge">{{ $unread }}</span>@endif
        </a>
    </div>
</section>

@if($progressIndex >= 0)
<section class="booking-progress" aria-label="Kemajuan tempahan">
    @foreach($progressSteps as $step => $index)
        <div class="booking-progress-step {{ $index <= $progressIndex ? 'done' : '' }} {{ $index === $progressIndex ? 'current' : '' }}">
            <span class="booking-progress-dot">{{ $index < $progressIndex ? '✓' : $index + 1 }}</span>
            <span>{{ $step }}</span>
        </div>
    @endforeach
</section>
@elseif(in_array($bookingStatus, ['rejected', 'cancelled'], true))
    <div class="booking-terminal-state {{ $bookingStatus }}">
        <strong>{{ $bookingStatus === 'rejected' ? 'Permintaan tidak dapat diteruskan' : 'Tempahan dibatalkan' }}</strong>
        <span>{{ $bookingStatus === 'rejected' ? 'Semak maklum balas tukang jahit di bawah.' : 'Tempahan ini tidak lagi aktif.' }}</span>
    </div>
@endif

{{-- ============ ORDER SUMMARY ============ --}}
@if($booking->order_id)
<div class="booking-overview">
    <section class="detail-card quote-card quote-summary">
        <div class="booking-section-heading"><span class="booking-section-icon">RM</span><div><span class="eyebrow">RINGKASAN HARGA</span><h2>Sebut harga</h2></div></div>
        <div class="quote-total"><span>Jumlah harga</span><strong>RM{{ number_format($booking->o_totalPrice, 2) }}</strong></div>
        <dl>
            @if($booking->o_depositAmount !== null)<div><dt>Deposit</dt><dd>RM{{ number_format($booking->o_depositAmount, 2) }}</dd></div>@endif
            <div><dt>Jangkaan siap</dt><dd>{{ $booking->o_expectedCompletion ? \Illuminate\Support\Carbon::parse($booking->o_expectedCompletion)->format('d M Y') : 'Belum ditetapkan' }}</dd></div>
        </dl>
        <a class="quote-message-link" href="{{ route('bookings.messages', $booking->booking_id) }}">Ada soalan? Mesej tukang jahit <span>→</span></a>
    </section>

{{-- ============ FABRIC (Pilihan Kain) ============ --}}
@if($booking->o_status === 'awaiting_fabric_choice')
    <section class="detail-card fabric-card fabric-next-step">
        <div class="booking-section-heading"><span class="booking-section-icon">✂</span><div><span class="eyebrow">LANGKAH SETERUSNYA</span><h2>Pilih kain</h2></div></div>
        <p class="muted">Tempahan diluluskan. Pilih kain dan kaedah ukuran untuk meneruskan pesanan.</p>
        <a class="btn btn-dark" href="{{ route('fabric.create', $booking->order_id) }}">Teruskan pilihan kain <span>→</span></a>
    </section>
@elseif($fabric)
    <section class="detail-card fabric-card">
        <div class="booking-section-heading"><span class="booking-section-icon">✂</span><div><span class="eyebrow">BAHAN TEMPAHAN</span><h2>Maklumat kain</h2></div></div>
        <dl class="booking-data-grid fabric-data-grid">
            <div><dt>Jenis kain</dt><dd>{{ $fabricLbl[$fabric->f_fabricOption] ?? '—' }}</dd></div>
            <div><dt>Ukuran</dt><dd>{{ $measureLbl[$fabric->f_measurementType] ?? '—' }}</dd></div>
            @if($fabricSlot)
                <div><dt>Slot masa</dt><dd>{{ \Illuminate\Support\Carbon::parse($fabricSlot->s_slotDate)->locale('ms')->translatedFormat('l, j F Y') }}, {{ substr($fabricSlot->s_startTime, 0, 5) }} – {{ substr($fabricSlot->s_endTime, 0, 5) }}</dd></div>
            @endif
            @if($fabric->f_trackingNum)
                <div><dt>Pos</dt><dd>{{ $fabric->f_courierName ? $fabric->f_courierName.' · ' : '' }}{{ $fabric->f_trackingNum }}</dd></div>
            @endif
            @if($fabric->f_receivedAt)
                <div><dt>Kain diterima</dt><dd>{{ \Illuminate\Support\Carbon::parse($fabric->f_receivedAt)->format('d M Y') }}</dd></div>
            @elseif($booking->o_status === 'awaiting_fabric' && $fabric->f_deadline)
                <div><dt>Kain mesti sampai sebelum</dt><dd>{{ \Illuminate\Support\Carbon::parse($fabric->f_deadline)->format('d M Y') }}</dd></div>
            @endif
        </dl>
        @if($booking->o_status === 'awaiting_fabric')
            <p class="muted">Jika kain tidak sampai sebelum tarikh ini, pesanan dibatalkan automatik.</p>
        @endif
    </section>
@endif
</div>
@endif

{{-- ============ DETAILS ============ --}}
<section class="detail-card booking-garment-card">
    <div class="booking-section-heading"><span class="booking-section-icon">01</span><div><span class="eyebrow">SPESIFIKASI</span><h2>Butiran pakaian</h2></div></div>
    <dl class="booking-data-grid">
        <div><dt>Gaya</dt><dd>{{ $booking->b_style ?: '—' }}</dd></div>
        <div><dt>Majlis</dt><dd>{{ $booking->b_occasion ?: '—' }}</dd></div>
        <div><dt>Warna</dt><dd>{{ $booking->b_color ?: '—' }}</dd></div>
        <div><dt>Kuantiti</dt><dd>{{ $booking->b_quantity }}</dd></div>
        <div><dt>Dihantar</dt><dd>{{ \Illuminate\Support\Carbon::parse($booking->b_createdAt)->format('d M Y, h:i A') }}</dd></div>
    </dl>
    @if($booking->b_notes)<div class="booking-note"><strong>Catatan khas</strong><p class="pre">{{ $booking->b_notes }}</p></div>@endif
    @if($booking->b_referenceImage)
        <div class="booking-reference"><strong>Gambar rujukan</strong><a href="{{ asset('storage/'.$booking->b_referenceImage) }}" target="_blank" rel="noopener"><img class="ref-img" src="{{ asset('storage/'.$booking->b_referenceImage) }}" alt="Gambar rujukan"></a></div>
    @endif
</section>

@if($addons->isNotEmpty())
    <section class="detail-card booking-addon-card">
        <div class="booking-section-heading"><span class="booking-section-icon">＋</span><div><span class="eyebrow">PILIHAN TAMBAHAN</span><h2>Add-on dipilih</h2></div></div>
        <ul class="addon-lines">
            @foreach($addons as $ad)
                <li>
                    <span>{{ $ad->ba_name }}</span>
                    <b>{{ $ad->ba_price === null ? 'Ikut rekaan' : 'RM'.number_format($ad->ba_price * ($ad->ba_perPiece ? $qty : 1), 2) }}</b>
                </li>
            @endforeach
        </ul>
        <p class="addon-total">Anggaran add-on: <b>RM{{ number_format($addonSum, 2) }}</b>@if($addonOpen) <span class="muted">+ ikut rekaan</span>@endif</p>
    </section>
@endif

@if($booking->b_status === 'pending')
    <div class="action-bar">
        <p class="muted">Anda boleh membatalkan permintaan ini selagi belum disemak oleh tukang jahit.</p>
        <form method="POST" action="{{ route('bookings.cancel', $booking->booking_id) }}" data-confirm="Batalkan permintaan ini?">
            @csrf
            <button class="btn btn-cancel">Batalkan permintaan</button>
        </form>
    </div>
@endif

</div>
@endsection
