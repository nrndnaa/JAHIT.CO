@extends('layouts.app')
@section('title','Ubah pengumuman')
@section('heading','Pengumuman')
@section('content')
<div class="page-narrow">

<p><a class="back-link" href="{{ route('announcements.index') }}">Kembali ke senarai pengumuman</a></p>

<form method="POST" action="{{ route('announcements.update', $announcement->announcement_id) }}" class="form-card">
    @csrf @method('PUT')

    <span class="eyebrow">UBAH PENGUMUMAN</span>
    <h2>{{ $announcement->a_title }}</h2>

    <div class="form-grid">
        <label>Tajuk
            <input name="title" value="{{ old('title', $announcement->a_title) }}" maxlength="150" required>
            @error('title')<span class="field-error">{{ $message }}</span>@enderror
        </label>

        <label>Butiran
            <textarea name="details" rows="7" maxlength="5000" required>{{ old('details', $announcement->a_details) }}</textarea>
            @error('details')<span class="field-error">{{ $message }}</span>@enderror
        </label>

        <label class="check">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $announcement->a_isActive))>
            Paparkan kepada pelanggan
        </label>
    </div>

    <button class="btn btn-dark">Simpan</button>
</form>

</div>
@endsection
