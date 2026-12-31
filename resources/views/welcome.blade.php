@extends('layouts.app')

@section('content')
<div class="landing" id="landing-home">
    <section class="landing-campaign" aria-label="JahitCo Atelier">
        <img class="landing-campaign-image" src="{{ asset('images/landingpage6.jpg') }}" alt="" fetchpriority="high">
        <nav class="landing-nav" aria-label="Navigasi utama">
            <a class="brand" href="{{ route('home') }}">
                <span class="brand-mark">J</span>
                <span>jahit<span class="brand-light">co.</span><small>ATELIER ONLINE</small></span>
            </a>
            <div class="landing-nav-links">
                <a href="#tentang">Tentang kami</a>
                <a href="#servis">Servis</a>
                <a href="#portfolio">Portfolio</a>
                <a href="#cara-tempah">Cara tempahan</a>
                <a href="#footer-contact">Hubungi</a>
                <a class="btn btn-quiet" href="{{ route('login.show') }}">Log masuk</a>
                <a class="btn btn-dark" href="{{ route('register.show') }}">Daftar akaun <span>↗</span></a>
            </div>
            <details class="landing-mobile-menu">
                <summary>Menu <span aria-hidden="true">⌄</span></summary>
                <div>
                    <a href="#tentang">Tentang kami</a>
                    <a href="#servis">Servis</a>
                    <a href="#portfolio">Portfolio</a>
                    <a href="#cara-tempah">Cara tempahan</a>
                    <a href="#footer-contact">Hubungi</a>
                    <a href="{{ route('login.show') }}">Log masuk</a>
                    <a href="{{ route('register.show') }}">Daftar akaun</a>
                </div>
            </details>
        </nav>
        <div class="landing-campaign-copy">
            <span class="campaign-kicker">{{ $shop->sp_shopName ?? 'JAHITCO ATELIER' }} · JAHITAN PERIBADI</span>
            <h1>Serlahkan Gaya,<br>Cipta Keistimewaan</h1>
            <p>Rekaan klasik dengan sentuhan jahitan yang dibuat khas untuk anda.</p>
            <a class="campaign-shop" href="{{ route('login.show') }}">TEMPAH SEKARANG <span aria-hidden="true">↗</span></a>
        </div>
        <a class="campaign-scroll" href="#cara-tempah"><span></span> TEROKAI JAHITCO</a>
    </section>

    <section class="order-guide" id="cara-tempah" aria-labelledby="order-guide-title">
        <div class="order-guide-inner">
            <header class="order-guide-heading" data-reveal>
                <span>CARA TEMPAHAN</span>
                <h2 id="order-guide-title">Tempahan anda, langkah demi langkah</h2>
                <p>Dari pilihan servis sehingga jahitan siap untuk diambil.</p>
            </header>
            <div class="order-guide-steps">
                <article class="order-guide-step" data-reveal style="--reveal-delay: 0ms">
                    <span class="order-step-number">01</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12v18H6z"/><path d="M9 7h6M9 11h6M9 15h3"/><path d="m15.5 17 1.5 1.5 3-3"/></svg>
                    <h3>Pilih servis</h3>
                    <p>Lihat contoh portfolio dan pilih jenis jahitan yang sesuai dengan gaya anda.</p>
                </article>
                <article class="order-guide-step" data-reveal style="--reveal-delay: 90ms">
                    <span class="order-step-number">02</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3h11A2.5 2.5 0 0 1 20 5.5v9a2.5 2.5 0 0 1-2.5 2.5H10l-5 4v-4.6A2.5 2.5 0 0 1 4 14.5z"/><path d="M8 8h8M8 12h5"/></svg>
                    <h3>Hantar permintaan</h3>
                    <p>Nyatakan gaya, tarikh diperlukan dan sertakan gambar rujukan jika ada.</p>
                </article>
                <article class="order-guide-step" data-reveal style="--reveal-delay: 180ms">
                    <span class="order-step-number">03</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/><path d="m9 12 2 2 4-4"/></svg>
                    <h3>Sahkan tempahan</h3>
                    <p>Bincang butiran dengan tukang jahit dan sahkan ukuran, kain serta bayaran.</p>
                </article>
                <article class="order-guide-step" data-reveal style="--reveal-delay: 270ms">
                    <span class="order-step-number">04</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 5h11v12H3zM14 9h4l3 3v5h-7z"/><circle cx="7.5" cy="19" r="1.5"/><circle cx="18" cy="19" r="1.5"/><path d="M6 9h5M6 12h5"/></svg>
                    <h3>Jejak &amp; ambil</h3>
                    <p>Semak kemas kini pesanan anda dan ambil jahitan apabila sudah siap.</p>
                </article>
            </div>
        </div>
    </section>

    <div class="landing-inner">
    <section class="landing-about" id="tentang" data-reveal>
        <div class="about-mark" aria-hidden="true">
            <span>{{ strtoupper(mb_substr($shop->sp_shopName ?? 'J', 0, 1)) }}</span>
            <small>ATELIER</small>
        </div>
        <div class="about-copy">
            <span class="eyebrow">TENTANG KEDAI</span>
            <h2>{{ $shop->sp_shopName ?? 'JahitCo Atelier' }}</h2>
            <p>{{ $shop?->sp_description ?: 'Setiap tempahan dibincangkan terus dengan tukang jahit supaya potongan, ukuran dan kemasan menepati keperluan anda.' }}</p>
            @if($shop?->sp_location)
                <div class="landing-location"><span aria-hidden="true">⌖</span> Beroperasi di {{ $shop->sp_location }}</div>
            @endif
        </div>
    </section>
    </div>
