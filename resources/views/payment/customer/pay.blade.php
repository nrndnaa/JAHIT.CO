@extends('layouts.app')
@section('title','Pembayaran')
@section('heading','Pembayaran')
@section('content')

<style>
[hidden] { display: none !important; }
.py-opts { display: grid; gap: 10px; margin-bottom: 8px; }
.py-opt { display: flex; align-items: center; gap: 12px; padding: 14px 16px; border: 1px solid #e7e4de; border-radius: 12px; cursor: pointer; background: #fff; }
.py-opt:has(input:checked) { border-color: #1c1c1c; background: #faf8f4; }
.py-opt b { flex: 1; }
.form-card .py-opt { display: flex; align-items: center; gap: 12px; padding: 16px; border: 1px solid var(--line); border-radius: 14px; background: var(--paper); cursor: pointer; transition: border-color .18s, background .18s; }
.form-card .py-opt input[type="radio"] { appearance: auto; width: 18px; height: 18px; flex: 0 0 18px; margin: 0; padding: 0; accent-color: var(--ink); }
.form-card .py-opt:has(input:checked) { border-color: #52745f; background: #f0f5ef; }
.form-card .py-opt:hover { border-color: #82978a; }
.form-card .py-opt:focus-within { outline: 2px solid #52745f; outline-offset: 2px; }
.py-opt .py-copy { display: grid; gap: 3px; flex: 1; min-width: 0; }
.py-opt .py-amount { font-weight: 600; white-space: nowrap; }
.form-card .py-opts { grid-template-columns: repeat(2, minmax(0, 1fr)); }
@media (max-width: 640px) { .form-card .py-opts { grid-template-columns: 1fr; } }
.py-qr { text-align: center; padding: 18px; border: 1px solid #e7e4de; border-radius: 14px; margin: 14px 0; }
.py-qr img { max-width: 240px; width: 100%; }
.py-bank { color: #5b574f; margin-top: 8px; }
</style>

<div class="page-narrow">
<p><a class="back-link" href="{{ route('tracking.show', $order->order_id) }}">Kembali ke pesanan</a></p>

@include('partials.flash')

<form method="POST" action="{{ route('pay.store', $order->order_id) }}" enctype="multipart/form-data" class="form-card">
    @csrf
    <span class="eyebrow">PESANAN {{ $order->o_orderNumber }}</span>
    <h2>Mulakan pembayaran</h2>
    <p class="muted">
        Jumlah harga RM{{ number_format($order->o_totalPrice, 2) }}
        @if($order->o_amountPaid > 0) · Telah dibayar RM{{ number_format($order->o_amountPaid, 2) }} @endif
    </p>

    <h4>1. Jenis bayaran</h4>
    <div class="py-opts">
        @foreach($choices as $key => [$label, $amount])
            <label class="py-opt">
                <input type="radio" name="split" value="{{ $key }}" @checked(old('split', count($choices) === 1 ? $key : null) === $key)>
                <span class="py-copy"><b>{{ $label }}</b></span><span class="py-amount">RM{{ number_format($amount, 2) }}</span>
            </label>
        @endforeach
    </div>
    @error('split')<span class="field-error">{{ $message }}</span>@enderror

    <h4>2. Kaedah bayaran</h4>
    <div class="py-opts">
        @if(in_array('cash', $methods))
            <label class="py-opt">
                <input type="radio" name="method" value="cash" @checked(old('method', count($methods) === 1 ? $methods[0] : null) === 'cash')>
                <span class="py-copy"><b>Tunai</b><small class="muted">Bayar terus kepada tukang jahit</small></span>
            </label>
        @endif
        @if(in_array('qr', $methods))
            <label class="py-opt">
                <input type="radio" name="method" value="qr" @checked(old('method', count($methods) === 1 ? $methods[0] : null) === 'qr')>
                <span class="py-copy"><b>QR</b><small class="muted">Imbas QR dan muat naik resit</small></span>
            </label>
        @endif
    </div>
    @error('method')<span class="field-error">{{ $message }}</span>@enderror

    <div id="qrBox" hidden>
        <div class="py-qr">
            @if($shop->sp_qrImage)
                <img src="{{ asset('storage/'.$shop->sp_qrImage) }}" alt="Kod QR kedai">
            @else
                <p class="muted">Kod QR belum dimuat naik oleh kedai.</p>
            @endif
            @if($shop->sp_bankName || $shop->sp_bankAccount)
                <p class="py-bank">{{ $shop->sp_bankName }} · <b>{{ $shop->sp_bankAccount }}</b></p>
            @endif
        </div>
        <label>Muat naik resit pembayaran
            <input type="file" name="receipt" accept="image/*">
            @error('receipt')<span class="field-error">{{ $message }}</span>@enderror
        </label>
    </div>

    <button class="btn btn-dark">Hantar pembayaran <span>→</span></button>
</form>
</div>

<script>
(function () {
    var box = document.getElementById('qrBox');
    function sync() {
        var m = document.querySelector('input[name="method"]:checked');
        box.hidden = !(m && m.value === 'qr');
    }
    document.querySelectorAll('input[name="method"]').forEach(function (r) { r.addEventListener('change', sync); });
    sync();
})();
</script>
@endsection
