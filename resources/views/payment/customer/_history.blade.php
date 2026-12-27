@php
$hasPending = $payments->contains('p_status', 'pending');

$canPay = in_array($order->o_status, ['fabric_received', 'in_progress', 'finished', 'awaiting_collection'], true)
    && !$hasPending
    && $order->o_paymentStatus !== 'fully_paid';

$pStatus  = ['pending' => ['Menunggu semakan', 'warn'], 'confirmed' => ['Diterima', 'ok'], 'rejected' => ['Ditolak', 'bad']];
$splitLbl = ['deposit' => 'Deposit', 'balance' => 'Baki', 'full' => 'Bayaran penuh', 'postage' => 'Kos pos'];
@endphp

<section class="tk-card">
    <h3>Pembayaran</h3>

    @if($payments->isEmpty())
        <div class="tk-empty">Belum ada pembayaran.</div>
    @else
        <dl class="tk-list">
            @foreach($payments as $p)
                @php [$pt, $pc] = $pStatus[$p->p_status]; @endphp
                <div class="tk-row">
                    <dt>{{ $splitLbl[$p->p_splitType] ?? ucfirst($p->p_splitType) }} · {{ $p->p_paymentMethod === 'qr' ? 'QR' : 'Tunai' }}</dt>
                    <dd>
                        RM{{ number_format($p->p_amountPaid, 2) }}
                        <span class="tk-pill {{ $pc }}">{{ $pt }}</span>
                        <br><small class="muted">{{ \Illuminate\Support\Carbon::parse($p->p_paidAt)->format('d M Y, h:i A') }}</small>
                        @if($p->p_status === 'rejected' && $p->p_rejectReason)
                            <br><small class="muted">Sebab: {{ $p->p_rejectReason }}</small>
                        @endif
                    </dd>
                </div>
            @endforeach
        </dl>
    @endif

    @if($hasPending)
        <p class="muted" style="margin-top:12px">Pembayaran anda sedang disemak oleh tukang jahit.</p>
    @endif

    @if($canPay)
        <p style="margin:12px 0 4px">
            <a class="btn btn-dark" href="{{ route('pay.create', $order->order_id) }}">
                {{ $order->o_paymentStatus === 'deposit_paid' ? 'Bayar baki' : 'Mulakan pembayaran' }} <span>→</span>
            </a>
        </p>
    @endif
</section>