</div>

@if($portfolioServices->isNotEmpty())
<section class="collection-section" id="portfolio" aria-label="Portfolio hasil jahitan">
    <div class="collection-shell">
        <header class="collection-heading" id="servis" data-reveal>
            <span>SERVIS &amp; PORTFOLIO</span>
            <h2>Servis dan Hasil Jahitan</h2>
        </header>
        <div class="collection-filters" role="group" aria-label="Tapis jenis servis" data-reveal>
            <button type="button" class="collection-filter is-active" data-collection-filter="all" aria-pressed="true">Semua</button>
            <button type="button" class="collection-filter" data-collection-filter="kurung" aria-pressed="false">Baju kurung</button>
            <button type="button" class="collection-filter" data-collection-filter="kebaya" aria-pressed="false">Kebaya</button>
            <button type="button" class="collection-filter" data-collection-filter="lain" aria-pressed="false">Rekaan lain</button>
        </div>
        <div class="collection-carousel">
            <button type="button" class="collection-nav collection-prev" aria-label="Lihat servis sebelumnya">‹</button>
            <div class="collection-viewport">
            <div class="collection-grid">
        @foreach($portfolioServices as $service)
            @php
                $serviceNameLower = mb_strtolower($service->sr_serviceName);
                $category = str_contains($serviceNameLower, 'kurung') ? 'kurung' : (str_contains($serviceNameLower, 'kebaya') ? 'kebaya' : 'lain');
                $servicePhotos = $service->portfolioPhotos;
                $mainPhoto = $servicePhotos->first();
            @endphp
            <article class="collection-card" data-collection-category="{{ $category }}" data-reveal style="--reveal-delay: {{ min($loop->index * 70, 280) }}ms">
                <a class="collection-image" href="{{ route('login.show') }}" aria-label="Log masuk untuk tempah {{ $service->sr_serviceName }}">
                    <img class="collection-main-image" src="{{ asset('storage/'.$mainPhoto) }}" alt="Contoh {{ $service->sr_serviceName }}" loading="lazy">
                    <span class="collection-image-cta">Lihat servis <span aria-hidden="true">↗</span></span>
                </a>
                <div class="collection-product-info">
                    <span class="collection-category">{{ $category === 'kurung' ? 'BAJU KURUNG' : ($category === 'kebaya' ? 'KEBAYA' : 'JAHITAN KHAS') }}</span>
                    <h3>{{ $service->sr_serviceName }}</h3>
                    <p>{{ $service->sr_startPrice !== null ? 'Mula RM'.number_format($service->sr_startPrice, 2) : 'Harga melalui perbincangan' }}</p>
                    @if($servicePhotos->count() > 1)
                    <div class="collection-swatches" aria-label="Gambar lain untuk {{ $service->sr_serviceName }}">
                        @foreach($servicePhotos as $photoIndex => $photo)
                            <button type="button" class="collection-swatch {{ $photoIndex === 0 ? 'is-selected' : '' }}" data-photo="{{ asset('storage/'.$photo) }}" data-alt="Contoh {{ $service->sr_serviceName }} {{ $photoIndex + 1 }}" aria-label="Lihat gambar {{ $photoIndex + 1 }}" aria-pressed="{{ $photoIndex === 0 ? 'true' : 'false' }}">
                                <img src="{{ asset('storage/'.$photo) }}" alt="" loading="lazy">
                            </button>
                        @endforeach
                    </div>
                    @endif
                </div>
            </article>
        @endforeach
            </div>
            </div>
            <button type="button" class="collection-nav collection-next" aria-label="Lihat servis seterusnya">›</button>
        </div>
        <div class="collection-action"><a href="{{ route('login.show') }}">Tempah jahitan <span aria-hidden="true">→</span></a></div>
    </div>
