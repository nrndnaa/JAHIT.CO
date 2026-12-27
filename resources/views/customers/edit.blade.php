@extends('layouts.app')
@section('title', 'Kemaskini pelanggan')
@section('heading', 'Kemaskini pelanggan')
@section('content')
<div class="page-narrow">
    <a class="back-link" href="{{ route('tailor.customers.show', $customer->user_id) }}">← Kembali ke profil pelanggan</a>
    <section class="detail-card" style="padding:24px;margin-top:18px">
        <span class="eyebrow">MAKLUMAT PELANGGAN</span>
        <h2>Kemaskini nama dan telefon</h2>
        <p class="muted">E-mel akaun tidak boleh diubah dari halaman ini.</p>
        <form method="POST" action="{{ route('tailor.customers.update', $customer->user_id) }}" class="customer-edit-form">
            @csrf
            @method('PUT')
            <label>Nama pelanggan<input name="name" value="{{ old('name', $customer->u_name) }}" required maxlength="120"></label>
            @error('name')<span class="field-error">{{ $message }}</span>@enderror
            <label>E-mel<input value="{{ $customer->u_email }}" disabled></label>
            <label>Nombor telefon<input name="phone" type="tel" value="{{ old('phone', $customer->u_phone) }}" required maxlength="20"></label>
            @error('phone')<span class="field-error">{{ $message }}</span>@enderror
            <div class="customer-edit-actions"><a class="btn btn-quiet" href="{{ route('tailor.customers.show', $customer->user_id) }}">Batal</a><button class="btn btn-dark" type="submit">Simpan perubahan</button></div>
        </form>
    </section>
</div>
<style>
    .customer-edit-form { display:grid; gap:14px; margin-top:20px; }
    .customer-edit-form label { display:grid; gap:6px; font-weight:600; font-size:14px; }
    .customer-edit-form input { padding:12px 14px; border:1px solid var(--line); border-radius:10px; font:inherit; }
    .customer-edit-form input:disabled { background:var(--bg); color:var(--muted); }
    .customer-edit-actions { display:flex; justify-content:flex-end; gap:10px; margin-top:6px; }
    .field-error { color:#a33b32; font-size:13px; }
</style>
@endsection
