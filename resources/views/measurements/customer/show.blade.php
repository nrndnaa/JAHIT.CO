@extends('layouts.app')
@section('title','Ukuran badan')
@section('heading','Ukuran badan')
@section('content')
<div class="page-narrow">
    <p><a class="back-link" href="{{ route('tracking.show', $order->order_id) }}">Kembali ke pesanan</a></p>
    <section class="detail-card customer-measurements">
        <header class="measurement-heading">
            <span class="eyebrow">PESANAN {{ $order->o_orderNumber }}</span>
            <h2>Ukuran badan anda</h2>
            <p class="muted">{{ $order->sr_serviceName }}</p>
        </header>
        @if($measurement)
            <div class="measurement-label"><strong>Rekod ukuran</strong><span>Unit {{ $measurement->m_unit }}</span></div>
            <dl>
                @foreach($fields as [$column, $label])
                    <div><dt>{{ $label }}</dt><dd>{{ $measurement->$column !== null ? $measurement->$column : 'Belum diisi' }} @if($measurement->$column !== null)<small>{{ $measurement->m_unit }}</small>@endif</dd></div>
                @endforeach
            </dl>
            @if($measurement->m_updatedAt)
                <p class="hint">Dikemas kini {{ \Illuminate\Support\Carbon::parse($measurement->m_updatedAt)->format('d M Y, g:i A') }}</p>
            @endif
            @unless(in_array($order->o_status, ['completed', 'cancelled'], true))
                <div class="measurement-help">
                    <strong>Ada ukuran yang kurang tepat?</strong>
                    <p>Nyatakan ukuran dan pembetulan yang diperlukan kepada tukang jahit.</p>
                    <a class="btn btn-outline" href="{{ route('bookings.messages', ['id' => $order->booking_id, 'topic' => 'measurement']) }}">Minta pembetulan →</a>
                </div>
            @endunless
        @else
            <p class="muted">Tukang jahit belum merekodkan ukuran untuk pesanan ini.</p>
        @endif
    </section>
</div>
<style>
    .customer-measurements { padding:clamp(20px,4vw,36px); }
    .measurement-heading { border-bottom:1px solid var(--line); padding-bottom:20px; margin-bottom:22px; }
    .measurement-heading h2 { margin:5px 0 4px; }
    .measurement-heading p { margin:0; }
    .measurement-label { display:flex; align-items:center; justify-content:space-between; gap:12px; }
    .measurement-label span { background:var(--bg); color:var(--muted); border-radius:999px; padding:5px 10px; font-size:12px; }
    .customer-measurements dl { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:0 24px; margin:12px 0; border-top:1px solid var(--line); }
    .customer-measurements dl > div { display:flex; align-items:center; justify-content:space-between; gap:10px; border-bottom:1px solid var(--line); padding:14px 0; min-width:0; }
    .customer-measurements dt { color:var(--muted); font-size:14px; letter-spacing:normal; }
    .customer-measurements dd { margin:0; font-weight:600; color:var(--ink); text-align:right; }
    .customer-measurements dd small { color:var(--muted); font-size:12px; font-weight:400; }
    .measurement-help { margin-top:22px; padding:18px 20px; background:#f1f6f0; border:1px solid #d6e2d8; border-radius:14px; }
    .measurement-help p { color:var(--muted); margin:5px 0 12px; font-size:14px; }
    @media(max-width:480px) { .customer-measurements dl { grid-template-columns:1fr; } }
</style>
@endsection
