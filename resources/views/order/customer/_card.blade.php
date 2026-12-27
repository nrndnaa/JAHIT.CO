{{-- Customer: pay balance -> choose collection -> postage -> sahkan penerimaan.
     Uses the tk-* classes already defined in order/customer/show.blade.php.
     Needs: $order, $payments, $collection, $pickupSlot --}}
@php
use Illuminate\Support\Carbon;
$postagePaid    = $payments->where('p_splitType', 'postage')->where('p_status', 'confirmed')->isNotEmpty();
$postagePending = $payments->where('p_splitType', 'postage')->where('p_status', 'pending')->isNotEmpty();
$anyPending     = $payments->where('p_status', 'pending')->isNotEmpty();
$balance        = round((float) $order->o_totalPrice - (float) $order->o_amountPaid, 2);
@endphp

{{-- Siap: pay balance first, then choose collection method --}}
@if($order->o_status === 'finished')
<section class="tk-card">
    <h3>Pesanan anda sudah siap</h3>
    @if($order->o_paymentStatus !== 'fully_paid')
        <p class="muted" style="padding:12px 0 0;margin:0">Sila jelaskan baki RM{{ number_format($balance, 2) }} dahulu sebelum memilih cara ambil order.</p>
        @if($anyPending)
            <p class="muted" style="padding:8px 0 0;margin:0">Pembayaran anda sedang disemak oleh tukang jahit.</p>
        @else
            <p style="margin:14px 0 6px"><a class="btn btn-dark" href="{{ route('pay.create', $order->order_id) }}">Bayar baki <span>→</span></a></p>
        @endif
    @else
        <p class="muted" style="padding:12px 0 0;margin:0">Pembayaran lengkap. Sila pilih cara anda mahu mengambil pesanan.</p>
        <p style="margin:14px 0 6px"><a class="btn btn-dark" href="{{ route('collection.create', $order->order_id) }}">Pilih cara ambil order <span>→</span></a></p>
    @endif
</section>
@endif

{{-- Ambil order: details, postage payment, sahkan penerimaan --}}
@if($collection)
<section class="tk-card">
    <h3>Ambil order</h3>
    <dl class="tk-list">
        <div class="tk-row"><dt>Cara ambil</dt><dd>{{ $collection->oc_method === 'post' ? 'Pos' : 'Ambil sendiri' }}</dd></div>

        @if($collection->oc_method === 'self_pickup' && $pickupSlot)
            <div class="tk-row"><dt>Tarikh &amp; masa</dt>
                <dd>{{ Carbon::parse($pickupSlot->s_slotDate)->locale('ms')->translatedFormat('l, j F Y') }}, {{ substr($pickupSlot->s_startTime, 0, 5) }} – {{ substr($pickupSlot->s_endTime, 0, 5) }}</dd></div>
        @endif

        @if($collection->oc_method === 'post')
            <div class="tk-row"><dt>Alamat</dt><dd>{{ $collection->oc_recipientName }}, {{ $collection->oc_shippingAddress }}</dd></div>
            <div class="tk-row"><dt>Kos pos</dt>
                <dd>@if($collection->oc_postageFee === null) Menunggu tukang jahit menetapkan kos
                    @else RM{{ number_format($collection->oc_postageFee, 2) }}
                        <span class="tk-pill {{ $postagePaid ? 'ok' : 'warn' }}">{{ $postagePaid ? 'Dibayar' : ($postagePending ? 'Sedang disemak' : 'Belum dibayar') }}</span>
                    @endif</dd></div>
            @if($collection->oc_trackingNum)
                <div class="tk-row"><dt>Tracking</dt><dd>{{ $collection->oc_courierName ? $collection->oc_courierName.' · ' : '' }}{{ $collection->oc_trackingNum }}</dd></div>
            @else
                @if($postagePaid)
                    <div class="tk-row"><dt>Tracking</dt><dd>Menunggu tukang jahit pos pesanan</dd></div>
                @endif
            @endif
        @endif

        @if($collection->oc_confirmedAt)
            <div class="tk-row"><dt>Diterima</dt><dd>{{ Carbon::parse($collection->oc_confirmedAt)->format('d M Y, h:i A') }}</dd></div>
        @endif
    </dl>

    {{-- pay postage --}}
    @if($order->o_status === 'awaiting_collection' && $collection->oc_method === 'post'
        && $collection->oc_postageFee !== null && !$postagePaid)
        @if($postagePending)
            <p class="muted" style="margin:12px 0 6px">Pembayaran kos pos sedang disemak oleh tukang jahit.</p>
        @else
            <p style="margin:12px 0 6px"><a class="btn btn-dark" href="{{ route('pay.create', $order->order_id) }}">
                Bayar kos pos RM{{ number_format($collection->oc_postageFee, 2) }} <span>→</span>
            </a></p>
        @endif
    @endif

    {{-- sahkan penerimaan: self pickup anytime, post only after tracking is set --}}
    @if($order->o_status === 'awaiting_collection'
        && ($collection->oc_method === 'self_pickup' || $collection->oc_trackingNum))
        <form method="POST" action="{{ route('collection.confirm', $order->order_id) }}" style="margin:12px 0 6px"
              data-confirm="Sahkan anda sudah menerima pesanan ini?">
            @csrf
            <button class="btn btn-dark">Sahkan penerimaan <span>→</span></button>
        </form>
    @endif
</section>
@endif