</section>
<script>
(() => {
    const filters = document.querySelectorAll('[data-collection-filter]');
    const cards = document.querySelectorAll('.collection-card');
    const viewport = document.querySelector('.collection-viewport');
    const previous = document.querySelector('.collection-prev');
    const next = document.querySelector('.collection-next');
    const updateArrows = () => {
        if (!viewport || !previous || !next) return;
        previous.disabled = viewport.scrollLeft <= 2;
        next.disabled = viewport.scrollLeft + viewport.clientWidth >= viewport.scrollWidth - 2;
    };
    if (viewport && previous && next) {
        previous.addEventListener('click', () => viewport.scrollBy({ left: -viewport.clientWidth * .82, behavior: 'smooth' }));
        next.addEventListener('click', () => viewport.scrollBy({ left: viewport.clientWidth * .82, behavior: 'smooth' }));
        viewport.addEventListener('scroll', updateArrows, { passive: true });
        window.addEventListener('resize', updateArrows);
        requestAnimationFrame(updateArrows);
    }
    filters.forEach((filter) => filter.addEventListener('click', () => {
        const category = filter.dataset.collectionFilter;
        filters.forEach((item) => {
            const active = item === filter;
            item.classList.toggle('is-active', active);
            item.setAttribute('aria-pressed', String(active));
        });
        cards.forEach((card) => { card.hidden = category !== 'all' && card.dataset.collectionCategory !== category; });
        if (viewport) viewport.scrollTo({ left: 0, behavior: 'smooth' });
        requestAnimationFrame(updateArrows);
    }));
    document.querySelectorAll('.collection-swatch').forEach((swatch) => swatch.addEventListener('click', () => {
        const card = swatch.closest('.collection-card');
        const image = card.querySelector('.collection-main-image');
        image.src = swatch.dataset.photo;
        image.alt = swatch.dataset.alt;
        card.querySelectorAll('.collection-swatch').forEach((item) => {
            const selected = item === swatch;
            item.classList.toggle('is-selected', selected);
            item.setAttribute('aria-pressed', String(selected));
        });
    }));
})();
</script>
@endif

