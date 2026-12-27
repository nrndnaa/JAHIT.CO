@extends('layouts.app')
@section('title','Butiran pesanan')
@section('heading','Pesanan')
@section('content')

<style>
.to { max-width: 860px; }
.to-card { background: #fff; border: 1px solid #e7e4de; border-radius: 16px; padding: 8px 28px 16px; margin-bottom: 18px; }
.to-card > h3 { margin: 0; padding: 18px 0 14px; font-size: 16px; border-bottom: 1px solid #efece6; }
.to-row { display: grid; grid-template-columns: 200px 1fr; gap: 16px; padding: 13px 0; border-bottom: 1px solid #f1eee8; }
.to-row:last-child { border-bottom: 0; }
.to-row dt { color: #8a857c; font-size: 13px; margin: 0; } .to-row dd { margin: 0; font-weight: 500; overflow-wrap: anywhere; }
.to-list { margin: 0; }
.to-pill { display: inline-block; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 600; background: #f1eee8; color: #5b574f; }
.to-pill.ok { background: #e4f3e7; color: #1f6b34; } .to-pill.warn { background: #fff1d6; color: #8a5a00; } .to-pill.bad { background: #fbe3e1; color: #a12b22; }
.to-hero { display: flex; align-items: center; justify-content: space-between; gap: 16px; background: #fff; border: 1px solid #e7e4de; border-radius: 16px; padding: 22px 28px; margin-bottom: 18px; }
.to-hero h2 { margin: 2px 0 4px; }
.to-hero .to-message { flex-shrink: 0; }
.to-hero-tools { display: flex; align-items: center; flex-wrap: wrap; gap: 12px; }
.to-pay { border: 1px solid #e7e4de; border-radius: 12px; padding: 14px 16px; margin: 12px 0; }
.to-pay.pending { border-color: #e8c978; background: #fffaf0; }
.to-pay img { max-width: 260px; width: 100%; border: 1px solid #e7e4de; border-radius: 10px; margin: 8px 0; display: block; }
.to-actions { display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-start; margin-top: 10px; }
.to-actions details summary { cursor: pointer; }
.to-actions > form { margin: 0; }
.to-actions details[open] { flex: 1 1 100%; }
.to-actions details summary { display: inline-flex; list-style: none; }
.to-actions details summary::-webkit-details-marker { display: none; }
.to-actions details form { display: flex; align-items: flex-end; flex-wrap: wrap; gap: 12px; margin: 12px 0 0; padding: 14px; border: 1px solid #e7d6b8; border-radius: 12px; background: #fffdf8; }
.to-actions details form label { flex: 1 1 220px; min-width: 0; }
.to-actions details form input { width: 100%; min-height: 44px; box-sizing: border-box; }
.to-actions details form .btn { min-height: 44px; }
.to-timeline { list-style: none; margin: 0; padding: 10px 0 4px; }
.to-timeline li { position: relative; padding: 0 0 16px 22px; border-left: 2px solid #e7e4de; margin-left: 6px; }
.to-timeline li::before { content: ''; position: absolute; left: -6px; top: 4px; width: 10px; height: 10px; border-radius: 50%; background: #1c1c1c; }
.to-timeline li:last-child { border-left-color: transparent; padding-bottom: 6px; }
.to-timeline small { display: block; color: #8a857c; }
@media (max-width: 640px) { .to-row { grid-template-columns: 1fr; gap: 4px; } .to-card { padding: 4px 18px 12px; } .to-hero { flex-wrap: wrap; } }
</style>

@php
use Illuminate\Support\Carbon;
$label = [
    'awaiting_fabric_choice' => ['Menunggu pilihan kain', 'warn'], 'awaiting_fabric' => ['Menunggu kain', 'warn'],
    'fabric_received' => ['Kain diterima', 'ok'], 'in_progress' => ['Dalam jahitan', 'ok'], 'finished' => ['Siap', 'ok'],
    'awaiting_collection' => ['Menunggu pengambilan', 'warn'], 'completed' => ['Selesai', 'ok'], 'cancelled' => ['Dibatalkan', 'bad'],
];
[$statusText, $tone] = $label[$order->o_status] ?? [$order->o_status, ''];
$fabricLbl  = ['tailor_fabric' => 'Kain tukang jahit', 'self_bring' => 'Hantar sendiri', 'post' => 'Hantar pos'];
$measureLbl = ['visit_shop' => 'Ambil ukuran di kedai', 'sample_garment' => 'Guna baju contoh'];
$payLbl     = ['unpaid' => 'Belum dibayar', 'deposit_paid' => 'Deposit dibayar', 'fully_paid' => 'Dibayar penuh'];
$splitLbl   = ['deposit' => 'Deposit', 'balance' => 'Baki', 'full' => 'Bayaran penuh', 'postage' => 'Kos pos'];
$pStatus    = ['pending' => ['Perlu disemak', 'warn'], 'confirmed' => ['Diterima', 'ok'], 'rejected' => ['Ditolak', 'bad']];
@endphp

<div class="to">
<p><a class="back-link" href="{{ route('tailor.orders.index') }}">Kembali ke senarai pesanan</a></p>

<div class="to-hero">
    <div>
        <span class="eyebrow">{{ $order->o_orderNumber }}</span>
        <h2>{{ $order->sr_serviceName }} — {{ $order->u_name }}</h2>
        <p class="muted">{{ $order->b_quantity }} helai · {{ $order->u_phone }}</p>
    </div>
    <div class="to-hero-tools">
        <span class="to-pill {{ $tone }}">{{ $statusText }}</span>
        <a class="btn btn-outline to-message" href="{{ route('bookings.messages', $order->booking_id) }}">Mesej pelanggan</a>
    </div>
</div>

@if($order->o_status === 'cancelled')
    <div class="form-alert"><b>Pesanan dibatalkan.</b> {{ $order->o_cancelReason ?: '' }}</div>
@endif

{{-- ============ FABRIC ============ --}}
<section class="to-card">
    <h3>Kain &amp; ukuran</h3>
    @if(!$fabric)
        <p class="muted" style="padding-top:12px">Menunggu pelanggan membuat Pilihan Kain.</p>
    @else
        <dl class="to-list">
            <div class="to-row"><dt>Jenis kain</dt><dd>{{ $fabricLbl[$fabric->f_fabricOption] ?? '—' }}</dd></div>
            <div class="to-row"><dt>Cara ukuran</dt><dd>{{ $measureLbl[$fabric->f_measurementType] ?? '—' }}</dd></div>
            @if($slot)
                <div class="to-row"><dt>Slot masa</dt><dd>{{ Carbon::parse($slot->s_slotDate)->locale('ms')->translatedFormat('l, j F Y') }}, {{ substr($slot->s_startTime, 0, 5) }} – {{ substr($slot->s_endTime, 0, 5) }}</dd></div>
            @endif
            @if($fabric->f_trackingNum)
                <div class="to-row"><dt>Pos</dt><dd>{{ $fabric->f_courierName ? $fabric->f_courierName.' · ' : '' }}{{ $fabric->f_trackingNum }}</dd></div>
            @endif
            <div class="to-row"><dt>Kain mesti sampai</dt><dd>{{ $fabric->f_deadline ? Carbon::parse($fabric->f_deadline)->format('d M Y') : '—' }}</dd></div>
            <div class="to-row"><dt>Kain diterima</dt><dd>{{ $fabric->f_receivedAt ? Carbon::parse($fabric->f_receivedAt)->format('d M Y, h:i A') : 'Belum' }}</dd></div>
        </dl>
        @if($order->o_status === 'awaiting_fabric')
            <form method="POST" action="{{ route('tailor.fabric.received', $order->order_id) }}" data-confirm="Tandakan kain sebagai diterima?">
                @csrf
                <button class="btn btn-dark">Kain diterima <span>→</span></button>
            </form>
        @endif
    @endif
</section>

{{-- ============ PRICE & PAYMENT ============ --}}
<section class="to-card">
    <h3>Harga &amp; pembayaran</h3>
    <dl class="to-list">
        <div class="to-row"><dt>Jumlah harga</dt><dd><b>RM{{ number_format($order->o_totalPrice, 2) }}</b></dd></div>
        @if($order->o_depositAmount !== null)
            <div class="to-row"><dt>Deposit</dt><dd>RM{{ number_format($order->o_depositAmount, 2) }}</dd></div>
        @endif
        <div class="to-row"><dt>Telah dibayar</dt><dd>RM{{ number_format($order->o_amountPaid, 2) }}</dd></div>
        <div class="to-row"><dt>Status bayaran</dt><dd>{{ $payLbl[$order->o_paymentStatus] ?? '—' }}</dd></div>
    </dl>

    @foreach($payments as $p)
        @php [$pt, $pc] = $pStatus[$p->p_status]; @endphp
        <div class="to-pay {{ $p->p_status === 'pending' ? 'pending' : '' }}">
            <b>{{ $splitLbl[$p->p_splitType] ?? $p->p_splitType }} · {{ $p->p_paymentMethod === 'qr' ? 'QR' : 'Tunai' }} · RM{{ number_format($p->p_amountPaid, 2) }}</b>
            <span class="to-pill {{ $pc }}">{{ $pt }}</span>
            <br><small class="muted">{{ Carbon::parse($p->p_paidAt)->format('d M Y, h:i A') }}</small>

            @if($p->p_receiptPath)
                <a href="{{ asset('storage/'.$p->p_receiptPath) }}" target="_blank">
                    <img src="{{ asset('storage/'.$p->p_receiptPath) }}" alt="Resit">
                </a>
            @endif
            @if($p->p_status === 'rejected' && $p->p_rejectReason)
                <small class="muted">Sebab: {{ $p->p_rejectReason }}</small>
            @endif

            @if($p->p_status === 'pending')
                <div class="to-actions">
                    <form method="POST" action="{{ route('tailor.payments.confirm', $p->payment_id) }}"
                          data-confirm="Sahkan pembayaran RM{{ number_format($p->p_amountPaid, 2) }} diterima?">
                        @csrf
                        <button class="btn btn-dark">Pembayaran diterima</button>
                    </form>
                    @if($p->p_paymentMethod === 'qr')
                        <details>
                            <summary class="btn btn-outline">Tolak resit</summary>
                            <form method="POST" action="{{ route('tailor.payments.reject', $p->payment_id) }}">
                                @csrf
                                <label>Sebab penolakan
                                    <input name="reason" maxlength="255" required placeholder="cth: Jumlah tidak sepadan">
                                </label>
                                <button class="btn btn-outline">Sahkan penolakan</button>
                            </form>
                        </details>
                    @endif
                </div>
            @endif
        </div>
    @endforeach

    @if($payments->isEmpty())
        <p class="muted" style="padding-top:12px">Belum ada pembayaran.</p>
    @endif
</section>

{{-- ============ JANGKAAN SIAP / ORDER SIAP / AMBIL ORDER ============ --}}
@include('order.tailor._progress')

{{-- ============ ADD-ONS ============ --}}
@if($addons->isNotEmpty())
    <section class="to-card">
        <h3>Add-on</h3>
        <dl class="to-list">
            @foreach($addons as $ad)
                <div class="to-row"><dt>{{ $ad->ba_name }}</dt><dd>{{ $ad->ba_price === null ? 'Ikut rekaan' : 'RM'.number_format($ad->ba_price, 2).($ad->ba_perPiece ? ' / helai' : '') }}</dd></div>
            @endforeach
        </dl>
    </section>
@endif

{{-- ============ HISTORY ============ --}}
<section class="to-card">
    <h3>Sejarah pesanan</h3>
    <ul class="to-timeline">
        @foreach($history as $h)
            @php [$hText] = $label[$h->osh_status] ?? [$h->osh_status]; @endphp
            <li><b>{{ $hText }}</b>
                @if($h->osh_note)<small>{{ $h->osh_note }}</small>@endif
                <small>{{ Carbon::parse($h->osh_createdAt)->format('d M Y, h:i A') }}</small></li>
        @endforeach
    </ul>
</section>

</div>


@endsection
