@extends('layouts.app')
@section('title','Kemaskini profil')
@section('heading','Profil')
@section('content')
<div class="page-narrow">

<p><a class="back-link" href="{{ route('profile.show') }}">Kembali ke profil</a></p>

{{-- ============ DETAILS ============ --}}
<form method="POST" action="{{ route('profile.account') }}" class="form-card">
    @csrf @method('PUT')
    <span class="eyebrow">AKAUN</span>
    <h2>Maklumat peribadi</h2>

    <div class="form-grid">
        <label>E-mel (log masuk)
            <input value="{{ $user->u_email }}" disabled>
        </label>
        <div class="form-row">
            <label>Nama penuh
                <input name="name" value="{{ old('name', $user->u_name) }}" required>
                @error('name')<span class="field-error">{{ $message }}</span>@enderror
            </label>
            <label>Telefon
                <input name="phone" value="{{ old('phone', $user->u_phone) }}" required>
                @error('phone')<span class="field-error">{{ $message }}</span>@enderror
            </label>
        </div>
    </div>
    <button class="btn btn-dark">Simpan</button>
</form>

{{-- ============ ADDRESSES ============ --}}
<div class="form-card">
    <span class="eyebrow">ALAMAT</span>
    <h2>Buku alamat</h2>
    <p class="muted">Pilih salah satu alamat ini apabila memilih penghantaran pos untuk pesanan siap. Maksimum {{ $max }} alamat.</p>

    @if($addresses->isEmpty())
        <div class="empty-state compact">Belum ada alamat tersimpan.</div>
    @else
        <div class="address-list">
            @foreach($addresses as $a)
                @include('profile.customer.address-card', ['a' => $a, 'actions' => true])
            @endforeach
        </div>
    @endif

    @if($addresses->count() < $max)
        <a class="btn btn-outline" href="{{ route('profile.address.create') }}">＋ Tambah alamat</a>
    @endif
</div>

{{-- ============ PASSWORD ============ --}}
<form method="POST" action="{{ route('profile.password') }}" class="form-card">
    @csrf @method('PUT')
    <span class="eyebrow">KESELAMATAN</span>
    <h2>Tukar kata laluan</h2>

    <div class="form-grid">
        <label>Kata laluan semasa
            <input type="password" name="current_password" required>
            @error('current_password')<span class="field-error">{{ $message }}</span>@enderror
        </label>
        <div class="form-row">
            <label>Kata laluan baharu
                <input type="password" name="password" minlength="8" required>
                @error('password')<span class="field-error">{{ $message }}</span>@enderror
            </label>
            <label>Sahkan kata laluan
                <input type="password" name="password_confirmation" required>
            </label>
        </div>
    </div>
    <button class="btn btn-outline">Tukar kata laluan</button>
</form>

</div>
@endsection
