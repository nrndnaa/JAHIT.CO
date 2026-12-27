@extends('layouts.app')
@section('title', $address ? 'Ubah alamat' : 'Tambah alamat')
@section('heading', $address ? 'Ubah alamat' : 'Tambah alamat')
@section('content')
<div class="page-narrow">

<p><a class="back-link" href="{{ route('profile.edit') }}">Kembali</a></p>

<form method="POST"
      action="{{ $address ? route('profile.address.update', $address->address_id) : route('profile.address.store') }}"
      class="form-card">
    @csrf
    @if($address) @method('PUT') @endif

    <span class="eyebrow">ALAMAT</span>
    <h2>{{ $address ? 'Ubah alamat' : 'Alamat baharu' }}</h2>

    <div class="form-grid">
        <label>Label (pilihan)
            <input name="label" value="{{ old('label', $address->ad_label ?? '') }}" placeholder="cth: Rumah, Pejabat, Rumah ibu">
            @error('label')<span class="field-error">{{ $message }}</span>@enderror
        </label>

        <div class="form-row">
            <label>Nama penerima
                <input name="recipient_name" value="{{ old('recipient_name', $address->ad_recipientName ?? Auth::user()->u_name) }}" required>
                @error('recipient_name')<span class="field-error">{{ $message }}</span>@enderror
            </label>
            <label>Telefon penerima
                <input name="phone" value="{{ old('phone', $address->ad_phone ?? Auth::user()->u_phone) }}" required>
                @error('phone')<span class="field-error">{{ $message }}</span>@enderror
            </label>
        </div>

        <label>Alamat
            <input name="line1" value="{{ old('line1', $address->ad_line1 ?? '') }}" placeholder="No. rumah, nama jalan" required>
            @error('line1')<span class="field-error">{{ $message }}</span>@enderror
        </label>

        <label>Alamat (baris 2, pilihan)
            <input name="line2" value="{{ old('line2', $address->ad_line2 ?? '') }}" placeholder="Taman, kawasan">
            @error('line2')<span class="field-error">{{ $message }}</span>@enderror
        </label>

        <div class="form-row">
            <label>Poskod
                <input name="postcode" inputmode="numeric" maxlength="5" value="{{ old('postcode', $address->ad_postcode ?? '') }}" required>
                @error('postcode')<span class="field-error">{{ $message }}</span>@enderror
            </label>
            <label>Bandar
                <input name="city" value="{{ old('city', $address->ad_city ?? '') }}" required>
                @error('city')<span class="field-error">{{ $message }}</span>@enderror
            </label>
        </div>

        <label>Negeri
            <select name="state" required>
                <option value="">Pilih negeri</option>
                @foreach($states as $s)
                    <option value="{{ $s }}" @selected(old('state', $address->ad_state ?? '') === $s)>{{ $s }}</option>
                @endforeach
            </select>
            @error('state')<span class="field-error">{{ $message }}</span>@enderror
        </label>

        @if(!$address || !$address->ad_isDefault)
            <label class="check">
                <input type="checkbox" name="is_default" value="1" @checked(old('is_default'))>
                Jadikan alamat lalai
            </label>
        @else
            <p class="hint">Ini ialah alamat lalai anda.</p>
        @endif
    </div>

    <button class="btn btn-dark">{{ $address ? 'Simpan perubahan' : 'Simpan alamat' }}</button>
</form>

</div>
@endsection
