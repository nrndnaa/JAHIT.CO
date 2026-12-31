<!doctype html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'JahitCo') · JahitCo</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Fraunces:ital,wght@0,500;0,600;1,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/jahitco.css') }}?v={{ filemtime(public_path('css/jahitco.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/responsive.css') }}?v={{ filemtime(public_path('css/responsive.css')) }}">
    <style>
        /* ============ ROLE THEMES ============ */
        body.role-tailor {
            --sb-from: #ffffff;
            --sb-to: #e8f0e9;
            --accent: #52745f;
            --accent-2: #789681;
            --accent-soft: rgba(82,116,95,.16);
            --accent-faint: rgba(82,116,95,.045);
            --on-accent: #ffffff;
            --sb-text: #26362c;
            --sb-muted: #718176;
            --page-tint: rgba(238,240,236,.88);
            --line: #d9ddd7;
        }
        body.role-customer {
            --sb-from: #ffffff;
            --sb-to: #f3e9dd;
            --accent: #a8703a;
            --accent-2: #c29468;
            --accent-soft: rgba(168,112,58,.16);
            --accent-faint: rgba(168,112,58,.045);
            --on-accent: #ffffff;
            --sb-text: #3a2c22;
            --sb-muted: #8f7a67;
            --page-tint: rgba(250,246,241,.85);
            --line: #e7ddd2;
        }

        /* ================= SIDEBAR ================= */
        body .sidebar {
            background: linear-gradient(160deg, var(--sb-from) 0%, color-mix(in srgb, var(--sb-from) 70%, var(--sb-to)) 42%, var(--sb-to) 100%);
            color: var(--sb-text);
            border-right: 1px solid color-mix(in srgb, var(--sb-to) 75%, var(--line));
            box-shadow: 8px 0 28px -20px rgba(29,42,38,.24);
        }
        body .sidebar .sidebar-head { padding: 2px 2px 16px; margin-bottom: 8px; border-bottom: 1px solid color-mix(in srgb, var(--sb-muted) 18%, transparent); }
        body .sidebar .brand { color: var(--sb-text); text-decoration: none; }
        body .sidebar .brand small { color: var(--sb-muted); letter-spacing: .18em; }
        body .sidebar .brand-light { color: var(--accent); }
        body .sidebar .brand-mark {
            background: linear-gradient(135deg, var(--accent), var(--accent-2));
            color: var(--on-accent);
            font-weight: 700;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(29,42,38,.12);
        }
        body .sidebar .sidebar-toggle {
            background: rgba(255,255,255,.7);
            color: var(--sb-text);
            border: 1px solid color-mix(in srgb, var(--sb-muted) 24%, transparent);
            border-radius: 10px;
            transition: background .15s, border-color .15s, transform .15s;
        }
        body .sidebar .sidebar-toggle:hover { background: #fff; border-color: var(--accent); }
        body .sidebar .sidebar-toggle:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }

        body .sidebar .nav-label {
            color: var(--sb-muted);
            font-size: 11px; font-weight: 700; letter-spacing: .16em;
            margin: 18px 0 7px; padding-left: 12px;
        }
        body .sidebar nav { display: flex; flex-direction: column; gap: 3px; }
        body .sidebar .nav-link {
            display: flex; align-items: center; gap: 12px;
            color: var(--sb-text);
            border: 1px solid transparent; border-radius: 12px; padding: 9px 12px;
            text-decoration: none; font-weight: 500; position: relative;
            transition: background .15s, color .15s, border-color .15s, transform .15s;
        }
        body .sidebar .nav-link i {
            font-style: normal;
            width: 30px; height: 30px; flex: 0 0 30px;
            display: inline-grid; place-items: center;
            border-radius: 8px;
            background: rgba(255,255,255,.68);
            border: 1px solid color-mix(in srgb, var(--sb-muted) 12%, transparent);
            color: var(--sb-muted);
            font-size: 14px;
            transition: background .15s, color .15s;
        }
        body .sidebar .nav-link:hover { background: rgba(255,255,255,.72); border-color: color-mix(in srgb, var(--accent) 20%, transparent); color: var(--sb-text); }
        body .sidebar .nav-link:hover i { background: #fff; border-color: color-mix(in srgb, var(--accent) 28%, transparent); color: var(--accent); }
        body .sidebar .nav-link.active {
            background: linear-gradient(90deg, var(--accent-soft), var(--accent-faint));
            border-color: color-mix(in srgb, var(--accent) 24%, transparent);
            color: var(--sb-text);
        }
        body .sidebar .nav-link.active::before {
            content: ''; position: absolute; left: -12px; top: 8px; bottom: 8px;
            width: 4px; border-radius: 0 4px 4px 0; background: var(--accent);
        }
        body .sidebar .nav-link.active i { background: var(--accent); color: var(--on-accent); }

        body .sidebar .sidebar-bottom {
            display: flex; flex-direction: column; align-items: stretch; gap: 9px;
            margin-top: auto;
            background: transparent; border: 0; border-radius: 0; padding: 0;
        }
        body .sidebar .sidebar-user-info {
            display: flex; align-items: center; gap: 10px; width: 100%; min-width: 0; box-sizing: border-box;
            padding: 11px 12px; background: rgba(255,255,255,.72);
            border: 1px solid color-mix(in srgb, var(--sb-muted) 18%, transparent); border-radius: 14px;
        }
        body .sidebar .avatar {
            background: linear-gradient(135deg, var(--accent), var(--accent-2));
            color: var(--on-accent); font-weight: 700;
        }
        body .sidebar .user-chip b { color: var(--sb-text); }
        body .sidebar .user-chip small { color: var(--sb-muted); }
        body .sidebar .logout {
            display: flex; align-items: center; justify-content: center; gap: 9px; width: 100%; min-height: 40px;
            background: #171719; color: #f5f4f1; border: 1px solid #2a2a2d; border-radius: 11px; cursor: pointer;
            font: 600 13px 'DM Sans', sans-serif;
            box-shadow: 0 2px 5px rgba(15,20,16,.12);
            transition: background .2s ease, color .2s ease, border-color .2s ease, box-shadow .2s ease, transform .2s ease;
        }
        body .sidebar .logout svg { width: 16px; height: 16px; transition: transform .2s ease; }
        body .sidebar .logout:hover {
            background: linear-gradient(135deg, #263c30, #365745); color: #fff;
            border-color: #53745f; box-shadow: 0 6px 16px rgba(20,35,25,.22); transform: translateY(-1px);
        }
        body .sidebar .logout:hover svg { transform: translateX(2px); }
        body .sidebar .logout:active { transform: translateY(0); box-shadow: 0 2px 5px rgba(15,20,16,.16); }
        body .sidebar .logout:focus-visible { outline: 3px solid color-mix(in srgb, var(--accent) 48%, transparent); outline-offset: 2px; }
        @media (prefers-reduced-motion: reduce) {
            body .sidebar .logout, body .sidebar .logout svg { transition: none; }
        }

        .nav-pill {
            margin-left: auto; min-width: 20px; padding: 1px 7px;
            border-radius: 999px; background: #d64545; color: #fff;
            font-size: 11px; font-weight: 700; text-align: center;
            box-shadow: 0 0 0 3px rgba(214,69,69,.22);
        }
        body.sidebar-collapsed .nav-pill { display: none; }

        /* ================= HEADER ================= */
        body .topbar {
            position: sticky; top: 0; z-index: 20;
            background: var(--page-tint);
            backdrop-filter: saturate(160%) blur(12px);
            -webkit-backdrop-filter: saturate(160%) blur(12px);
            border-bottom: 1px solid var(--line);
        }
        body .topbar .eyebrow { color: var(--accent-2); font-weight: 700; letter-spacing: .16em; }
        body .topbar .top-title {
            font-family: 'Fraunces', serif; font-weight: 600;
            font-size: 28px; line-height: 1.15; color: #1c1c1c;
        }
        body .topbar .mobile-menu-toggle { background: #fff; border: 1px solid var(--line); border-radius: 12px; }

        .top-user { display: flex; align-items: center; gap: 14px; }
        body .top-user .top-user-meta {
            padding: 6px 14px; border: 1px solid var(--line);
            border-radius: 12px; background: #fff; line-height: 1.25;
        }
        body .top-user .top-user-meta small { display: block; color: #8a857c; font-size: 11px; }
        body .top-user .top-user-meta strong { font-size: 13px; }
        body .top-user .top-user-name { line-height: 1.25; }
        body .top-user .top-user-name strong { display: block; font-size: 14px; }
        body .top-user .top-user-name small { color: #8a857c; }
        body .top-user .avatar.small {
            background: linear-gradient(135deg, var(--accent), var(--accent-2));
            color: var(--on-accent); font-weight: 700;
            box-shadow: 0 0 0 3px #fff, 0 0 0 4px var(--line);
        }

        .top-bell {
            position: relative; display: inline-flex; align-items: center; justify-content: center;
            width: 42px; height: 42px; border-radius: 14px;
            border: 1px solid var(--line); background: #fff; color: #1c1c1c;
            text-decoration: none;
            transition: background .15s, transform .15s, box-shadow .15s;
        }
        .top-bell:hover { background: var(--accent-faint); transform: translateY(-1px); box-shadow: 0 6px 14px rgba(0,0,0,.08); }
        .top-bell.active { background: var(--sb-from); color: #fff; border-color: var(--sb-from); }
        .top-bell svg { width: 19px; height: 19px; }
        .top-bell .dot {
            position: absolute; top: -6px; right: -6px;
            min-width: 18px; height: 18px; padding: 0 5px; border-radius: 999px;
            background: #d64545; color: #fff;
            font-size: 11px; font-weight: 700; line-height: 18px; text-align: center;
            border: 2px solid #fff; box-sizing: content-box;
        }

        @media (max-width: 900px) {
            body .topbar .top-title { font-size: 25px; }
            body .top-user .top-user-meta,
            body .top-user .top-user-name { display: none; }
            body .topbar .top-user { flex: 0 0 auto; min-width: 0; }
            body .topbar .top-profile {
                display: flex !important; flex-direction: row; align-items: center; justify-content: center;
                flex: 0 0 40px; width: 40px; min-width: 40px; max-width: 40px; height: 40px;
                padding: 0 !important; overflow: hidden;
            }
            body .topbar .top-profile .top-user-name { display: none !important; }
        }
    </style>
</head>
<body class="{{ auth()->check() && auth()->user()->u_role === 'tailor' ? 'role-tailor' : 'role-customer' }}">
@if (auth()->check())
    @php($isTailor = auth()->user()->u_role === 'tailor')
    @php($unreadNotif = \Illuminate\Support\Facades\DB::table('notifications')->where('user_id', auth()->id())->where('n_isRead', 0)->count())
    <aside class="sidebar" id="app-sidebar">
        <div class="sidebar-head">
            <a class="brand" href="{{ route('dashboard') }}">
                <span class="brand-mark">J</span>
                <span>jahit<span class="brand-light">co.</span><small>ATELIER ONLINE</small></span>
            </a>
            <button class="sidebar-toggle" type="button" data-sidebar-toggle aria-label="Tutup menu sisi" aria-controls="app-sidebar" aria-expanded="true" title="Tutup menu sisi"><span aria-hidden="true">‹</span></button>
        </div>

        <div class="nav-label">MENU</div>
        <nav>
            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><i>⌂</i>Dashboard</a>

            @if ($isTailor)
                <a class="nav-link {{ request()->routeIs('tailor.customers.*') ? 'active' : '' }}" href="{{ route('tailor.customers.index') }}"><i>♙</i>Urus pelanggan</a>
                <a class="nav-link {{ request()->routeIs('tailor.bookings.*') ? 'active' : '' }}" href="{{ route('tailor.bookings.index') }}"><i>▤</i>Permintaan tempahan</a>
                <a class="nav-link {{ request()->routeIs('tailor.orders.*') ? 'active' : '' }}" href="{{ route('tailor.orders.index') }}"><i>◷</i>Pesanan</a>
                <a class="nav-link {{ request()->routeIs('tailor.services.*') ? 'active' : '' }}" href="{{ route('tailor.services.index') }}"><i>✂</i>Katalog Servis</a>
                <a class="nav-link {{ request()->routeIs('tailor.measurements.*') ? 'active' : '' }}" href="{{ route('tailor.measurements.index') }}"><i>⌖</i>Ukuran</a>
            @else
                <a class="nav-link {{ request()->routeIs('bookings.create') ? 'active' : '' }}" href="{{ route('bookings.create') }}"><i>＋</i>Tempah jahitan</a>
                <a class="nav-link {{ request()->routeIs('bookings.index', 'bookings.show') ? 'active' : '' }}" href="{{ route('bookings.index') }}"><i>◷</i>Pesanan saya</a>
                <a class="nav-link {{ request()->routeIs('tracking.*') ? 'active' : '' }}" href="{{ route('tracking.index') }}"><i>➤</i>Jejak pesanan</a>
            @endif
        </nav>

        @if ($isTailor)
            <div class="nav-label">JADUAL</div>
            <nav>
                <a class="nav-link {{ request()->routeIs('tailor.slots.*') ? 'active' : '' }}" href="{{ route('tailor.slots.index') }}"><i>◔</i>Slot masa</a>
                <a class="nav-link {{ request()->routeIs('tailor.appointments.*') ? 'active' : '' }}" href="{{ route('tailor.appointments.index') }}"><i>▦</i>Slot tempahan</a>
            </nav>

            <div class="nav-label">KEWANGAN</div>
            <nav>
                <a class="nav-link {{ request()->routeIs('tailor.payments.*') ? 'active' : '' }}" href="{{ route('tailor.payments.index') }}"><i>⇄</i>Sejarah transaksi</a>
                <a class="nav-link {{ request()->routeIs('tailor.reports.*') ? 'active' : '' }}" href="{{ route('tailor.reports.index') }}"><i>▥</i>Laporan</a>
            </nav>
        @endif

        <div class="nav-label">LAIN-LAIN</div>
        <nav>
            <a class="nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}" href="{{ route('notifications.index') }}"><i>◈</i>Notifikasi @if($unreadNotif > 0)<span class="nav-pill">{{ $unreadNotif > 99 ? '99+' : $unreadNotif }}</span>@endif</a>
            <a class="nav-link {{ request()->routeIs('announcements.*') ? 'active' : '' }}" href="{{ route('announcements.index') }}"><i>◉</i>Pengumuman</a>
            <a class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.show') }}"><i>☺</i>Profil</a>
        </nav>

        <div class="sidebar-bottom">
            <div class="sidebar-user-info">
                <div class="avatar">{{ strtoupper(substr(auth()->user()->u_name, 0, 1)) }}</div>
                <div class="user-chip">
                    <b>{{ auth()->user()->u_name }}</b>
                    <small>{{ $isTailor ? 'Tukang jahit' : 'Pelanggan' }}</small>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="logout" type="submit" title="Log keluar" aria-label="Log keluar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>
                    <span>Logout</span>
                </button>
            </form>
        </div>
    </aside>

    <main class="main">
       <header class="topbar">
    <div class="topbar-inner">
        <button class="mobile-menu-toggle" type="button" data-sidebar-toggle aria-label="Buka menu" aria-controls="app-sidebar" aria-expanded="false" title="Buka menu"><span aria-hidden="true">☰</span></button>

        <div class="top-heading">
            <div class="top-title">@yield('heading', 'Selamat datang')</div>
            <span class="top-date">{{ now()->locale('ms')->translatedFormat('l, j F Y') }}</span>
        </div>

        <div class="top-user">
            <a href="{{ route('notifications.index') }}" class="top-bell {{ request()->routeIs('notifications.*') ? 'active' : '' }}" title="Notifikasi" aria-label="Notifikasi">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                @if($unreadNotif > 0)<span class="dot">{{ $unreadNotif > 99 ? '99+' : $unreadNotif }}</span>@endif
            </a>
            <a href="{{ route('profile.show') }}" class="top-profile" title="Profil">
                <span class="avatar small">{{ strtoupper(substr(auth()->user()->u_name, 0, 1)) }}</span>
                <span class="top-user-name">
                    <strong>{{ auth()->user()->u_name }}</strong>
                    <small>{{ $isTailor ? 'Atelier' : 'Pelanggan' }}</small>
                </span>
            </a>
            <form method="POST" action="{{ route('logout') }}" class="top-logout-form">
                @csrf
                <button type="submit" class="top-logout" title="Log keluar" aria-label="Log keluar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>
                </button>
            </form>
        </div>
    </div>
</header>

        <section class="content">
            @if (session('success'))<div class="alert success">✓ {{ session('success') }}</div>@endif
            @if (session('error'))<div class="alert error">{{ session('error') }}</div>@endif
            @yield('content')
        </section>
    </main>
    <div class="idle-session-overlay" id="idleSessionOverlay" hidden>
        <section class="idle-session-dialog" role="dialog" aria-modal="true" aria-labelledby="idleSessionTitle" aria-describedby="idleSessionDescription">
            <div class="idle-session-icon" aria-hidden="true">◷</div>
            <h2 id="idleSessionTitle">Still there?</h2>
            <p id="idleSessionDescription">You’ll be logged out soon because there hasn’t been any activity.</p>
            <div class="idle-session-countdown" id="idleSessionCountdown" aria-live="off">01:00</div>
            <p class="idle-session-caption">Choose Stay to keep working.</p>
            <button type="button" class="idle-session-stay" id="idleSessionStay">Stay</button>
        </section>
    </div>
    <form id="idleSessionLogout" method="POST" action="{{ route('logout') }}" hidden>
        @csrf
    </form>
    <script>
        (() => {
            const body = document.body;
            const sidebar = document.getElementById('app-sidebar');
            const controls = document.querySelectorAll('[data-sidebar-toggle]');
            const mobile = window.matchMedia('(max-width: 900px)');
            const key = 'jahitco-sidebar-collapsed';
            const menuButton = document.querySelector('.mobile-menu-toggle');
            const closeButton = sidebar.querySelector('.sidebar-toggle');
            const sync = () => {
                const expanded = mobile.matches ? body.classList.contains('sidebar-open') : !body.classList.contains('sidebar-collapsed');
                sidebar.inert = mobile.matches && !expanded;
                controls.forEach((button) => {
                    button.setAttribute('aria-expanded', String(expanded));
                    const label = mobile.matches ? (expanded ? 'Tutup menu' : 'Buka menu') : (expanded ? 'Kecilkan menu sisi' : 'Besarkan menu sisi');
                    button.setAttribute('aria-label', label);
                    button.setAttribute('title', label);
                });
            };
            const closeMobileMenu = (restoreFocus = true) => {
                if (!body.classList.contains('sidebar-open')) return;
                body.classList.remove('sidebar-open');
                sync();
                if (restoreFocus && mobile.matches) menuButton.focus();
            };
            if (!mobile.matches && localStorage.getItem(key) === 'true') body.classList.add('sidebar-collapsed');
            controls.forEach((button) => button.addEventListener('click', () => {
                if (mobile.matches) {
                    if (body.classList.contains('sidebar-open')) {
                        closeMobileMenu();
                        return;
                    }
                    body.classList.add('sidebar-open');
                    sync();
                    closeButton.focus();
                }
                else {
                    body.classList.toggle('sidebar-collapsed');
                    localStorage.setItem(key, String(body.classList.contains('sidebar-collapsed')));
                }
                sync();
            }));
            sidebar.querySelectorAll('a').forEach((link) => {
                link.setAttribute('aria-label', link.textContent.trim().replace(/\s+/g, ' '));
                link.addEventListener('click', () => closeMobileMenu(false));
            });
            document.addEventListener('keydown', (event) => {
                if (!mobile.matches || !body.classList.contains('sidebar-open')) return;
                if (event.key === 'Escape') closeMobileMenu();
                if (event.key === 'Tab') {
                    const focusable = [...sidebar.querySelectorAll('a[href], button:not([disabled])')];
                    const first = focusable[0];
                    const last = focusable[focusable.length - 1];
                    if (event.shiftKey && document.activeElement === first) {
                        event.preventDefault();
                        last.focus();
                    } else if (!event.shiftKey && document.activeElement === last) {
                        event.preventDefault();
                        first.focus();
                    }
                }
            });
            document.addEventListener('click', (event) => {
                if (mobile.matches && body.classList.contains('sidebar-open') && !sidebar.contains(event.target) && !event.target.closest('[data-sidebar-toggle]')) closeMobileMenu();
            });
            mobile.addEventListener('change', () => {
                body.classList.remove('sidebar-open');
                body.classList.toggle('sidebar-collapsed', !mobile.matches && localStorage.getItem(key) === 'true');
                sync();
            });
            sync();
        })();

        (() => {
            const idleDelay = 60 * 1000;
            const warningDelay = 60 * 1000;
            const overlay = document.getElementById('idleSessionOverlay');
            const countdown = document.getElementById('idleSessionCountdown');
            const stayButton = document.getElementById('idleSessionStay');
            const logoutForm = document.getElementById('idleSessionLogout');
            if (!overlay || !countdown || !stayButton || !logoutForm) return;

            let idleTimer;
            let countdownTimer;
            let logoutAt = 0;
            let logoutStarted = false;
            let lastActivityAt = Date.now();
            let lastPointerActivityAt = 0;

            const formatTime = (milliseconds) => {
                const seconds = Math.max(0, Math.ceil(milliseconds / 1000));
                return String(Math.floor(seconds / 60)).padStart(2, '0') + ':' + String(seconds % 60).padStart(2, '0');
            };

            const logOut = () => {
                if (logoutStarted) return;
                logoutStarted = true;
                window.clearInterval(countdownTimer);
                stayButton.disabled = true;
                logoutForm.submit();
            };

            const updateCountdown = () => {
                const remaining = logoutAt - Date.now();
                countdown.textContent = formatTime(remaining);
                if (remaining <= 0) logOut();
            };

            const showWarning = () => {
                overlay.hidden = false;
                document.body.classList.add('idle-session-open');
                logoutAt = Date.now() + warningDelay;
                updateCountdown();
                countdownTimer = window.setInterval(updateCountdown, 250);
                stayButton.focus();
            };

            const resetIdleTimer = () => {
                if (!overlay.hidden) return;
                lastActivityAt = Date.now();
                window.clearTimeout(idleTimer);
                idleTimer = window.setTimeout(showWarning, idleDelay);
            };

            const scheduleFromLastActivity = () => {
                if (!overlay.hidden) return;
                window.clearTimeout(idleTimer);
                const remaining = idleDelay - (Date.now() - lastActivityAt);
                if (remaining <= 0) showWarning();
                else idleTimer = window.setTimeout(showWarning, remaining);
            };

            stayButton.addEventListener('click', () => {
                window.clearInterval(countdownTimer);
                overlay.hidden = true;
                document.body.classList.remove('idle-session-open');
                resetIdleTimer();
            });

            ['pointerdown', 'keydown', 'scroll', 'touchstart', 'input'].forEach((eventName) => {
                document.addEventListener(eventName, resetIdleTimer, { passive: true });
            });
            document.addEventListener('pointermove', () => {
                if (Date.now() - lastPointerActivityAt < 10000) return;
                lastPointerActivityAt = Date.now();
                resetIdleTimer();
            }, { passive: true });
            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) scheduleFromLastActivity();
            });

            resetIdleTimer();
        })();
    </script>
@else
    <main class="guest">
        @yield('content')
    </main>
@endif
<style>
    .faq-launcher {
        position: fixed; right: 24px; bottom: 24px; z-index: 40;
        display: inline-flex; align-items: center; gap: 9px;
        padding: 13px 19px; border: 0; border-radius: 999px;
        background: #1d2a26; color: #fff; font: 600 14px var(--font-body, 'DM Sans', sans-serif);
        box-shadow: 0 8px 24px rgba(29,42,38,.24); cursor: pointer;
        transition: transform .15s, box-shadow .15s;
    }
    .faq-launcher:hover { transform: translateY(-2px); box-shadow: 0 12px 28px rgba(29,42,38,.3); }
    .faq-launcher .faq-mark { display: grid; place-items: center; width: 22px; height: 22px; border: 1px solid rgba(255,255,255,.65); border-radius: 50%; font-size: 13px; }
    .faq-dialog {
        width: min(520px, calc(100vw - 32px)); max-height: min(680px, calc(100dvh - 48px));
        padding: 0; border: 1px solid #d9ddd7; border-radius: 22px; color: #1d2a26;
        background: #fff; box-shadow: 0 24px 80px rgba(20,32,27,.28); overflow: hidden;
    }
    .faq-dialog::backdrop { background: rgba(19,29,25,.48); backdrop-filter: blur(3px); }
    .faq-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; padding: 23px 24px 18px; background: #f2f5f1; border-bottom: 1px solid #e2e7e2; }
    .faq-head h2 { margin: 3px 0 0; font: 600 26px var(--font-display, 'Fraunces', Georgia, serif); }
    .faq-head p { margin: 4px 0 0; color: #6b7772; font-size: 13px; }
    .faq-close { display: grid; place-items: center; width: 36px; height: 36px; flex: 0 0 36px; border: 1px solid #d9ddd7; border-radius: 50%; background: #fff; color: #1d2a26; font-size: 21px; cursor: pointer; }
    .faq-list { padding: 8px 24px 22px; overflow-y: auto; max-height: calc(min(680px, 100dvh - 48px) - 115px); }
    .faq-list details { border-bottom: 1px solid #e8ece8; }
    .faq-category { margin: 18px 0 2px; color: #52745f; font-size: 11px; letter-spacing: .12em; text-transform: uppercase; }
    .faq-list summary { position: relative; padding: 16px 28px 16px 0; list-style: none; font-weight: 600; font-size: 14px; cursor: pointer; }
    .faq-list summary::-webkit-details-marker { display: none; }
    .faq-list summary::after { content: '+'; position: absolute; right: 2px; top: 12px; color: #52745f; font-size: 21px; font-weight: 400; }
    .faq-list details[open] summary::after { content: '−'; }
    .faq-list details p { margin: -4px 24px 16px 0; color: #68746e; font-size: 13px; line-height: 1.65; }
    @media (max-width: 600px) { .faq-launcher { right: 16px; bottom: 16px; padding: 12px 16px; } .faq-head { padding: 20px 20px 16px; } .faq-list { padding: 6px 20px 20px; } }
</style>
<style>
    .idle-session-overlay[hidden] { display:none; }
    .idle-session-overlay { position:fixed; inset:0; z-index:10000; display:grid; place-items:center; padding:20px; background:rgba(20,27,23,.55); backdrop-filter:blur(5px); }
    .idle-session-dialog { width:min(100%,420px); padding:34px 32px 30px; border:1px solid var(--line,#e1e4df); border-radius:22px; background:var(--paper,#fff); color:var(--ink,#24332b); text-align:center; box-shadow:0 24px 80px rgba(0,0,0,.24); }
    .idle-session-icon { display:grid; place-items:center; width:52px; height:52px; margin:0 auto 14px; border-radius:16px; background:var(--accent-soft,#e8eee9); color:var(--accent,#52745f); font-size:28px; }
    .idle-session-dialog h2 { margin:0; font:600 29px 'Fraunces',Georgia,serif; }
    .idle-session-dialog > p { margin:9px auto 0; max-width:31ch; color:var(--muted,#6b7772); font-size:14px; }
    .idle-session-countdown { margin-top:20px; color:var(--accent,#52745f); font-size:38px; font-weight:700; font-variant-numeric:tabular-nums; letter-spacing:.04em; }
    .idle-session-dialog .idle-session-caption { margin-top:0; font-size:12px; }
    .idle-session-stay { width:100%; margin-top:22px; padding:12px 18px; border:0; border-radius:12px; background:var(--accent,#52745f); color:var(--on-accent,#fff); font:600 15px var(--font-body,system-ui,sans-serif); cursor:pointer; transition:filter .15s ease,transform .15s ease; }
    .idle-session-stay:hover { filter:brightness(1.08); transform:translateY(-1px); }
    .idle-session-stay:focus-visible { outline:3px solid var(--accent-2,#789681); outline-offset:3px; }
    body.idle-session-open { overflow:hidden; }
    @media(prefers-reduced-motion:reduce) { .idle-session-stay { transition:none; } }
</style>
<button class="faq-launcher" type="button" aria-label="Soalan Lazim" aria-haspopup="dialog" aria-controls="faq-dialog" onclick="document.getElementById('faq-dialog').showModal()">
    <span class="faq-mark" aria-hidden="true">?</span><span class="faq-label">Soalan Lazim</span>
</button>
<dialog class="faq-dialog" id="faq-dialog" aria-labelledby="faq-title">
    <div class="faq-head">
        <div><span class="eyebrow">PUSAT BANTUAN</span><h2 id="faq-title">Soalan lazim</h2><p>Jawapan ringkas untuk urusan tempahan anda.</p></div>
        <button class="faq-close" type="button" aria-label="Tutup soalan lazim" onclick="document.getElementById('faq-dialog').close()">×</button>
    </div>
    <div class="faq-list">
        <h3 class="faq-category">Tempahan dan Perkhidmatan</h3>
        <details><summary>Bagaimanakah cara untuk membuat tempahan jahitan?</summary><p>Pilih perkhidmatan yang tersedia, tekan “Tempah Sekarang”, kemudian lengkapkan borang dengan maklumat pakaian sebelum menghantar permohonan.</p></details>
        <details><summary>Adakah tempahan saya disahkan secara automatik selepas dihantar?</summary><p>Tidak. Tempahan berstatus menunggu sehingga tukang jahit menyemak dan meluluskan atau menolak permohonan anda.</p></details>
        <details><summary>Bolehkah saya membatalkan tempahan?</summary><p>Pembatalan bergantung pada status tempahan dan polisi yang ditetapkan. Bagi tempahan yang telah diluluskan, hubungi tukang jahit melalui fungsi sembang.</p></details>
        <details><summary>Apakah yang berlaku jika tempahan saya ditolak?</summary><p>Tukang jahit akan memberikan sebab penolakan supaya anda mengetahui mengapa tempahan tidak dapat diterima.</p></details>
        <h3 class="faq-category">Pembayaran</h3>
        <details><summary>Adakah saya perlu membayar deposit sebelum jahitan bermula?</summary><p>Ia bergantung pada polisi pembayaran kedai. Tukang jahit boleh menetapkan pilihan deposit atau bayaran penuh.</p></details>
        <details><summary>Berapakah jumlah deposit yang perlu dibayar?</summary><p>Jumlah deposit akan dimaklumkan oleh tukang jahit apabila tempahan diluluskan.</p></details>
        <details><summary>Apakah kaedah pembayaran yang diterima?</summary><p>Kaedah pembayaran bergantung pada tetapan kedai. Kedai boleh menerima tunai, pembayaran QR atau kedua-duanya.</p></details>
        <details><summary>Bagaimanakah cara menghantar resit pembayaran?</summary><p>Jika anda membayar melalui QR, muat naik resit melalui bahagian pembayaran untuk pengesahan tukang jahit.</p></details>
        <h3 class="faq-category">Kain dan Ukuran Badan</h3>
        <details><summary>Adakah saya perlu menyediakan kain sendiri?</summary><p>Tidak semestinya. Anda boleh memilih kain yang disediakan tukang jahit atau membawa kain sendiri, bergantung pada pilihan yang tersedia.</p></details>
        <details><summary>Bolehkah saya menghantar kain menggunakan kurier?</summary><p>Ya, jika pilihan kurier tersedia. Pilih pilihan tersebut dan berikan maklumat kurier serta nombor penjejakan apabila diminta.</p></details>
        <details><summary>Bagaimanakah ukuran badan saya diambil?</summary><p>Ukuran boleh diambil di kedai atau menggunakan pakaian contoh yang dihantar oleh anda, bergantung pada kaedah pengukuran yang dipilih.</p></details>
        <details><summary>Apakah yang perlu saya lakukan jika ukuran tidak tepat?</summary><p>Hubungi tukang jahit melalui fungsi sembang dengan segera supaya ukuran boleh disemak sebelum proses jahitan diteruskan.</p></details>
        <h3 class="faq-category">Status Tempahan dan Pengambilan</h3>
        <details><summary>Bagaimanakah cara menyemak status tempahan?</summary><p>Log masuk ke akaun Jahit.Co dan buka bahagian “Tempahan Saya” untuk melihat perkembangan terkini tempahan.</p></details>
        <details><summary>Bagaimanakah saya tahu pakaian telah siap?</summary><p>Tukang jahit akan mengemas kini status tempahan apabila jahitan selesai dan pakaian sedia untuk diambil.</p></details>
        <details><summary>Bolehkah saya mengambil pakaian sendiri di kedai?</summary><p>Ya. Anda boleh memilih pengambilan sendiri dan membuat janji temu pada slot masa yang tersedia.</p></details>
        <details><summary>Bolehkah pakaian siap dihantar ke alamat saya?</summary><p>Ya, jika pilihan penghantaran tersedia. Anda perlu memberikan maklumat alamat penghantaran yang lengkap.</p></details>
        <h3 class="faq-category">Komunikasi</h3>
        <details><summary>Bagaimanakah cara menghubungi tukang jahit?</summary><p>Gunakan fungsi sembang dalam Jahit.Co untuk berkomunikasi terus dengan tukang jahit tentang tempahan atau pesanan anda.</p></details>
        <details><summary>Bolehkah saya meminta perubahan reka bentuk selepas membuat tempahan?</summary><p>Hubungi tukang jahit melalui fungsi sembang untuk membincangkan perubahan. Sebarang perubahan tertakluk pada persetujuan tukang jahit.</p></details>
    </div>
</dialog>
<script>
    (() => {
        const dialog = document.getElementById('faq-dialog');
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) dialog.close();
        });
    })();
</script>
<style>
    .interface-confirm { width:min(420px,calc(100vw - 32px)); padding:26px; border:1px solid #dce3dc; border-radius:20px; background:#fffdf8; color:#24332b; box-shadow:0 24px 70px rgba(20,32,27,.25); }
    .interface-confirm::backdrop { background:rgba(19,29,25,.48); backdrop-filter:blur(3px); }
    .interface-confirm h2 { margin:0 0 9px; font:600 25px var(--font-display,Georgia,serif); }
    .interface-confirm p { margin:0; color:#59675f; line-height:1.55; overflow-wrap:anywhere; }
    .interface-confirm-actions { display:flex; justify-content:flex-end; gap:10px; margin-top:23px; flex-wrap:wrap; }
    .interface-confirm-actions button { padding:10px 18px; border-radius:999px; border:1px solid #bfcbbf; background:transparent; color:#24332b; font:600 14px var(--font-body,system-ui,sans-serif); cursor:pointer; }
    .interface-confirm-actions .confirm-accept { background:#244335; color:white; border-color:#244335; }
</style>
<dialog class="interface-confirm" id="interface-confirm" aria-labelledby="interface-confirm-title" aria-describedby="interface-confirm-message">
    <h2 id="interface-confirm-title">Sahkan tindakan</h2>
    <p id="interface-confirm-message"></p>
    <form method="dialog" class="interface-confirm-actions">
        <button value="cancel" autofocus>Batal</button>
        <button value="confirm" class="confirm-accept">Sahkan</button>
    </form>
</dialog>
<script>
    (() => {
        const dialog = document.getElementById('interface-confirm');
        const message = document.getElementById('interface-confirm-message');
        let pending = null;
        const approved = new WeakSet();
        document.addEventListener('submit', event => {
            const form = event.target;
            if (!form.matches('form[data-confirm]') || approved.has(form)) return;
            event.preventDefault();
            pending = { form, submitter: event.submitter };
            message.textContent = form.dataset.confirm;
            dialog.returnValue = '';
            if (!dialog.open) dialog.showModal();
        });
        dialog.addEventListener('close', () => {
            const action = pending;
            pending = null;
            if (dialog.returnValue !== 'confirm' || !action) return;
            approved.add(action.form);
            try { action.form.requestSubmit(action.submitter || undefined); }
            finally { approved.delete(action.form); }
        });
    })();
</script>
<style>
    .password-field { position:relative; display:block; width:100%; }
    .password-field input { width:100%; box-sizing:border-box; padding-right:48px !important; }
    .password-toggle { position:absolute; right:8px; top:50%; transform:translateY(-50%); display:grid; place-items:center; width:34px; height:34px; padding:0; border:0; border-radius:8px; background:transparent; color:#62736a; cursor:pointer; }
    .password-toggle:hover { background:rgba(82,119,98,.12); color:#244335; }
    .password-toggle:focus-visible { outline:2px solid #527762; outline-offset:2px; }
    .password-toggle svg { width:21px; height:21px; }
</style>
<script>
    (() => {
        const eye = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>';
        const hiddenEye = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18M10.6 5.1A12 12 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.1 4.1M6.2 6.3A18 18 0 0 0 2 12s3.5 7 10 7a11 11 0 0 0 4-.7M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>';
        document.querySelectorAll('input[type="password"]').forEach(input => {
            const wrapper = document.createElement('span');
            wrapper.className = 'password-field';
            input.before(wrapper);
            wrapper.appendChild(input);
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'password-toggle';
            button.setAttribute('aria-label', 'Tunjukkan kata laluan');
            button.setAttribute('aria-pressed', 'false');
            button.innerHTML = hiddenEye;
            wrapper.appendChild(button);
            button.addEventListener('click', () => {
                const visible = input.type === 'password';
                input.type = visible ? 'text' : 'password';
                button.innerHTML = visible ? eye : hiddenEye;
                button.setAttribute('aria-label', visible ? 'Sembunyikan kata laluan' : 'Tunjukkan kata laluan');
                button.setAttribute('aria-pressed', String(visible));
            });
        });
    })();
</script>
</body>
</html>
