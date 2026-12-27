@extends('layouts.app')
@section('title','Buat tempahan')
@section('heading','Buat tempahan')
@section('content')
<div class="page-medium booking-create-page">

@unless($open)
    <div class="shop-warning">
        <b>Tempahan belum dibuka.</b>
        Tukang jahit belum melengkapkan profil kedai. Sila cuba lagi sebentar nanti.
    </div>
@endunless

@if($services->isEmpty())
    <div class="shop-warning">
        <b>Belum ada servis.</b> Tukang jahit belum menambah servis yang boleh ditempah.
    </div>
@endif
@include('partials.flash')

<section class="board-hero booking-create-hero">
    <div>
        <span class="eyebrow">JAHITAN PERIBADI</span>
        <h2>Tempah jahitan</h2>
        <p class="muted">Pilih servis dan ceritakan pakaian yang anda mahu jahit.</p>
    </div>
    <div class="board-count"><b>✂</b><small>tempahan baharu</small></div>
</section>

@if($services->isNotEmpty())
<details class="service-portfolio">
    <summary>
        <span><span class="eyebrow">PORTFOLIO KEDAI</span><strong>Lihat contoh servis &amp; hasil jahitan</strong><small>Tekan untuk lihat semua servis dan gambar rujukan.</small></span>
        <span class="portfolio-toggle" aria-hidden="true">⌄</span>
    </summary>
    <div class="portfolio-grid">
        @foreach($services as $s)
            @php
                $photoUrls = $s->portfolioPhotos->map(fn ($p) => asset('storage/'.$p))->values();
                $photoCount = $photoUrls->count();
                $shown = $photoUrls->take(3);
                $extra = $photoCount - 3;
            @endphp
            <article class="portfolio-service">
                @if($photoCount > 0)
                    <div class="portfolio-gallery count-{{ $shown->count() }}"
                         data-photos="{{ json_encode($photoUrls) }}"
                         data-title="{{ $s->sr_serviceName }}">
                        @foreach($shown as $i => $url)
                            <button type="button" class="portfolio-photo-trigger" data-index="{{ $i }}" aria-label="Besarkan gambar {{ $i + 1 }} - {{ $s->sr_serviceName }}">
                                <img src="{{ $url }}" alt="Contoh {{ $s->sr_serviceName }}" loading="lazy">
                                <span class="zoom-chip" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3M11 8v6M8 11h6"/></svg>
                                </span>
                                @if($loop->last && $extra > 0)
                                    <span class="more-badge">+{{ $extra }}</span>
                                @endif
                            </button>
                        @endforeach
                        @if($photoCount > 1)
                            <span class="photo-count" aria-hidden="true">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="9" cy="9" r="1.6"/><path d="M21 15l-5-5L5 21"/></svg>
                                {{ $photoCount }}
                            </span>
                        @endif
                    </div>
                @else
                    <div class="portfolio-no-photo" aria-label="Tiada gambar contoh">✂</div>
                @endif
                <div class="portfolio-service-copy">
                    <h3>{{ $s->sr_serviceName }}</h3>
                    @if($s->sr_description)<p>{{ $s->sr_description }}</p>@endif
                    <div class="portfolio-service-footer">
                        <span>@if($s->sr_startPrice !== null)Mula RM{{ number_format($s->sr_startPrice, 2) }}@else Hubungi tukang jahit untuk harga @endif</span>
                        <button type="button" class="portfolio-select" data-service-id="{{ $s->service_id }}">Pilih servis</button>
                    </div>
                </div>
            </article>
        @endforeach
    </div>
</details>
@endif

{{-- Lightbox --}}
<div class="lightbox" id="lightbox" hidden aria-hidden="true" role="dialog" aria-modal="true" aria-label="Galeri gambar">
    <button type="button" class="lb-close" aria-label="Tutup">×</button>
    <button type="button" class="lb-nav lb-prev" aria-label="Sebelum">‹</button>
    <button type="button" class="lb-nav lb-next" aria-label="Seterusnya">›</button>
    <figure class="lb-stage">
        <img id="lbImage" alt="">
        <figcaption><span id="lbTitle"></span><span id="lbCounter"></span></figcaption>
    </figure>
    <div class="lb-thumbs" id="lbThumbs"></div>
