@extends('layouts.app')
@section('title','Cara ambil order')
@section('heading','Cara ambil order')
@section('content')

<style>
[hidden] { display: none !important; }
.cl-opts { display: grid; gap: 10px; margin-bottom: 8px; }
.cl-opt { display: flex; align-items: flex-start; gap: 12px; padding: 14px 16px; border: 1px solid #e7e4de; border-radius: 12px; cursor: pointer; background: #fff; }
.cl-opt:has(input:checked) { border-color: #1c1c1c; background: #faf8f4; }
.cl-opt small { display: block; color: #8a857c; }
.form-card .cl-opt { display: flex; align-items: center; gap: 14px; padding: 16px 18px; border: 1px solid var(--line); background: var(--paper); border-radius: 14px; }
.form-card .cl-opt input[type="radio"] { appearance: auto; width: 18px; height: 18px; flex: 0 0 18px; padding: 0; margin: 0; accent-color: var(--ink); }
.form-card .cl-opt:has(input:checked) { border-color: #52745f; background: #f0f5ef; }
.form-card .cl-opt:focus-within { outline: 2px solid #52745f; outline-offset: 2px; }
.form-card .cl-opt:hover { border-color: #82978a; }
.cl-opt small { margin-top: 3px; }
.cl-day { margin: 14px 0 6px; font-weight: 600; font-size: 14px; }
.cl-times { display: flex; flex-wrap: wrap; gap: 8px; }
.cl-time { padding: 8px 14px; border: 1px solid #d9d5cc; border-radius: 999px; cursor: pointer; font-size: 14px; background: #fff; }
.cl-time:has(input:checked) { background: #1c1c1c; color: #fff; border-color: #1c1c1c; }
.cl-time input { position: absolute; opacity: 0; pointer-events: none; }
.cl-note { padding: 12px 16px; border-radius: 12px; background: #f4f2ee; color: #5b574f; font-size: 14px; margin-top: 12px; }
</style>

<div class="page-narrow">
<p><a class="back-link" href="{{ route('tracking.show', $order->order_id) }}">Kembali ke pesanan</a></p>
@include('partials.flash')

<form method="POST" action="{{ route('collection.store', $order->order_id) }}" class="form-card">
    @csrf
    <span class="eyebrow">PESANAN {{ $order->o_orderNumber }}</span>
    <h2>Cara ambil order</h2>
    <p class="muted">Pesanan anda sudah siap dan dibayar penuh. Bagaimana anda mahu mengambilnya?</p>

    <div class="cl-opts">
        <label class="cl-opt">
            <input type="radio" name="method" value="self_pickup" @checked(old('method') === 'self_pickup')>
            <span><b>Ambil sendiri</b><small>Pilih tarikh dan slot masa di kedai</small></span>
        </label>
        <label class="cl-opt">
            <input type="radio" name="method" value="post" @checked(old('method') === 'post')>
            <span><b>Pos</b><small>Pilih alamat. Tukang jahit akan menetapkan kos pos untuk anda bayar.</small></span>
        </label>
    </div>
    @error('method')<span class="field-error">{{ $message }}</span>@enderror

    <div id="secSlot" hidden>
        <h4>Pilih tarikh &amp; slot masa</h4>
        @if($days->isEmpty())
            <div class="cl-note">Belum ada slot kosong. Sila cuba lagi kemudian atau hubungi kedai.</div>
        @else
            @foreach($days as $date => $slots)
                <div class="cl-day">{{ \Illuminate\Support\Carbon::parse($date)->locale('ms')->translatedFormat('l, j F Y') }}</div>
                <div class="cl-times">
                    @foreach($slots as $s)
                        <label class="cl-time">
                            <input type="radio" name="slot_id" value="{{ $s->slot_id }}" @checked(old('slot_id') == $s->slot_id)>
                            {{ substr($s->s_startTime, 0, 5) }} – {{ substr($s->s_endTime, 0, 5) }}
                        </label>
                    @endforeach
                </div>
            @endforeach
        @endif
        @error('slot_id')<span class="field-error">{{ $message }}</span>@enderror
    </div>

    <div id="secPost" hidden>
        <h4>Alamat penghantaran</h4>
        @if($addresses->isEmpty())
            <div class="cl-note">Anda belum ada alamat. <a href="{{ route('profile.address.create') }}">Tambah alamat</a> kemudian kembali ke sini.</div>
        @else
            <div class="cl-opts">
                @foreach($addresses as $a)
                    <label class="cl-opt">
                        <input type="radio" name="address_id" value="{{ $a->address_id }}" @checked(old('address_id', $a->ad_isDefault ? $a->address_id : null) == $a->address_id)>
                        <span>
                            <b>{{ $a->ad_label ?: $a->ad_recipientName }}</b>
                            <small>{{ $a->ad_recipientName }} · {{ $a->ad_phone }}</small>
                            <small>{{ $a->ad_line1 }}{{ $a->ad_line2 ? ', '.$a->ad_line2 : '' }}, {{ $a->ad_postcode }} {{ $a->ad_city }}, {{ $a->ad_state }}</small>
                        </span>
                    </label>
                @endforeach
            </div>
        @endif
        @error('address_id')<span class="field-error">{{ $message }}</span>@enderror
    </div>

    <button class="btn btn-dark" id="submitBtn" disabled>Simpan pilihan <span>→</span></button>
</form>
</div>

<script>
(function () {
    function sync() {
        var m = document.querySelector('input[name="method"]:checked');
        var v = m ? m.value : null;
        document.getElementById('secSlot').hidden = v !== 'self_pickup';
        document.getElementById('secPost').hidden = v !== 'post';
        document.getElementById('submitBtn').disabled = !v;
    }
    document.querySelectorAll('input[name="method"]').forEach(function (r) { r.addEventListener('change', sync); });
    sync();
})();
</script>
@endsection
