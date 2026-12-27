@extends('layouts.app')
@section('title','Pilihan kain')
@section('heading','Pilihan kain')
@section('content')

<style>
[hidden] { display: none !important; }
.fb-group { margin: 26px 0 0; }
.fb-group h4 { margin: 0; font: 600 16px var(--font-body); color: var(--ink); }
.fb-opts { display: grid; gap: 10px; margin-top: 12px; }
.form-card .fb-opt { position:relative; display:flex; align-items:center; gap:14px; width:100%; padding:15px 16px; border:1px solid var(--line); border-radius:14px; cursor:pointer; background:var(--paper); transition:border-color .16s,background .16s,box-shadow .16s,transform .16s; }
.form-card .fb-opt:hover { border-color:#c9b28f; transform:translateY(-1px); }
.form-card .fb-opt:has(input:checked) { border-color:var(--accent); background:#fbf7f0; box-shadow:0 0 0 3px rgba(166,106,50,.10); }
.form-card .fb-opt input[type=radio] { flex:0 0 18px; width:18px; height:18px; margin:0; padding:0; accent-color:var(--accent); background:transparent; }
.fb-copy { display:grid; gap:3px; }
.fb-opt b { display:block; font-size:14px; }
.fb-opt small { color:var(--muted); font-size:12px; font-weight:400; line-height:1.45; }
.fb-group-heading { display:flex; justify-content:space-between; align-items:baseline; gap:12px; margin-bottom:10px; }
.fb-group-heading small { color:var(--muted); font-size:11px; }
.fb-day { margin:16px 0 8px; color:var(--muted); font-weight:700; font-size:11px; letter-spacing:.06em; text-transform:uppercase; }
.fb-times { display:flex; flex-wrap:wrap; gap:8px; }
.fb-time { position:relative; padding:9px 14px; border:1px solid var(--line); border-radius:10px; cursor:pointer; font-size:13px; font-weight:600; background:var(--paper); transition:all .15s; }
.fb-time:has(input:checked) { background:var(--ink); color:#fff; border-color:var(--ink); }
.fb-time input { position:absolute; width:1px!important; height:1px!important; padding:0!important; margin:-1px!important; overflow:hidden; clip:rect(0,0,0,0); white-space:nowrap; clip-path:inset(50%); }
.fb-time:focus-within { outline:2px solid var(--accent); outline-offset:2px; }
.fb-note { padding:13px 15px; border-radius:12px; background:#f7f3eb; color:#5b574f; font-size:13px; margin-top:12px; }
.fb-intro { padding-bottom:18px; border-bottom:1px solid var(--line); }
.fb-intro .eyebrow { display:inline-flex; align-items:center; padding:6px 10px; border-radius:999px; background:var(--accent-soft); font-size:10px; }
.fb-intro h2 { margin:12px 0 5px; font-size:32px; }
.fb-intro p { margin:0; max-width:60ch; font-size:14px; line-height:1.55; }
.fb-submit-row { display:flex; align-items:center; gap:14px; flex-wrap:wrap; margin-top:24px; padding-top:18px; border-top:1px solid var(--line); }
.fb-submit-row .btn { min-width:220px; }
.fb-submit-hint { color:var(--muted); font-size:12px; }
@media(max-width:600px) { .fb-intro h2 { font-size:27px; }.form-card .fb-opt { padding:13px; }.fb-submit-row .btn { width:100%; } }
</style>

<div class="page-narrow fabric-page">
@include('partials.flash')

<form method="POST" action="{{ route('fabric.store', $order->order_id) }}" class="form-card fabric-form" id="fabricForm">
    @csrf

    <header class="fb-intro">
        <span class="eyebrow">PESANAN {{ $order->o_orderNumber }}</span>
        <h2>Pilihan kain</h2>
        <p class="muted">Pilih cara anda menyediakan kain untuk jahitan ini. Kain perlu sampai dalam <strong>{{ $shop->sp_fabricWaitDays }} hari</strong> supaya pesanan kekal aktif.</p>
    </header>

    {{-- 1. FABRIC --}}
    <div class="fb-group">
        <div class="fb-group-heading"><h4>1. Cara menyediakan kain</h4><small>Pilih satu pilihan</small></div>
        <div class="fb-opts">
            <label class="fb-opt">
                <input type="radio" name="fabric_option" value="tailor_fabric" @checked(old('fabric_option') === 'tailor_fabric')>
                <span class="fb-copy"><b>Kain daripada tukang jahit</b><small>Pilih kain yang disediakan oleh kedai.</small></span>
            </label>
            <label class="fb-opt">
                <input type="radio" name="fabric_option" value="self_bring" @checked(old('fabric_option') === 'self_bring')>
                <span class="fb-copy"><b>Hantar sendiri</b><small>Bawa kain anda ke kedai pada slot masa yang dipilih.</small></span>
            </label>
            <label class="fb-opt">
                <input type="radio" name="fabric_option" value="post" @checked(old('fabric_option') === 'post')>
                <span class="fb-copy"><b>Hantar melalui pos</b><small>Pos kain bersama baju contoh.</small></span>
            </label>
        </div>
        @error('fabric_option')<span class="field-error">{{ $message }}</span>@enderror
    </div>

    {{-- 2. HANDOVER (kain tukang jahit only) --}}
    <div class="fb-group" id="sec-handover" hidden>
        <div class="fb-group-heading"><h4>2. Cara berurusan</h4><small>Pilih satu pilihan</small></div>
        <div class="fb-opts">
            <label class="fb-opt">
                <input type="radio" name="handover" value="slot" @checked(old('handover') === 'slot')>
                <span><b>Datang ke kedai</b><small>Pilih slot masa</small></span>
            </label>
            <label class="fb-opt">
                <input type="radio" name="handover" value="post" @checked(old('handover') === 'post')>
                <span><b>Pos</b><small>Hantar baju contoh melalui pos, masukkan nombor tracking</small></span>
            </label>
        </div>
        @error('handover')<span class="field-error">{{ $message }}</span>@enderror
    </div>

    {{-- 3. MEASUREMENT (not needed when posting: sample garment is required) --}}
    <div class="fb-group" id="sec-measure" hidden>
        <div class="fb-group-heading"><h4>3. Kaedah ukuran</h4><small>Pilih satu pilihan</small></div>
        <div class="fb-opts">
            <label class="fb-opt">
                <input type="radio" name="measurement_type" value="visit_shop" @checked(old('measurement_type') === 'visit_shop')>
                <span><b>Pergi kedai untuk ambil ukuran</b><small>Tukang jahit ukur anda pada slot masa</small></span>
            </label>
            <label class="fb-opt">
                <input type="radio" name="measurement_type" value="sample_garment" @checked(old('measurement_type') === 'sample_garment')>
                <span><b>Guna baju contoh</b><small>Bawa baju yang muat dengan anda semasa datang</small></span>
            </label>
        </div>
        @error('measurement_type')<span class="field-error">{{ $message }}</span>@enderror
    </div>

    {{-- SLOT --}}
    <div class="fb-group" id="sec-slot" hidden>
        <div class="fb-group-heading"><h4>Pilih slot masa</h4><small>Waktu Malaysia</small></div>
        @if($days->isEmpty())
            <div class="fb-note">Belum ada slot kosong. Sila cuba lagi kemudian atau hubungi kedai.</div>
        @else
            @foreach($days as $date => $slots)
                <div class="fb-day">{{ \Illuminate\Support\Carbon::parse($date)->locale('ms')->translatedFormat('l, j F Y') }}</div>
                <div class="fb-times">
                    @foreach($slots as $s)
                        <label class="fb-time">
                            <input type="radio" name="slot_id" value="{{ $s->slot_id }}" @checked(old('slot_id') == $s->slot_id)>
                            {{ substr($s->s_startTime, 0, 5) }} – {{ substr($s->s_endTime, 0, 5) }}
                        </label>
                    @endforeach
                </div>
            @endforeach
        @endif
        @error('slot_id')<span class="field-error">{{ $message }}</span>@enderror
    </div>

    {{-- POST --}}
    <div class="fb-group" id="sec-post" hidden>
        <div class="fb-group-heading"><h4>Maklumat penghantaran</h4><small>Isi butiran bungkusan</small></div>
        <div class="form-grid">
            <div class="form-row">
                <label>Nama kurier
                    <input name="courier_name" value="{{ old('courier_name') }}" placeholder="cth: J&T, Pos Laju">
                </label>
                <label>Nombor tracking
                    <input name="tracking_number" value="{{ old('tracking_number') }}">
                    @error('tracking_number')<span class="field-error">{{ $message }}</span>@enderror
                </label>
            </div>
            <label class="check">
                <input type="checkbox" name="sample_sent" value="1" @checked(old('sample_sent'))>
                <span id="postNote">Baju contoh dihantar bersama.</span>
            </label>
            @error('sample_sent')<span class="field-error">{{ $message }}</span>@enderror
        </div>
    </div>

    <div class="fb-submit-row">
        <button class="btn btn-dark" id="submitBtn" disabled>Simpan pilihan kain <span>→</span></button>
        <span class="fb-submit-hint" id="submitHint">Pilih cara menyediakan kain untuk teruskan.</span>
    </div>
</form>
</div>

<script>
(function () {
    function val(name) {
        var el = document.querySelector('input[name="' + name + '"]:checked');
        return el ? el.value : null;
    }
    function show(id, on) { document.getElementById(id).hidden = !on; }

    function sync() {
        var opt = val('fabric_option');
        var handover = opt === 'post' ? 'post' : (opt === 'self_bring' ? 'slot' : val('handover'));

        show('sec-handover', opt === 'tailor_fabric');
        show('sec-slot',     handover === 'slot');
        show('sec-post',     handover === 'post');
        show('sec-measure',  !!handover && handover !== 'post');

        document.getElementById('postNote').textContent = opt === 'post'
            ? 'Baju contoh dihantar dalam bungkusan yang sama dengan kain.'
            : 'Baju contoh sudah dihantar. Kain tidak perlu dihantar.';

        var submit = document.getElementById('submitBtn');
        submit.disabled = !opt;
        document.getElementById('submitHint').textContent = opt
            ? 'Semak pilihan sebelum menghantar.'
            : 'Pilih cara menyediakan kain untuk teruskan.';
    }

    document.querySelectorAll('input[name="fabric_option"], input[name="handover"]').forEach(function (r) {
        r.addEventListener('change', sync);
    });
    sync();
})();
</script>
@endsection
