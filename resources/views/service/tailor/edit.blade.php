@extends('layouts.app')
@section('title','Ubah servis')
@section('heading','Servis')
@section('content')
<div class="page-narrow">

<p><a class="back-link" href="{{ route('tailor.services.index') }}">Kembali ke senarai servis</a></p>

<form method="POST" action="{{ route('tailor.services.update', $service->service_id) }}" class="form-card" enctype="multipart/form-data">
    @csrf @method('PUT')

    <span class="eyebrow">UBAH SERVIS</span>
    <h2>{{ $service->sr_serviceName }}</h2>

    <div class="form-grid">
        <label>Nama servis
            <input name="name" value="{{ old('name', $service->sr_serviceName) }}" required>
            @error('name')<span class="field-error">{{ $message }}</span>@enderror
        </label>

        <label>Gambar portfolio servis
            @if($portfolioPhotos->isNotEmpty())
                <span class="hint">Gambar sedia ada ({{ $portfolioPhotos->count() }}/10):</span>
                <span style="display:flex;flex-wrap:wrap;gap:8px">
                    @foreach($portfolioPhotos as $photo)
                        <img src="{{ asset('storage/'.$photo) }}" alt="Gambar portfolio {{ $service->sr_serviceName }}" style="width:76px;height:76px;object-fit:cover;border-radius:9px">
                    @endforeach
                </span>
            @endif
            <input type="file" name="portfolio_photos[]" accept=".jpg,.jpeg,.png,.gif,.bmp,.webp,.avif,image/jpeg,image/png,image/gif,image/bmp,image/webp,image/avif" data-portfolio-input multiple @required($portfolioPhotos->isEmpty())>
            <span class="hint">@if($portfolioPhotos->isNotEmpty())Pilih beberapa gambar untuk menambahkannya; gambar sedia ada dikekalkan.@elsePilih satu atau beberapa gambar. @endif Maksimum 10 gambar keseluruhan, setiap satu sehingga 4MB.</span>
            <span class="field-error" data-portfolio-error role="alert" hidden></span>
            @error('portfolio_photos')<span class="field-error">{{ $message }}</span>@enderror
            @error('portfolio_photos.*')<span class="field-error">{{ $message }}</span>@enderror
        </label>

        <label>Penerangan (pilihan)
            <textarea name="description" rows="4">{{ old('description', $service->sr_description) }}</textarea>
            @error('description')<span class="field-error">{{ $message }}</span>@enderror
        </label>

        <div class="form-row">
            <label>Anggaran tempoh (hari)
                <input type="number" name="duration" min="1" max="365" value="{{ old('duration', $service->sr_duration) }}">
                @error('duration')<span class="field-error">{{ $message }}</span>@enderror
            </label>
            <label>Harga mula (RM)
                <input type="number" step="0.01" min="0" name="start_price" value="{{ old('start_price', $service->sr_startPrice) }}">
                @error('start_price')<span class="field-error">{{ $message }}</span>@enderror
            </label>
        </div>
    </div>

    <button class="btn btn-dark">Simpan perubahan</button>
</form>

<script>
(() => {
    const input = document.querySelector('[data-portfolio-input]');
    const error = document.querySelector('[data-portfolio-error]');
    if (!input || !error) return;

    const extensions = new Set(['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', 'avif']);
    const mimeTypes = new Set(['image/jpeg', 'image/png', 'image/gif', 'image/bmp', 'image/webp', 'image/avif']);
    const message = 'Format fail tidak disokong. Pilih JPG, PNG, GIF, BMP, WebP atau AVIF.';

    input.addEventListener('change', () => {
        const invalid = Array.from(input.files).some((file) => {
            const extension = file.name.split('.').pop().toLowerCase();
            return !extensions.has(extension) && !mimeTypes.has(file.type.toLowerCase());
        });
        error.textContent = invalid ? message : '';
        error.hidden = !invalid;
        input.setCustomValidity(invalid ? message : '');
    });
})();
</script>

</div>
@endsection