</div>

<div class="form-card">
    <header class="form-head">
        <span class="eyebrow">PERMINTAAN TEMPAHAN</span>
        <h2>Ceritakan apa yang anda mahu jahit</h2>
        <p class="muted">Tukang jahit akan menyemak permintaan anda sebelum meluluskannya.</p>
    </header>

    <form method="POST" action="{{ route('bookings.store') }}" enctype="multipart/form-data">
        @csrf

        {{-- 1. Butiran jahitan --}}
        <section class="form-section">
            <h3 class="section-title"><span class="step">1</span> Butiran jahitan</h3>

            <label>Servis
                <select name="service_id" required>
                    <option value="">Pilih servis</option>
                    @foreach($services as $s)
                    <option value="{{ $s->service_id }}" @selected(old('service_id') == $s->service_id)>
                            {{ $s->sr_serviceName }}@if($s->sr_startPrice) — mula RM{{ number_format($s->sr_startPrice, 2) }}@endif
                        </option>
                    @endforeach
                </select>
                @error('service_id')<span class="field-error">{{ $message }}</span>@enderror
            </label>
            <label>Gaya
                <input name="style" value="{{ old('style') }}" placeholder="cth: Baju kurung moden">
                @error('style')<span class="field-error">{{ $message }}</span>@enderror
            </label>

            <label>Tarikh diperlukan / mahu siap
                <input type="date" name="requested_date" min="{{ now()->toDateString() }}" value="{{ old('requested_date') }}">
                <span class="hint">Nyatakan tarikh yang anda perlukan. Tukang jahit akan sahkan sama ada tarikh ini boleh dipenuhi.</span>
                @error('requested_date')<span class="field-error">{{ $message }}</span>@enderror
            </label>

            <div class="form-row">
                <label>Warna
                    <input name="color" value="{{ old('color') }}" placeholder="cth: Hijau sage">
                    @error('color')<span class="field-error">{{ $message }}</span>@enderror
                </label>
                <label>Kuantiti
                    <input type="number" id="qty" name="quantity" min="1" max="20" value="{{ old('quantity', 1) }}" required>
                    @error('quantity')<span class="field-error">{{ $message }}</span>@enderror
                </label>
            </div>
        </section>

        {{-- 2. Tambahan --}}
        @if($addons->isNotEmpty())
            <section class="form-section">
                <h3 class="section-title"><span class="step">2</span> Tambahan <small>(pilihan)</small></h3>

                <div class="addon-list">
                    @foreach($addons as $a)
                        <div class="addon-row" data-addon>
                            <input type="checkbox" name="addons[]" value="{{ $a->addon_id }}" hidden
                                   data-price="{{ $a->ao_price ?? '' }}"
                                   data-perpiece="{{ $a->ao_perPiece }}"
                                   @checked(in_array($a->addon_id, old('addons', [])))>

                            <div class="addon-info">
                                <span class="addon-name">{{ $a->ao_name }}</span>
                                <span class="addon-price">
                                    @if($a->ao_price === null)
                                        Ikut rekaan
                                    @else
                                        RM{{ number_format($a->ao_price, 2) }}{{ $a->ao_perPiece ? ' / helai' : ' (sekali sahaja)' }}
                                    @endif
                                </span>
                            </div>

                            <span class="addon-line"></span>

                            <button type="button" class="addon-btn" aria-pressed="false">
                                <span class="when-off">+ Tambah</span>
                                <span class="when-on">✓ Ditambah</span>
                            </button>
                        </div>
                    @endforeach
                </div>

                <div class="estimate-bar">
                    <span>Tambahan dianggar</span>
                    <b id="addonEstimate">RM0.00</b>
                </div>
                <p class="muted small">Harga akhir disahkan tukang jahit.</p>

                @error('addons')<span class="field-error">{{ $message }}</span>@enderror
                @error('addons.*')<span class="field-error">{{ $message }}</span>@enderror
            </section>
        @endif

        {{-- 3. Catatan & rujukan --}}
        <section class="form-section">
            <h3 class="section-title">
                <span class="step">{{ $addons->isNotEmpty() ? 3 : 2 }}</span> Catatan &amp; rujukan
            </h3>

            <label>Catatan tambahan
                <textarea name="notes" rows="4" placeholder="Ukuran khas, permintaan istimewa, tarikh diperlukan...">{{ old('notes') }}</textarea>
                @error('notes')<span class="field-error">{{ $message }}</span>@enderror
            </label>

            <label>Gambar rujukan <small class="muted">(pilihan, maks 4MB)</small>
                <input type="file" name="reference_image" accept="image/*">
                @error('reference_image')<span class="field-error">{{ $message }}</span>@enderror
            </label>
        </section>

        <button class="btn btn-dark btn-block" {{ (!$open || $services->isEmpty()) ? 'disabled' : '' }}>
            Hantar permintaan <span>→</span>
        </button>
    </form>
