@extends('layouts.app')
@section('title','Butiran pesanan')
@section('heading','Jejak pesanan')
@section('content')

<style>
.tk { max-width: 860px; }
.tk-card { background: #fff; border: 1px solid #e7e4de; border-radius: 16px; padding: 8px 28px 14px; margin-bottom: 18px; }
.tk-card > h3 { margin: 0; padding: 18px 0 14px; font-size: 16px; border-bottom: 1px solid #efece6; }
.tk-row { display: grid; grid-template-columns: 200px 1fr; gap: 16px; padding: 13px 0; border-bottom: 1px solid #f1eee8; }
.tk-row:last-child { border-bottom: 0; }
.tk-row dt { color: #8a857c; font-size: 13px; margin: 0; }
.tk-row dd { margin: 0; font-weight: 500; overflow-wrap: anywhere; }
.tk-list { margin: 0; }

.tk-hero { display: flex; align-items: center; justify-content: space-between; gap: 16px; background: #fff; border: 1px solid #e7e4de; border-radius: 16px; padding: 22px 28px; margin-bottom: 18px; }
.tk-hero h2 { margin: 2px 0 4px; }
.tk-pill { display: inline-block; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 600; background: #f1eee8; color: #5b574f; }
.tk-pill.ok { background: #e4f3e7; color: #1f6b34; }
.tk-pill.warn { background: #fff1d6; color: #8a5a00; }
.tk-pill.bad { background: #fbe3e1; color: #a12b22; }

.tk-steps { display: flex; margin: 8px 0 6px; padding: 18px 0 8px; }
.tk-step { flex: 1; text-align: center; position: relative; font-size: 12px; color: #b3aea4; }
.tk-step::before { content: ''; position: absolute; top: 11px; left: -50%; width: 100%; height: 2px; background: #e7e4de; }
.tk-step:first-child::before { display: none; }
.tk-dot { position: relative; z-index: 1; width: 24px; height: 24px; margin: 0 auto 8px; border-radius: 50%; background: #e7e4de; color: #fff; font-size: 12px; line-height: 24px; font-weight: 700; }
.tk-step.done { color: #1c1c1c; }
.tk-step.done .tk-dot { background: #1f6b34; }
.tk-step.done::before, .tk-step.now::before { background: #1f6b34; }
.tk-step.now { color: #1c1c1c; font-weight: 700; }
.tk-step.now .tk-dot { background: #1c1c1c; }

.tk-alert { padding: 14px 18px; border-radius: 12px; margin-bottom: 18px; }
.tk-alert.bad { background: #fbe3e1; color: #a12b22; }
.tk-alert.warn { background: #fff1d6; color: #7a5200; }

.tk-timeline { list-style: none; margin: 0; padding: 10px 0 4px; }
.tk-timeline li { position: relative; padding: 0 0 16px 22px; border-left: 2px solid #e7e4de; margin-left: 6px; }
.tk-timeline li::before { content: ''; position: absolute; left: -6px; top: 4px; width: 10px; height: 10px; border-radius: 50%; background: #1c1c1c; }
.tk-timeline li:last-child { border-left-color: transparent; padding-bottom: 6px; }
.tk-timeline small { display: block; color: #8a857c; }

.tk-actions { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 18px; }
.tk-empty { color: #8a857c; padding: 16px 0; }
@media (max-width: 640px) { .tk-row { grid-template-columns: 1fr; gap: 4px; } .tk-card { padding: 4px 18px 10px; } .tk-hero { flex-wrap: wrap; } }
</style>

@php
use Illuminate\Support\Carbon;

$label = [
    'awaiting_fabric_choice' => ['Menunggu pilihan kain', 'warn'],
    'awaiting_fabric'        => ['Menunggu kain', 'warn'],
    'fabric_received'        => ['Kain diterima', 'ok'],
    'in_progress'            => ['Dalam jahitan', 'ok'],
    'finished'               => ['Siap', 'ok'],
    'awaiting_collection'    => ['Menunggu pengambilan', 'warn'],
    'completed'              => ['Selesai', 'ok'],
    'cancelled'              => ['Dibatalkan', 'bad'],
];
[$statusText, $tone] = $label[$order->o_status] ?? [$order->o_status, ''];

$fabricLbl  = ['tailor_fabric' => 'Kain tukang jahit', 'self_bring' => 'Hantar sendiri', 'post' => 'Hantar pos'];
$measureLbl = ['visit_shop' => 'Ambil ukuran di kedai', 'sample_garment' => 'Guna baju contoh'];
$apLbl      = ['booked' => 'Ditempah', 'attended' => 'Dihadiri', 'missed' => 'Tidak hadir', 'cancelled' => 'Dibatalkan'];
$payLbl     = ['unpaid' => 'Belum dibayar', 'deposit_paid' => 'Deposit dibayar', 'fully_paid' => 'Dibayar penuh'];

$deadline = $fabric && $fabric->f_deadline ? Carbon::parse($fabric->f_deadline) : null;
$daysLeft = $deadline ? (int) now()->startOfDay()->diffInDays($deadline->copy()->startOfDay(), false) : null;
$qty      = (int) $order->b_quantity;
@endphp

<div class="tk">

<p><a class="back-link" href="{{ route('tracking.index') }}">Kembali ke jejak pesanan</a></p>

{{-- ============ HERO ============ --}}
<div class="tk-hero">
    <div>
        <span class="eyebrow">{{ $order->o_orderNumber }}</span>
        <h2>{{ $order->sr_serviceName }}</h2>
        <p class="muted">{{ $qty }} helai{{ $order->b_style ? ' · '.$order->b_style : '' }}</p>
    </div>
    <span class="tk-pill {{ $tone }}">{{ $statusText }}</span>
</div>

{{-- ============ ALERTS ============ --}}
@if($order->o_status === 'cancelled')
    <div class="tk-alert bad"><b>Pesanan dibatalkan.</b> {{ $order->o_cancelReason ?: 'Tiada sebab dinyatakan.' }}</div>
@elseif($order->o_status === 'awaiting_fabric' && $deadline)
    <div class="tk-alert warn">
        Kain mesti sampai sebelum <b>{{ $deadline->format('d M Y') }}</b>
        @if($daysLeft > 0) ({{ $daysLeft }} hari lagi)@elseif($daysLeft === 0) (hari ini)@else (tarikh telah lepas)@endif.
        Jika tidak, pesanan dibatalkan automatik.
    </div>
@endif

@if($order->o_status === 'awaiting_fabric_choice')
    <div class="tk-alert warn">
        Tindakan anda diperlukan: buat Pilihan kain untuk meneruskan pesanan.
        <p style="margin:10px 0 0"><a class="btn btn-dark" href="{{ route('fabric.create', $order->order_id) }}">Pilihan kain <span>→</span></a></p>
    </div>
@endif

{{-- ============ PROGRESS ============ --}}
@if($current !== null)
    <section class="tk-card">
        <h3>Kemajuan pesanan</h3>
        <div class="tk-steps">
            @foreach($steps as $i => $name)
                <div class="tk-step {{ $i < $current ? 'done' : ($i === $current ? 'now' : '') }}">
                    <div class="tk-dot">{{ $i < $current ? '✓' : $i + 1 }}</div>
                    {{ $name }}
                </div>
            @endforeach
        </div>
    </section>
@endif

{{-- ============ FABRIC & SLOT ============ --}}
<section class="tk-card">
    <h3>Kain &amp; ukuran</h3>
    <p><a class="btn btn-outline btn-sm" href="{{ route('tracking.measurements', $order->order_id) }}">Lihat ukuran badan →</a></p>
    @if(!$fabric)
        <div class="tk-empty">Pilihan kain belum dibuat.</div>
    @else
        <dl class="tk-list">
            <div class="tk-row"><dt>Jenis kain</dt><dd>{{ $fabricLbl[$fabric->f_fabricOption] ?? '—' }}</dd></div>
            <div class="tk-row"><dt>Cara ukuran</dt><dd>{{ $measureLbl[$fabric->f_measurementType] ?? '—' }}</dd></div>

            @if($slot)
                <div class="tk-row">
                    <dt>Slot masa</dt>
                    <dd>
                        {{ Carbon::parse($slot->s_slotDate)->locale('ms')->translatedFormat('l, j F Y') }},
                        {{ substr($slot->s_startTime, 0, 5) }} – {{ substr($slot->s_endTime, 0, 5) }}
                        <br><small class="muted">Status: {{ $apLbl[$slot->ap_status] ?? $slot->ap_status }}</small>
                    </dd>
                </div>
            @endif

            @if($fabric->f_trackingNum)
                <div class="tk-row"><dt>Pos</dt><dd>{{ $fabric->f_courierName ? $fabric->f_courierName.' · ' : '' }}{{ $fabric->f_trackingNum }}</dd></div>
                <div class="tk-row"><dt>Baju contoh</dt><dd>{{ $fabric->f_sampleGarmentSent ? 'Dihantar bersama' : '—' }}</dd></div>
            @endif

            <div class="tk-row">
                <dt>Kain mesti sampai</dt>
                <dd>{{ $deadline ? $deadline->format('d M Y') : '—' }}</dd>
            </div>
            <div class="tk-row">
                <dt>Kain diterima</dt>
                <dd>{{ $fabric->f_receivedAt ? Carbon::parse($fabric->f_receivedAt)->format('d M Y, h:i A') : 'Belum diterima' }}</dd>
            </div>
        </dl>
    @endif
</section>

{{-- ============ PRICE & PAYMENT ============ --}}
<section class="tk-card">
    <h3>Harga &amp; bayaran</h3>
    <dl class="tk-list">
        <div class="tk-row"><dt>Jumlah harga</dt><dd><b>RM{{ number_format($order->o_totalPrice, 2) }}</b></dd></div>
        @if($order->o_depositAmount !== null)
            <div class="tk-row"><dt>Deposit</dt><dd>RM{{ number_format($order->o_depositAmount, 2) }}</dd></div>
        @endif
        <div class="tk-row"><dt>Telah dibayar</dt><dd>RM{{ number_format($order->o_amountPaid, 2) }}</dd></div>
        <div class="tk-row"><dt>Status bayaran</dt><dd>{{ $payLbl[$order->o_paymentStatus] ?? '—' }}</dd></div>
        <div class="tk-row"><dt>Jangkaan siap</dt><dd>{{ $order->o_expectedCompletion ? Carbon::parse($order->o_expectedCompletion)->format('d M Y') : '—' }}@if($order->o_isDelayed) <span class="tk-pill warn">Lewat</span>@endif</dd></div>
    </dl>
    @if($addons->isNotEmpty())
        <dl class="tk-list" style="border-top:1px solid #efece6;margin-top:6px">
            @foreach($addons as $ad)
                <div class="tk-row"><dt>Add-on</dt><dd>{{ $ad->ba_name }}</dd></div>
            @endforeach
        </dl>
    @endif
</section>

{{-- ============ PAYMENTS ============ --}}
@include('payment.customer._history', ['order' => $order, 'payments' => $payments])

{{-- ============ SIAP / AMBIL ORDER / SAHKAN PENERIMAAN ============ --}}
@include('order.customer._card')

{{-- ============ TIMELINE ============ --}}
<section class="tk-card">
    <h3>Sejarah pesanan</h3>
    @if($history->isEmpty())
        <div class="tk-empty">Belum ada sejarah.</div>
    @else
        <ul class="tk-timeline">
            @foreach($history as $h)
                @php [$hText] = $label[$h->osh_status] ?? [$h->osh_status]; @endphp
                <li>
                    <b>{{ $hText }}</b>
                    @if($h->osh_note)<small>{{ $h->osh_note }}</small>@endif
                    <small>{{ Carbon::parse($h->osh_createdAt)->format('d M Y, h:i A') }}</small>
                </li>
            @endforeach
        </ul>
    @endif
</section>

<div class="tk-actions">
    <a class="btn btn-outline" href="{{ route('bookings.show', $order->booking_id) }}">Butiran tempahan</a>
    <a class="btn btn-outline" href="{{ route('bookings.messages', $order->booking_id) }}">Mesej tukang jahit</a>
</div>

</div>
@endsection
