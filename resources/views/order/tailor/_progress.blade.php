@php
use Illuminate\Support\Carbon;
$postagePaid    = $payments->where('p_splitType', 'postage')->where('p_status', 'confirmed')->isNotEmpty();
$postagePending = $payments->where('p_splitType', 'postage')->where('p_status', 'pending')->isNotEmpty();
$balance        = round((float) $order->o_totalPrice - (float) $order->o_amountPaid, 2);
$measureUrl     = route('tailor.measurements.edit', ['orderId' => $order->order_id, 'back' => url()->current()]);
@endphp

@if($order->o_status === 'in_progress')
<section class="to-card progress-card">
    <h3>Jangkaan siap
        @if($order->o_isDelayed) <span class="to-pill warn">Dilewatkan {{ $order->o_delayCount }}×</span>@endif
    </h3>
    <dl class="to-list">
        @if($order->o_originalCompletion)
            <div class="to-row"><dt>Tarikh asal</dt><dd>{{ Carbon::parse($order->o_originalCompletion)->format('d M Y') }}</dd></div>
        @endif
        <div class="to-row"><dt>Jangkaan semasa</dt><dd>{{ $order->o_expectedCompletion ? Carbon::parse($order->o_expectedCompletion)->format('d M Y') : 'Belum ditetapkan' }}</dd></div>
        <div class="to-row"><dt>Ukuran pelanggan</dt>
            <dd>{{ $measured ? 'Sudah direkodkan' : 'Belum diisi' }}
                <span class="to-pill {{ $measured ? 'ok' : 'warn' }}">{{ $measured ? 'Lengkap' : 'Perlu diisi' }}</span></dd></div>
    </dl>

    <form class="progress-date-form" method="POST" action="{{ route('tailor.orders.expected', $order->order_id) }}">
        @csrf
        <div class="form-row">
            <label>{{ $order->o_expectedCompletion ? 'Kemas kini tarikh siap' : 'Tetapkan tarikh siap' }}
                <input type="date" name="expected_date" min="{{ now()->toDateString() }}" value="{{ old('expected_date', $order->o_expectedCompletion) }}" required>
                @error('expected_date')<span class="field-error">{{ $message }}</span>@enderror
            </label>
            <label>Sebab (jika lewat)
                <input name="reason" maxlength="200" placeholder="cth: Tempahan banyak">
            </label>
        </div>
        <span class="hint">Tarikh yang lebih lewat akan ditanda "Lewat" kepada pelanggan.</span>
        <div class="progress-date-actions"><button class="btn btn-outline">Simpan tarikh</button></div>
    </form>

    <div class="progress-finish">
        <div class="progress-finish-copy">
            <strong>Siapkan pesanan</strong>
            <p>{{ $measured ? 'Ukuran telah direkodkan. Pesanan boleh ditandakan siap.' : 'Lengkapkan ukuran pelanggan untuk mengaktifkan butang Order siap.' }}</p>
        </div>
        <div class="progress-finish-actions">
            <a class="btn btn-outline" href="{{ $measureUrl }}">{{ $measured ? 'Lihat ukuran' : 'Isi ukuran' }}</a>
            <form method="POST" action="{{ route('tailor.orders.finish', $order->order_id) }}"
              data-confirm="Tandakan pesanan ini siap?">
                @csrf
                <button class="btn btn-dark" @disabled(!$measured) @if(!$measured) title="Rekodkan ukuran dahulu" @endif>Order siap <span>→</span></button>
            </form>
        </div>
    </div>