</div>
</div>

@if($addons->isNotEmpty())
<script>
(function () {
    var qty  = document.getElementById('qty');
    var out  = document.getElementById('addonEstimate');
    var rows = document.querySelectorAll('[data-addon]');
    if (!qty || !out) return;

    function money(n) { return 'RM' + n.toFixed(2); }

    function sync() {
        var q = parseInt(qty.value, 10) || 1, sum = 0;

        rows.forEach(function (row) {
            var cb   = row.querySelector('input[type="checkbox"]');
            var btn  = row.querySelector('.addon-btn');
            var line = row.querySelector('.addon-line');
            var on   = cb.checked;

            row.classList.toggle('is-on', on);
            btn.setAttribute('aria-pressed', on ? 'true' : 'false');

            if (!on)                     { line.textContent = ''; return; }
            if (cb.dataset.price === '') { line.textContent = 'Ikut rekaan'; return; }

            var amount = parseFloat(cb.dataset.price) * (cb.dataset.perpiece === '1' ? q : 1);
            line.textContent = money(amount);
            sum += amount;
        });

        out.textContent = money(sum);
    }

    rows.forEach(function (row) {
        row.querySelector('.addon-btn').addEventListener('click', function () {
            var cb = row.querySelector('input[type="checkbox"]');
            cb.checked = !cb.checked;
            sync();
        });
    });

    qty.addEventListener('input', sync);
    sync();
})();
</script>
@endif

