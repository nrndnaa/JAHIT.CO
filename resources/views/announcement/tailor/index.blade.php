@extends('layouts.app')
@section('title','Pengumuman')
@section('heading','Pengumuman')
@section('content')

<style>
[hidden] { display: none !important; }
.an { width: 100%; max-width: none; }

/* header */
.an-head { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 0; }
.an-head h2 { margin: 2px 0 4px; }
.an-head p { margin: 0; }

/* stats */
.an-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-bottom: 22px; }
.an-stat { background: #fff; border: 1px solid #e7e4de; border-radius: 16px; padding: 16px 22px; }
.an-stat span { display: block; color: #8a857c; font-size: 13px; }
.an-stat strong { display: block; font-size: 26px; line-height: 1.2; margin-top: 4px; }

/* composer */
.an-compose { background: #fff; border: 1px solid #e7e4de; border-radius: 16px; padding: 8px 28px 22px; margin-bottom: 22px; }
.an-compose-head { padding: 18px 0 14px; border-bottom: 1px solid #efece6; margin-bottom: 16px; }
.an-compose-head h3 { margin: 0; font-size: 16px; }
.an-compose-head small { color: #8a857c; }
.an-compose form .form-grid { display: grid; grid-template-columns: 1fr; gap: 14px; }
.an-compose form .form-grid > label { display: grid; gap: 7px; color: #26332e; font-size: 14px; font-weight: 600; }
.an-compose form input:not([type="checkbox"]),
.an-compose form textarea {
    display: block; width: 100%; box-sizing: border-box; padding: 12px 14px;
    border: 1px solid #d9d5cc; border-radius: 10px; background: #fbfaf7; color: #26332e;
    font: 15px/1.5 var(--font-body, Arial, sans-serif); transition: border-color .18s, box-shadow .18s, background .18s;
}
.an-compose form input:not([type="checkbox"]) { min-height: 46px; }
.an-compose form textarea { min-height: 136px; resize: vertical; }
.an-compose form input:not([type="checkbox"]):focus,
.an-compose form textarea:focus { outline: none; border-color: #527762; background: #fff; box-shadow: 0 0 0 3px rgba(82,119,98,.14); }
.an-compose form .check { display: inline-flex; align-items: center; gap: 9px; color: #34413b; font-size: 14px; }
.an-compose form .an-count { margin-top: 0; }
.an-count { text-align: right; font-size: 12px; color: #b3aea4; margin-top: 4px; }
.an-compose-foot { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-top: 16px; }

/* filter */
.an-tabs { display: flex; gap: 8px; margin-bottom: 16px; flex-wrap: wrap; }
.an-tabs a { padding: 7px 16px; border: 1px solid #d9d5cc; border-radius: 999px; text-decoration: none; color: #1c1c1c; font-size: 14px; background: #fff; }
.an-tabs a:hover { background: #f4f2ee; }
.an-tabs a.on { background: #1c1c1c; color: #fff; border-color: #1c1c1c; }

/* list */
.an-item { background: #fff; border: 1px solid #e7e4de; border-radius: 16px; padding: 20px 26px; margin-bottom: 14px; border-left: 4px solid #1f6b34; }
.an-item.off { border-left-color: #c9c4ba; background: #fcfbf9; }
.an-item-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; }
.an-date { font-size: 12px; letter-spacing: .06em; text-transform: uppercase; color: #8a857c; }
.an-item h3 { margin: 4px 0 8px; font-size: 18px; }
.an-item.off h3 { color: #6b675f; }
.an-body { margin: 0; color: #5b574f; line-height: 1.6; }
.an-pill { display: inline-block; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 600; white-space: nowrap; }
.an-pill.on  { background: #e4f3e7; color: #1f6b34; }
.an-pill.off { background: #f1eee8; color: #6b675f; }
.an-actions { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; margin-top: 16px; padding-top: 14px; border-top: 1px solid #f1eee8; }
.an-actions form { margin: 0; }
.an-actions .push { margin-left: auto; }

.an-empty { background: #fff; border: 1px dashed #d9d5cc; border-radius: 16px; padding: 44px 24px; text-align: center; color: #8a857c; }
.an-empty h3 { margin: 6px 0; color: #1c1c1c; }
.an-empty .ico { font-size: 28px; }

@media (max-width: 640px) {
    .an-head { flex-direction: column; }
    .an-stats { grid-template-columns: 1fr; }
    .an-compose { padding: 4px 18px 18px; }
    .an-item { padding: 18px; }
    .an-actions .push { margin-left: 0; }
}
</style>

<div class="an">

{{-- ============ HEADER ============ --}}
<section class="board-hero tailor-page-hero">
    <div class="an-head">
        <div>
            <span class="eyebrow">DARI ATELIER</span>
            <h2>Urus pengumuman</h2>
            <p class="muted">Pengumuman yang dipaparkan akan muncul di dashboard pelanggan.</p>
        </div>
        <button type="button" class="btn btn-dark" id="toggleCompose">＋ Pengumuman baharu</button>
    </div>
</section>

{{-- ============ STATS ============ --}}
<div class="an-stats">
    <div class="an-stat"><span>Jumlah pengumuman</span><strong>{{ $counts['all'] }}</strong></div>
    <div class="an-stat"><span>Sedang dipaparkan</span><strong>{{ $counts['active'] }}</strong></div>
    <div class="an-stat"><span>Tersembunyi</span><strong>{{ $counts['hidden'] }}</strong></div>
</div>

{{-- ============ COMPOSER ============ --}}
<section class="an-compose" id="composeBox" {{ ($errors->any() || $counts['all'] === 0) ? '' : 'hidden' }}>
    <div class="an-compose-head">
        <h3>Pengumuman baharu</h3>
        <small>Tulis dengan ringkas dan jelas supaya mudah dibaca pelanggan.</small>
    </div>

    <form method="POST" action="{{ route('announcements.store') }}">
        @csrf

        <div class="form-grid">
            <label>Tajuk
                <input name="title" value="{{ old('title') }}" maxlength="150" placeholder="cth: Kedai tutup sempena cuti Hari Raya" required>
                @error('title')<span class="field-error">{{ $message }}</span>@enderror
            </label>

            <label>Butiran
                <textarea name="details" id="detailsBox" rows="5" maxlength="5000" required>{{ old('details') }}</textarea>
                <div class="an-count"><span id="detailsCount">0</span> / 5000</div>
                @error('details')<span class="field-error">{{ $message }}</span>@enderror
            </label>
        </div>

        <div class="an-compose-foot">
            <label class="check">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', '1'))>
                Paparkan kepada pelanggan sekarang
            </label>
            <div>
                <button type="button" class="btn btn-outline" id="cancelCompose">Batal</button>
                <button class="btn btn-dark">Hantar</button>
            </div>
        </div>
    </form>
</section>

{{-- ============ FILTER ============ --}}
<div class="an-tabs">
    @foreach(['all' => 'Semua', 'active' => 'Dipaparkan', 'hidden' => 'Tersembunyi'] as $key => $label)
        <a href="{{ route('announcements.index', ['status' => $key]) }}" class="{{ $filter === $key ? 'on' : '' }}">
            {{ $label }} ({{ $counts[$key] }})
        </a>
    @endforeach
</div>

{{-- ============ LIST ============ --}}
@if($announcements->isEmpty())
    <div class="an-empty">
        <div class="ico">◉</div>
        <h3>Tiada pengumuman</h3>
        <p>Tulis pengumuman untuk memberitahu pelanggan tentang cuti, promosi atau perubahan waktu kedai.</p>
    </div>
@else
    @foreach($announcements as $a)
        <article class="an-item {{ $a->a_isActive ? '' : 'off' }}">
            <div class="an-item-top">
                <div>
                    <span class="an-date">{{ $a->date->locale('ms')->translatedFormat('j F Y') }}</span>
                    <h3>{{ $a->a_title }}</h3>
                </div>
                <span class="an-pill {{ $a->a_isActive ? 'on' : 'off' }}">
                    {{ $a->a_isActive ? 'Dipaparkan' : 'Tersembunyi' }}
                </span>
            </div>

            <p class="an-body">{{ \Illuminate\Support\Str::limit($a->a_details, 260) }}</p>

            <div class="an-actions">
                <a class="btn btn-outline btn-sm" href="{{ route('announcements.edit', $a->announcement_id) }}">Ubah</a>

                <form method="POST" action="{{ route('announcements.toggle', $a->announcement_id) }}"
                      @if($a->a_isActive) data-confirm="Sembunyikan pengumuman ini daripada pelanggan?" @endif>
                    @csrf
                    <button class="btn btn-outline btn-sm">{{ $a->a_isActive ? 'Sembunyikan' : 'Paparkan' }}</button>
                </form>

                <form method="POST" action="{{ route('announcements.destroy', $a->announcement_id) }}" class="push"
                      data-confirm="Padam pengumuman ini secara kekal?">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-danger-text">Padam</button>
                </form>
            </div>
        </article>
    @endforeach
@endif

</div>

<script>
(function () {
    var box = document.getElementById('composeBox');
    var open = document.getElementById('toggleCompose');
    var cancel = document.getElementById('cancelCompose');
    var ta = document.getElementById('detailsBox');
    var cnt = document.getElementById('detailsCount');

    open.addEventListener('click', function () {
        box.hidden = !box.hidden;
        if (!box.hidden) box.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
    cancel.addEventListener('click', function () { box.hidden = true; });

    function count() { cnt.textContent = ta.value.length; }
    ta.addEventListener('input', count);
    count();
})();
</script>
@endsection
