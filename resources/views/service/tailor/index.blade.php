@extends('layouts.app')
@section('title','Servis')
@section('heading','Servis')
@section('content')

<style>
.tabs a { color: #6b675f; font-weight: 600; }
.tabs a.active,
.tabs a.active:hover { color: #fff !important; }
.tabs a.active .tab-count { background: rgba(255,255,255,.22); color: #fff; }
.tabs a:not(.active) .tab-count { background: rgba(0,0,0,.07); color: #5b574f; }
</style>

@php $tab = request('tab', 'servis'); @endphp

<div class="page-medium">

<div class="page-head">
    <div>
        <span class="eyebrow">PERKHIDMATAN</span>
        <h2>{{ $tab === 'addon' ? 'Add-on ditawarkan' : 'Servis ditawarkan' }}</h2>
        <p class="muted">
            @if($tab === 'addon')
                Pelanggan boleh memilih add-on yang aktif semasa membuat tempahan. Harga akhir sentiasa disahkan oleh anda.
            @else
                Pelanggan hanya boleh memilih servis yang aktif semasa membuat tempahan.
            @endif
        </p>
    </div>
</div>

<nav class="tabs">
    <a href="{{ route('tailor.services.index') }}" class="{{ $tab !== 'addon' ? 'active' : '' }}">
        Servis <span class="tab-count">{{ $services->count() }}</span>
    </a>
    <a href="{{ route('tailor.services.index', ['tab' => 'addon']) }}" class="{{ $tab === 'addon' ? 'active' : '' }}">
        Add-on <span class="tab-count">{{ $addons->count() }}</span>
    </a>
</nav>

@if($tab === 'addon')

    @include('service.tailor._addons')

@else

{{-- ============ ADD ============ --}}
<details class="panel add-service" {{ $errors->any() ? 'open' : '' }}>
    <summary class="btn btn-dark">＋ Tambah servis</summary>

    <form method="POST" action="{{ route('tailor.services.store') }}" enctype="multipart/form-data">
        @csrf
        <label>Nama servis
            <input name="name" value="{{ old('name') }}" placeholder="cth: Baju kurung moden" required>
            @error('name')<span class="field-error">{{ $message }}</span>@enderror
        </label>

        <label>Penerangan (pilihan)
            <textarea name="description" rows="3" placeholder="Apa yang termasuk dalam servis ini">{{ old('description') }}</textarea>
            @error('description')<span class="field-error">{{ $message }}</span>@enderror
        </label>

        <label>Gambar portfolio servis
            <input type="file" name="portfolio_photos[]" accept=".jpg,.jpeg,.png,.gif,.bmp,.webp,.avif,image/jpeg,image/png,image/gif,image/bmp,image/webp,image/avif" data-portfolio-input multiple required>
            <span class="hint">Pilih satu atau beberapa gambar sekaligus. Maksimum 10 gambar, setiap satu sehingga 4MB.</span>
            <span class="field-error" data-portfolio-error role="alert" hidden></span>
            @error('portfolio_photos')<span class="field-error">{{ $message }}</span>@enderror
            @error('portfolio_photos.*')<span class="field-error">{{ $message }}</span>@enderror
        </label>

        <div class="form-row">
            <label>Anggaran tempoh (hari)
                <input type="number" name="duration" min="1" max="365" value="{{ old('duration') }}">
                @error('duration')<span class="field-error">{{ $message }}</span>@enderror
            </label>
            <label>Harga mula (RM)
                <input type="number" step="0.01" min="0" name="start_price" value="{{ old('start_price') }}">
                @error('start_price')<span class="field-error">{{ $message }}</span>@enderror
            </label>
        </div>

        <button class="btn btn-dark">Simpan servis</button>
    </form>
</details>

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

{{-- ============ LIST ============ --}}
@if($services->isEmpty())
    <div class="empty-state">
        <span>✳</span>
        <h3>Belum ada servis</h3>
        <p>Tambah servis pertama anda supaya pelanggan boleh membuat tempahan.</p>
    </div>
@else
    <div class="table-card">
        <table>
            <thead>
                <tr>
                    <th>SERVIS</th>
                    <th>GAMBAR</th>
                    <th>TEMPOH</th>
                    <th>HARGA MULA</th>
                    <th>TEMPAHAN</th>
                    <th>STATUS</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            @foreach($services as $s)
                <tr class="{{ $s->sr_isActive ? '' : 'row-muted' }}">
                    <td data-label="Servis">
                        <b>{{ $s->sr_serviceName }}</b>
                        @if($s->sr_description)
                            <div class="cell-sub">{{ \Illuminate\Support\Str::limit($s->sr_description, 70) }}</div>
                        @endif
                    </td>
                    <td data-label="Gambar">
                        @if($s->portfolioPhotos->isNotEmpty())
                            <span style="display:flex;align-items:center;gap:5px">
                                @foreach($s->portfolioPhotos->take(3) as $photo)
                                    <img src="{{ asset('storage/'.$photo) }}" alt="Gambar portfolio {{ $s->sr_serviceName }}" style="width:48px;height:48px;object-fit:cover;border-radius:7px">
                                @endforeach
                                @if($s->portfolioPhotos->count() > 3)
                                    <span class="muted" style="font-size:12px">+{{ $s->portfolioPhotos->count() - 3 }}</span>
                                @endif
                            </span>
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                    <td data-label="Tempoh">{{ $s->sr_duration ? $s->sr_duration.' hari' : '—' }}</td>
                    <td data-label="Harga mula">{{ $s->sr_startPrice !== null ? 'RM'.number_format($s->sr_startPrice, 2) : '—' }}</td>
                    <td data-label="Tempahan">{{ $s->bookings_count }}</td>
                    <td data-label="Status">
                        <span class="status {{ $s->sr_isActive ? 'status-completed' : 'status-cancelled' }}">
                            {{ $s->sr_isActive ? 'Aktif' : 'Tidak aktif' }}
                        </span>
                    </td>
                    <td class="mobile-table-actions">
                        <div class="row-actions">
                            <a class="btn btn-outline btn-sm" href="{{ route('tailor.services.edit', $s->service_id) }}">Ubah</a>
                            <form method="POST" action="{{ route('tailor.services.toggle', $s->service_id) }}"
                                  @if($s->sr_isActive) data-confirm="Nyahaktifkan servis ini? Pelanggan tidak boleh memilihnya untuk tempahan baharu." @endif>
                                @csrf
                                <button class="btn btn-sm {{ $s->sr_isActive ? 'btn-danger-text' : 'btn-outline' }}">
                                    {{ $s->sr_isActive ? 'Nyahaktif' : 'Aktifkan' }}
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif

@endif

</div>
@endsection