<script>
(function () {
    var select    = document.querySelector('select[name="service_id"]');
    var portfolio = document.querySelector('.service-portfolio');

    /* ---------- Lightbox ---------- */
    var lb      = document.getElementById('lightbox');
    var lbImg   = document.getElementById('lbImage');
    var lbTitle = document.getElementById('lbTitle');
    var lbCount = document.getElementById('lbCounter');
    var lbThumbs= document.getElementById('lbThumbs');
    var photos = [], index = 0, title = '', lastFocus = null;

    function render() {
        lbImg.classList.remove('is-in');
        // small timeout so the fade-in animation restarts on each change
        requestAnimationFrame(function () {
            lbImg.src = photos[index];
            lbImg.alt = title + ' - gambar ' + (index + 1);
            lbImg.classList.add('is-in');
        });
        lbTitle.textContent = title;
        lbCount.textContent = (index + 1) + ' / ' + photos.length;
        lb.classList.toggle('single', photos.length < 2);
        lbThumbs.querySelectorAll('button').forEach(function (b, i) {
            b.classList.toggle('active', i === index);
            if (i === index) b.scrollIntoView({ block: 'nearest', inline: 'center', behavior: 'smooth' });
        });
    }

    function buildThumbs() {
        lbThumbs.innerHTML = '';
        if (photos.length < 2) return;
        photos.forEach(function (url, i) {
            var b = document.createElement('button');
            b.type = 'button';
            b.setAttribute('aria-label', 'Gambar ' + (i + 1));
            var im = document.createElement('img');
            im.src = url; im.alt = '';
            b.appendChild(im);
            b.addEventListener('click', function () { index = i; render(); });
            lbThumbs.appendChild(b);
        });
    }

    function openLb(list, i, t) {
        photos = list; index = i; title = t || '';
        lastFocus = document.activeElement;
        buildThumbs();
        lb.hidden = false;
        lb.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        render();
        lb.querySelector('.lb-close').focus();
    }
    function closeLb() {
        lb.hidden = true;
        lb.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        lbImg.removeAttribute('src');
        if (lastFocus && lastFocus.focus) lastFocus.focus();
    }
    function step(d) {
        if (photos.length < 2) return;
        index = (index + d + photos.length) % photos.length;
        render();
    }

    document.querySelectorAll('.portfolio-gallery').forEach(function (g) {
        var list = [];
        try { list = JSON.parse(g.dataset.photos || '[]'); } catch (e) {}
        g.querySelectorAll('.portfolio-photo-trigger').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openLb(list, parseInt(btn.dataset.index, 10) || 0, g.dataset.title);
            });
        });
    });

    lb.querySelector('.lb-close').addEventListener('click', closeLb);
    lb.querySelector('.lb-prev').addEventListener('click', function () { step(-1); });
    lb.querySelector('.lb-next').addEventListener('click', function () { step(1); });
    lb.addEventListener('click', function (e) { if (e.target === lb || e.target.classList.contains('lb-stage')) closeLb(); });
    document.addEventListener('keydown', function (e) {
        if (lb.hidden) return;
        if (e.key === 'Escape') closeLb();
        else if (e.key === 'ArrowLeft') step(-1);
        else if (e.key === 'ArrowRight') step(1);
    });
    // swipe on touch screens
    var startX = null;
    lb.addEventListener('touchstart', function (e) { startX = e.touches[0].clientX; }, { passive: true });
    lb.addEventListener('touchend', function (e) {
        if (startX === null) return;
        var dx = e.changedTouches[0].clientX - startX;
        if (Math.abs(dx) > 50) step(dx < 0 ? 1 : -1);
        startX = null;
    });

    /* ---------- Pilih servis ---------- */
    if (!select || !portfolio) return;
    portfolio.querySelectorAll('[data-service-id]').forEach(function (button) {
        button.addEventListener('click', function () {
            select.value = button.dataset.serviceId;
            portfolio.open = false;
            document.getElementById('qty')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    });
})();
</script>