</section>
<style>
    .progress-card .progress-date-form { margin: 16px 0 0; padding: 16px 0; border-top: 1px solid var(--line,#e7e4de); }
    .progress-date-form .form-row { align-items: start; }
    .progress-date-form .hint { display: block; margin-top: 7px; }
    .progress-date-actions { margin-top: 12px; }
    .progress-finish { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 18px; padding: 20px; margin: 16px 0 8px; border: 1px solid #d9e3da; border-radius: 14px; background: #f2f6f1; }
    .progress-finish-copy { flex: 1 1 220px; }
    .progress-finish-copy strong { font-size: 15px; }
    .progress-finish-copy p { margin: 4px 0 0; padding: 0; color: var(--muted,#69756e); font-size: 13px; line-height: 1.5; }
    .progress-finish-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
    .progress-finish-actions form { margin: 0; padding: 0; border: 0; }
    .progress-finish-actions .btn:disabled { cursor: not-allowed; opacity: .65; }
    @media (max-width: 640px) {
        .progress-date-form .form-row { grid-template-columns: 1fr; }
        .progress-finish-actions { width: 100%; }
    }
</style>
@elseif(!in_array($order->o_status, ['awaiting_fabric_choice', 'awaiting_fabric', 'cancelled'], true))
<section class="to-card">
    <h3>Ukuran pelanggan</h3>
    <p class="muted" style="padding-top:12px">
        {{ $measured ? 'Ukuran sudah direkodkan.' : 'Ukuran belum diisi.' }}
        <a href="{{ $measureUrl }}">{{ $order->o_status === 'completed' ? 'Lihat ukuran' : 'Isi / lihat ukuran' }}</a>
    </p>
</section>
@endif

@if($order->o_status === 'finished')
<section class="to-card">
    <h3>Pesanan siap</h3>
    <p class="muted" style="padding-top:12px">
        @if($order->o_paymentStatus !== 'fully_paid')
            Menunggu pelanggan menjelaskan baki RM{{ number_format($balance, 2) }}.
        @else
            Menunggu pelanggan memilih cara ambil order.
        @endif
    </p>
</section>
@endif

@if($collection)
<section class="to-card">
    <h3>Ambil order</h3>
    <dl class="to-list">
        <div class="to-row"><dt>Cara ambil</dt><dd>{{ $collection->oc_method === 'post' ? 'Pos' : 'Ambil sendiri' }}</dd></div>

        @if($collection->oc_method === 'self_pickup' && $pickupSlot)
            <div class="to-row"><dt>Tarikh &amp; masa</dt>
                <dd>{{ Carbon::parse($pickupSlot->s_slotDate)->locale('ms')->translatedFormat('l, j F Y') }}, {{ substr($pickupSlot->s_startTime, 0, 5) }} – {{ substr($pickupSlot->s_endTime, 0, 5) }}</dd></div>
        @endif

        @if($collection->oc_method === 'post')
            <div class="to-row"><dt>Penerima</dt><dd>{{ $collection->oc_recipientName }} · {{ $collection->oc_recipientPhone }}</dd></div>
            <div class="to-row"><dt>Alamat</dt><dd>{{ $collection->oc_shippingAddress }}</dd></div>
            <div class="to-row"><dt>Kos pos</dt>
                <dd>@if($collection->oc_postageFee === null) Belum ditetapkan
                    @else RM{{ number_format($collection->oc_postageFee, 2) }}
                        <span class="to-pill {{ $postagePaid ? 'ok' : 'warn' }}">{{ $postagePaid ? 'Dibayar' : ($postagePending ? 'Perlu disemak' : 'Belum dibayar') }}</span>
                    @endif</dd></div>
            @if($collection->oc_trackingNum)
                <div class="to-row"><dt>Tracking</dt><dd>{{ $collection->oc_courierName ? $collection->oc_courierName.' · ' : '' }}{{ $collection->oc_trackingNum }}</dd></div>
            @endif
        @endif

        @if($collection->oc_confirmedAt)
            <div class="to-row"><dt>Diterima pelanggan</dt><dd>{{ Carbon::parse($collection->oc_confirmedAt)->format('d M Y, h:i A') }}</dd></div>
        @endif
    </dl>

    @if($order->o_status === 'awaiting_collection' && $collection->oc_method === 'post')
        @if(!$postagePaid && !$postagePending)
            <form method="POST" action="{{ route('tailor.collection.postage', $order->order_id) }}" style="margin-top:12px">
                @csrf
                <label>{{ $collection->oc_postageFee === null ? 'Tetapkan kos pos (RM)' : 'Kemas kini kos pos (RM)' }}
                    <input type="number" step="0.01" min="0.01" name="fee" value="{{ old('fee', $collection->oc_postageFee) }}" required>
                    @error('fee')<span class="field-error">{{ $message }}</span>@enderror
                </label>
                <button class="btn btn-outline">Simpan kos pos</button>
            </form>
        @endif

        @if($postagePaid && !$collection->oc_trackingNum)
            <form method="POST" action="{{ route('tailor.collection.tracking', $order->order_id) }}" style="margin-top:12px">
                @csrf
                <div class="form-row">
                    <label>Nama kurier
                        <input name="courier_name" placeholder="cth: J&T, Pos Laju">
                    </label>
                    <label>Nombor tracking
                        <input name="tracking" required>
                        @error('tracking')<span class="field-error">{{ $message }}</span>@enderror
                    </label>
                </div>
                <button class="btn btn-dark">Simpan tracking <span>→</span></button>
            </form>
        @endif
    @endif
</section>
@endif