<footer class="landing-footer" id="footer-contact">
    <div class="landing-footer-inner">
        <div class="landing-footer-main">
            <section class="landing-footer-brand">
                <a class="brand" href="{{ route('home') }}">
                    <span class="brand-mark">J</span>
                    <span>jahit<span class="brand-light">co.</span><small>ATELIER ONLINE</small></span>
                </a>
                <p>Jahitan peribadi yang lebih mudah. Tempah, bincang dan ikuti perkembangan pakaian anda dalam satu tempat.</p>
            </section>
            <nav class="landing-footer-links" aria-label="Pautan JahitCo">
                <h2>Pautan</h2>
                <a href="{{ route('home') }}">Utama</a>
                <a href="#cara-tempah">Cara tempahan</a>
                <a href="#tentang">Tentang kedai</a>
                <a href="#portfolio">Portfolio</a>
                <a href="{{ route('register.show') }}">Mula tempahan</a>
                <a href="{{ route('login.show') }}">Log masuk</a>
            </nav>
            <section class="landing-footer-contact">
                <h2>Hubungi kedai</h2>
                <strong>{{ $shop->sp_shopName ?? 'JahitCo Atelier' }}</strong>
                @if($shop?->sp_location)<span>{{ $shop->sp_location }}</span>@endif
                @if($shop?->sp_phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $shop->sp_phone) }}">{{ $shop->sp_phone }}</a>@else<span>Hubungi kami selepas log masuk untuk bantuan tempahan.</span>@endif
            </section>
            <section class="landing-footer-booking">
                <h2>Tempah jahitan</h2>
                <p>Pilih servis dan mulakan tempahan jahitan anda.</p>
                <a href="{{ route('login.show') }}">Log masuk untuk tempah <span aria-hidden="true">→</span></a>
            </section>
        </div>

        <div class="landing-social-wrap">
            <span class="landing-social-label">PINTASAN</span>
            <ul class="landing-social" aria-label="Pintasan JahitCo">
                <li style="--i:#a955ff;--j:#ea51ff"><a href="{{ route('home') }}" aria-label="Utama"><span class="icon"><ion-icon name="home-outline"></ion-icon></span><span class="title">Utama</span></a></li>
                <li style="--i:#56CCF2;--j:#2F80ED"><a href="#cara-tempah" aria-label="Cara tempahan"><span class="icon"><ion-icon name="shirt-outline"></ion-icon></span><span class="title">Cara tempah</span></a></li>
                <li style="--i:#FF9966;--j:#FF5E62"><a href="{{ route('register.show') }}" aria-label="Tempah jahitan"><span class="icon"><ion-icon name="calendar-outline"></ion-icon></span><span class="title">Tempah</span></a></li>
                <li style="--i:#80FF72;--j:#7EE8FA"><a href="{{ route('login.show') }}" aria-label="Log masuk"><span class="icon"><ion-icon name="person-outline"></ion-icon></span><span class="title">Log masuk</span></a></li>
                <li style="--i:#ffa9c6;--j:#f434e2"><a href="#footer-contact" aria-label="Hubungi kedai"><span class="icon"><ion-icon name="call-outline"></ion-icon></span><span class="title">Hubungi</span></a></li>
            </ul>
        </div>

        <div class="landing-footer-bottom">
            <span>© {{ now()->year }} JahitCo. Hak cipta terpelihara.</span>
            <a href="#landing-home">Kembali ke atas ↑</a>
        </div>
    </div>
</footer>

<script>
(function () {
    const root = document.documentElement;
    root.classList.add('landing-page-motion');
    const elements = document.querySelectorAll('[data-reveal]');
    if (!('IntersectionObserver' in window)) {
        elements.forEach((element) => element.classList.add('is-visible'));
        return;
    }
    const observer = new IntersectionObserver((entries, currentObserver) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            entry.target.classList.add('is-visible');
            currentObserver.unobserve(entry.target);
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
    elements.forEach((element) => observer.observe(element));
})();

(function () {
    var art  = document.querySelector('.hero-art');
    var hero = document.querySelector('.hero');
    if (!art || !hero) return;

    // tilt only on desktop with a real mouse, and only if motion is allowed
    if (!window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    hero.addEventListener('mousemove', function (e) {
        var r  = art.getBoundingClientRect();
        var mx = ((e.clientX - r.left) / r.width  - 0.5) * 2;   // -1 .. 1
        var my = ((e.clientY - r.top)  / r.height - 0.5) * 2;   // -1 .. 1
        art.style.setProperty('--mx', Math.max(-1, Math.min(1, mx)).toFixed(3));
        art.style.setProperty('--my', Math.max(-1, Math.min(1, my)).toFixed(3));
    });

    hero.addEventListener('mouseleave', function () {
        art.style.setProperty('--mx', 0);
        art.style.setProperty('--my', 0);
    });
})();
</script>
<script type="module" src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
<script nomodule src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>
<script>
(() => {
    const menu = document.querySelector('.landing-mobile-menu');
    if (!menu) return;
    menu.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => { menu.open = false; });
    });
    document.addEventListener('click', (event) => {
        if (menu.open && !menu.contains(event.target)) menu.open = false;
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menu.open) {
            menu.open = false;
            menu.querySelector('summary').focus();
        }
    });
    window.matchMedia('(max-width: 1100px)').addEventListener('change', (event) => {
        if (!event.matches) menu.open = false;
    });
})();
</script>
@endsection