<style>
    .service-portfolio { margin:0 0 18px; border:1px solid var(--line); border-radius:16px; background:var(--surface,#fff); overflow:hidden; }
    .service-portfolio summary { list-style:none; cursor:pointer; display:flex; justify-content:space-between; align-items:center; gap:16px; padding:18px 20px; }
    .service-portfolio summary::-webkit-details-marker { display:none; }
    .service-portfolio summary > span:first-child { display:grid; gap:3px; }
    .service-portfolio summary strong { font-size:17px; }
    .service-portfolio summary small { color:var(--muted); }
    .portfolio-toggle { font-size:24px; transition:transform .2s ease; }
    .service-portfolio[open] .portfolio-toggle { transform:rotate(180deg); }
    .portfolio-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(230px,1fr)); gap:14px; padding:0 18px 18px; }

    /* Service card */
    .portfolio-service { overflow:hidden; border:1px solid var(--line); border-radius:14px; background:var(--paper,#faf9f6); transition:transform .3s cubic-bezier(.2,.8,.2,1), box-shadow .3s ease, border-color .3s ease; }
    .portfolio-service:hover { transform:translateY(-4px); box-shadow:0 14px 30px -12px rgba(36,55,42,.35); border-color:#c9d3c6; }

    /* Gallery: 1 photo = full, 2 = split, 3+ = mosaic (big left, two stacked right) */
    .portfolio-gallery { position:relative; display:grid; gap:3px; height:170px; padding:3px; background:#fff; }
    .portfolio-gallery.count-1 { grid-template-columns:1fr; }
    .portfolio-gallery.count-2 { grid-template-columns:1fr 1fr; }
    .portfolio-gallery.count-3 { grid-template-columns:1.35fr 1fr; grid-template-rows:1fr 1fr; }
    .portfolio-gallery.count-3 .portfolio-photo-trigger:first-of-type { grid-row:1 / span 2; }

    .portfolio-photo-trigger { position:relative; display:block; min-width:0; min-height:0; padding:0; border:0; border-radius:10px; background:#eeeae2; cursor:zoom-in; overflow:hidden; isolation:isolate; transition:filter .35s ease, opacity .35s ease, transform .35s ease; }
    .portfolio-photo-trigger img { display:block; width:100%; height:100%; object-fit:cover; object-position:center 28%; transform:scale(1.001); transition:transform .8s cubic-bezier(.2,.7,.2,1), filter .4s ease; }

    /* dark gradient + soft green tint on hover */
    .portfolio-photo-trigger::after { content:""; position:absolute; inset:0; z-index:1; background:linear-gradient(to top, rgba(20,34,25,.55), rgba(20,34,25,0) 60%); opacity:0; transition:opacity .35s ease; }
    /* shine sweep */
    .portfolio-photo-trigger::before { content:""; position:absolute; z-index:2; top:0; left:-60%; width:40%; height:100%; background:linear-gradient(100deg, transparent, rgba(255,255,255,.38), transparent); transform:skewX(-18deg); opacity:0; pointer-events:none; }

    /* glass zoom button in the centre */
    .zoom-chip { position:absolute; z-index:3; top:50%; left:50%; display:grid; place-items:center; width:42px; height:42px; border-radius:50%; color:#1f3326; background:rgba(255,255,255,.82); backdrop-filter:blur(6px); -webkit-backdrop-filter:blur(6px); box-shadow:0 6px 18px rgba(0,0,0,.22); transform:translate(-50%,-30%) scale(.6); opacity:0; transition:transform .35s cubic-bezier(.2,1.2,.3,1), opacity .25s ease; }

    .portfolio-photo-trigger:hover img,
    .portfolio-photo-trigger:focus-visible img { transform:scale(1.09); filter:saturate(1.1) contrast(1.03); }
    .portfolio-photo-trigger:hover::after,
    .portfolio-photo-trigger:focus-visible::after { opacity:1; }
    .portfolio-photo-trigger:hover::before,
    .portfolio-photo-trigger:focus-visible::before { opacity:1; animation:shine .9s ease forwards; }
    .portfolio-photo-trigger:hover .zoom-chip,
    .portfolio-photo-trigger:focus-visible .zoom-chip { opacity:1; transform:translate(-50%,-50%) scale(1); }
    .portfolio-photo-trigger:focus-visible { outline:2px solid #405b49; outline-offset:2px; }
    @keyframes shine { from { left:-60%; } to { left:130%; } }

    /* focus effect: dim the neighbours of the hovered photo */
    .portfolio-gallery:hover .portfolio-photo-trigger:not(:hover) { filter:brightness(.78) saturate(.85); }

    /* "+N more" badge on the last tile */
    .more-badge { position:absolute; z-index:4; inset:0; display:grid; place-items:center; background:rgba(20,34,25,.55); color:#fff; font-size:22px; font-weight:700; letter-spacing:.02em; backdrop-filter:blur(1.5px); transition:background .3s ease; }
    .portfolio-photo-trigger:hover .more-badge { background:rgba(20,34,25,.35); }
    .portfolio-photo-trigger:has(.more-badge) .zoom-chip { display:none; }

    /* photo count pill */
    .photo-count { position:absolute; z-index:5; top:10px; left:10px; display:inline-flex; align-items:center; gap:5px; padding:4px 9px; border-radius:999px; background:rgba(255,255,255,.9); color:#26362d; font-size:11px; font-weight:600; box-shadow:0 2px 8px rgba(0,0,0,.15); pointer-events:none; }

    .portfolio-no-photo { display:grid; width:100%; height:170px; place-items:center; background:repeating-linear-gradient(45deg,#eeeae2,#eeeae2 10px,#f4f1ea 10px,#f4f1ea 20px); color:var(--muted); font-size:30px; }
    .portfolio-service-copy { padding:13px 14px 14px; }
    .portfolio-service h3 { margin:0 0 6px; font-size:16px; }
    .portfolio-service p { margin:0 0 12px; color:var(--muted); font-size:13px; white-space:pre-line; }
    .portfolio-service-footer { display:flex; align-items:center; justify-content:space-between; gap:10px; font-size:12px; }
    .portfolio-select { border:0; border-radius:8px; padding:8px 12px; background:#24372a; color:white; cursor:pointer; white-space:nowrap; transition:background .2s ease, transform .2s ease; }
    .portfolio-select:hover { background:#405b49; transform:translateY(-1px); }

    /* Lightbox */
    .lightbox[hidden] { display:none; }
    .lightbox { position:fixed; inset:0; z-index:9999; display:grid; grid-template-rows:1fr auto; place-items:center; gap:12px; padding:3vh 4vw 2vh; background:rgba(12,16,13,.92); backdrop-filter:blur(8px); -webkit-backdrop-filter:blur(8px); animation:lbFade .25s ease; }
    @keyframes lbFade { from { opacity:0; } to { opacity:1; } }
    .lb-stage { margin:0; display:grid; gap:10px; justify-items:center; max-width:100%; min-height:0; }
    .lb-stage img { display:block; max-width:min(90vw,1100px); max-height:72vh; width:auto; height:auto; object-fit:contain; border-radius:14px; box-shadow:0 24px 80px rgba(0,0,0,.55); opacity:0; }
    .lb-stage img.is-in { animation:lbIn .4s cubic-bezier(.2,.8,.2,1) forwards; }
    @keyframes lbIn { from { opacity:0; transform:scale(.96) translateY(6px); } to { opacity:1; transform:none; } }
    .lb-stage figcaption { display:flex; gap:14px; align-items:center; color:#e8ece6; font-size:13px; }
    .lb-stage figcaption #lbCounter { padding:3px 10px; border-radius:999px; background:rgba(255,255,255,.14); font-variant-numeric:tabular-nums; }

    .lb-close, .lb-nav { position:absolute; border:0; border-radius:50%; background:rgba(255,255,255,.14); color:#fff; cursor:pointer; line-height:1; transition:background .2s ease, transform .2s ease; }
    .lb-close:hover, .lb-nav:hover { background:rgba(255,255,255,.3); transform:scale(1.08); }
    .lb-close { top:18px; right:22px; width:44px; height:44px; font-size:28px; }
    .lb-nav { top:50%; width:48px; height:48px; margin-top:-48px; font-size:32px; padding-bottom:4px; }
    .lb-prev { left:22px; }
    .lb-next { right:22px; }
    .lightbox.single .lb-nav { display:none; }

    .lb-thumbs { display:flex; gap:8px; max-width:90vw; overflow-x:auto; padding:4px; scrollbar-width:none; }
    .lb-thumbs::-webkit-scrollbar { display:none; }
    .lb-thumbs button { flex:0 0 auto; width:58px; height:58px; padding:0; border:2px solid transparent; border-radius:10px; overflow:hidden; background:#222; cursor:pointer; opacity:.5; transition:opacity .2s ease, transform .2s ease, border-color .2s ease; }
    .lb-thumbs button:hover { opacity:.85; }
    .lb-thumbs button.active { opacity:1; border-color:#fff; transform:translateY(-3px); }
    .lb-thumbs img { width:100%; height:100%; object-fit:cover; display:block; }

    @media(max-width:560px) {
        .portfolio-grid { grid-template-columns:1fr; }
        .service-portfolio summary { padding:15px; }
        .lb-nav { top:auto; bottom:92px; margin-top:0; width:42px; height:42px; }
        .lb-prev { left:14px; } .lb-next { right:14px; }
        .lb-stage img { max-height:62vh; }
        .zoom-chip { display:none; } /* no hover on touch screens */
    }
    @media(prefers-reduced-motion:reduce) {
        .portfolio-service, .portfolio-photo-trigger, .portfolio-photo-trigger img, .portfolio-photo-trigger::after,
        .zoom-chip, .portfolio-select, .lb-thumbs button { transition:none; }
        .portfolio-photo-trigger:hover::before { animation:none; opacity:0; }
        .lightbox, .lb-stage img.is-in { animation:none; opacity:1; }
    }
</style>
@endsection
