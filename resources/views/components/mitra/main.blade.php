<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Bakti Mitra - {{ $titlex ?? 'Dashboard' }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/style-mitra.css') }}">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>

<body class="theme-mitra">
    {{-- Kumpulan ikon SVG --}}
    <svg width="0" height="0" style="position:absolute">
        <symbol id="i-home" viewBox="0 0 24 24">
            <path d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5.5v-6h-5v6H4a1 1 0 0 1-1-1z" />
        </symbol>
        <symbol id="i-user" viewBox="0 0 24 24">
            <circle cx="12" cy="8" r="4" />
            <path d="M4 21c1-4 4-6 8-6s7 2 8 6" />
        </symbol>
        <symbol id="i-doc" viewBox="0 0 24 24">
            <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z" />
            <path d="M14 3v5h5" />
        </symbol>
        <symbol id="i-alarm" viewBox="0 0 24 24">
            <circle cx="12" cy="13" r="7.5" />
            <path d="M12 9.5v3.8l2.5 1.5M5 4.5L3 6.5M19 4.5l2 2M10 3h4" />
        </symbol>
        <symbol id="i-pin" viewBox="0 0 24 24">
            <path d="M12 21s6-5.5 6-10.5a6 6 0 1 0-12 0C6 15.5 12 21 12 21z" />
            <circle cx="12" cy="10.5" r="2.2" />
        </symbol>
        <symbol id="i-table" viewBox="0 0 24 24">
            <rect x="3" y="4" width="18" height="16" rx="2.5" />
            <path d="M3 10h18M9 4v16" />
        </symbol>
        <symbol id="i-download" viewBox="0 0 24 24">
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
            <path d="M7 10l5 5 5-5" />
            <path d="M12 15V3" />
        </symbol>
        <symbol id="i-left" viewBox="0 0 24 24">
            <path d="M15 6l-6 6 6 6" />
        </symbol>
        <symbol id="i-down" viewBox="0 0 24 24">
            <path d="M6 9l6 6 6-6" />
        </symbol>
        <symbol id="i-search" viewBox="0 0 24 24">
            <circle cx="11" cy="11" r="7" />
            <path d="M21 21l-4-4" />
        </symbol>
        <symbol id="i-bell" viewBox="0 0 24 24">
            <path d="M6 17V11a6 6 0 0112 0v6l2 2H4zM10 21h4" />
        </symbol>
        <symbol id="i-cal" viewBox="0 0 24 24">
            <rect x="3" y="5" width="18" height="16" rx="3" />
            <path d="M3 10h18M8 3v4M16 3v4" />
        </symbol>
        <symbol id="i-chart" viewBox="0 0 24 24">
            <path d="M3 3v18h18M7 15l4-5 3 3 5-6" />
        </symbol>
        <symbol id="i-ring" viewBox="0 0 24 24">
            <path d="M12 3a9 9 0 109 9" />
        </symbol>
        <symbol id="i-list" viewBox="0 0 24 24">
            <path d="M10 6h11M10 12h11M10 18h11M3 6l1.5 1.5L7 5M3 12l1.5 1.5L7 11M3 18l1.5 1.5L7 17" />
        </symbol>
        <symbol id="i-logout" viewBox="0 0 24 24">
            <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9" />
        </symbol>
        <symbol id="i-users" viewBox="0 0 24 24">
            <circle cx="9" cy="8" r="3.5" />
            <path d="M2 20c.6-3.5 3.2-5.5 7-5.5s6.4 2 7 5.5" />
            <path d="M15.5 4.8a3.5 3.5 0 010 6.4M18 14.8c2 .7 3.6 2.4 4 5.2" />
        </symbol>
        <symbol id="i-filter" viewBox="0 0 24 24">
            <path d="M4 6h16" />
            <path d="M7 12h10" />
            <path d="M10 18h4" />
        </symbol>
        <symbol id="i-cash" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
            stroke-linecap="round" stroke-linejoin="round">
            <rect x="2" y="5" width="20" height="14" rx="2" />
            <line x1="2" y1="12" x2="5" y2="12" />
            <line x1="19" y1="12" x2="22" y2="12" />
            <circle cx="12" cy="12" r="2.5" />
        </symbol>
    </svg>

    <div class="mobile-nav-overlay" id="mobileNavOverlay"></div>

    <div class="app has-mobile-drawer" id="app">
        <aside class="sidebar">
            <div class="sidebar-topbar">
                <div class="logo">
                    <img class="long" src="{{ asset('images/Logo Bakti Mitra Long Hitam.png') }}" alt="Bakti Mitra">
                    <img class="short" src="{{ asset('images/Logo Bakti Mitra Short Hitam.png') }}" alt="Bakti Mitra">
                </div>

                <button type="button" class="mobile-menu-btn" id="mobileNavOpen" aria-label="Buka menu navigasi"
                    aria-controls="mobileNavDrawer" aria-expanded="false">
                    <svg viewBox="0 0 24 24">
                        <path d="M4 7h16M4 12h16M4 17h16" />
                    </svg>
                </button>
            </div>

            <div class="sidebar-drawer" id="mobileNavDrawer" aria-hidden="false">
                <div class="mobile-drawer-head">
                    <img src="{{ asset('images/Logo Bakti Mitra Long Hitam.png') }}" alt="Bakti Mitra"
                        class="mobile-drawer-logo">
                    <button type="button" class="mobile-menu-btn" id="mobileNavClose" aria-label="Tutup menu">
                        <svg viewBox="0 0 24 24">
                            <path d="M18 6L6 18M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <nav class="menu">
                    <x-admin.list-sidebar :href="route('mitra.dashboard')" title="Dashboard" :active="request()->routeIs('mitra.dashboard')">
                        <svg>
                            <use href="#i-home" />
                        </svg><span class="label">Dashboard</span>
                    </x-admin.list-sidebar>

                    <x-admin.list-sidebar :href="route('mitra.tugas')" title="Daftar Tugas" :active="request()->routeIs('mitra.tugas*')">
                        <svg>
                            <use href="#i-list" />
                        </svg><span class="label">Daftar Tugas</span>
                    </x-admin.list-sidebar>

                    <x-admin.list-sidebar :href="route('mitra.kontrak')" title="Kontrak Saya" :active="request()->routeIs('mitra.kontrak*')">
                        <svg>
                            <use href="#i-doc" />
                        </svg><span class="label">Kontrak Saya</span>
                    </x-admin.list-sidebar>
                </nav>

                @php
                    $user = auth()->user();
                    $roleTeks = match (strtolower((string) ($user?->role ?? 'mitra'))) {
                        'admin' => 'Admin',
                        'ppk' => 'PPK',
                        'koordinator' => 'Koordinator',
                        default => 'Mitra',
                    };
                @endphp

                <div class="sidebar-bottom" id="sidebarBottom">
                    {{-- Menu kapsul melayang saat mode desktop collapsed --}}
                    <div class="sidebar-collapsed-menu" id="sidebarCollapsedMenu">
                        <button type="button" class="drawer-circle-btn lock" data-open-password-modal
                            title="Ubah Password" aria-label="Ubah Password">
                            <svg viewBox="0 0 24 24">
                                <rect x="4" y="11" width="16" height="10" rx="2.5" />
                                <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                            </svg>
                        </button>

                        <button type="button" class="drawer-circle-btn logout" data-logout-trigger
                            title="Logout" aria-label="Logout">
                            <svg>
                                <use href="#i-logout" />
                            </svg>
                        </button>

                        <button type="button" class="drawer-circle-btn close" id="userDrawerClose"
                            title="Tutup menu akun" aria-label="Tutup menu akun">
                            <svg viewBox="0 0 24 24">
                                <path d="M6 9l6 6 6-6" />
                            </svg>
                        </button>
                    </div>

                    <div class="sidebar-user">
                        <div class="sidebar-user-info" title="{{ $user?->name }}">
                            <div class="sidebar-avatar">
                                {{ strtoupper(substr($user?->name ?? 'M', 0, 1)) }}
                            </div>
                            <div class="sidebar-user-meta">
                                <strong class="sidebar-user-name">{{ $user?->name ?? 'Mitra' }}</strong>
                                <span class="sidebar-user-id">{{ $roleTeks }}</span>
                            </div>
                        </div>

                        <div class="sidebar-user-actions">
                            <button type="button" class="sidebar-lock-btn" data-open-password-modal
                                title="Ubah Password" aria-label="Ubah Password">
                                <svg viewBox="0 0 24 24">
                                    <rect x="4" y="11" width="16" height="10" rx="2.5" />
                                    <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                                </svg>
                            </button>

                            <button type="button" class="logout-btn" data-logout-trigger title="Logout">
                                <span class="label">Logout</span>
                                <svg>
                                    <use href="#i-logout" />
                                </svg>
                            </button>

                            <button type="button" class="sidebar-drawer-toggle" id="userDrawerToggle"
                                title="Menu Akun" aria-label="Menu Akun" aria-expanded="false">
                                <svg viewBox="0 0 24 24">
                                    <path d="M18 15l-6-6-6 6" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button type="button" class="sidebar-collapse" id="toggle" aria-label="Perkecil sidebar"
                        aria-expanded="true">
                        <span class="label" id="toggleLabel">Perkecil</span>
                        <svg viewBox="0 0 24 24">
                            <rect x="3" y="4" width="18" height="16" rx="3" />
                            <path d="M9 4v16" />
                        </svg>
                    </button>
                </div>
            </div>
        </aside>

        <main {{ $attributes }}>
            {{ $slot }}
        </main>
    </div>

    <form id="logout-form" method="POST" action="{{ route('logout') }}" style="display:none">
        @csrf
    </form>

    <script>
        (function() {
            const app = document.getElementById('app');
            const btn = document.getElementById('toggle');
            const sidebarBottom = document.getElementById('sidebarBottom');
            const drawerToggle = document.getElementById('userDrawerToggle');
            const drawerClose = document.getElementById('userDrawerClose');

            /* Mobile drawer navigasi */
            const mobileOpen = document.getElementById('mobileNavOpen');
            const mobileClose = document.getElementById('mobileNavClose');
            const mobileOverlay = document.getElementById('mobileNavOverlay');
            const mobileDrawer = document.getElementById('mobileNavDrawer');

            function setMobileNav(open) {
                if (!app) return;
                app.classList.toggle('mobile-nav-open', open);
                mobileOpen?.setAttribute('aria-expanded', String(open));
                document.body.style.overflow = open ? 'hidden' : '';
            }

            mobileOpen?.addEventListener('click', () => setMobileNav(true));
            mobileClose?.addEventListener('click', () => setMobileNav(false));
            mobileOverlay?.addEventListener('click', () => setMobileNav(false));
            mobileDrawer?.querySelectorAll('a').forEach(a => {
                a.addEventListener('click', () => setMobileNav(false));
            });

            document.addEventListener('keydown', e => {
                if (e.key === 'Escape' && app?.classList.contains('mobile-nav-open')) {
                    setMobileNav(false);
                }
            });

            window.addEventListener('resize', () => {
                if (window.innerWidth > 1000 && app?.classList.contains('mobile-nav-open')) {
                    setMobileNav(false);
                }
            });

            document.querySelectorAll('[data-open-password-modal]').forEach(el => {
                el.addEventListener('click', () => setMobileNav(false));
            });

            /* Konfirmasi popup sebelum logout */
            document.querySelectorAll('[data-logout-trigger]').forEach(el => {
                el.addEventListener('click', async () => {
                    setMobileNav(false);
                    sidebarBottom?.classList.remove('drawer-open');
                    const teks = 'Anda akan keluar dari akun ini dan perlu login kembali untuk mengakses sistem.';
                    const lanjut = typeof popup === 'function' ?
                        await popup({
                            jenis: 'logout',
                            judul: 'Yakin ingin logout?',
                            pesan: teks,
                            tombolOk: 'Ya, logout',
                            tombolBatal: 'Batal'
                        }) :
                        confirm('Yakin ingin logout?');

                    if (lanjut) {
                        document.getElementById('logout-form')?.submit();
                    }
                });
            });

            /* Toggle kapsul akun saat mode collapsed (desktop) */
            drawerToggle?.addEventListener('click', e => {
                e.stopPropagation();
                const open = sidebarBottom?.classList.toggle('drawer-open');
                drawerToggle.setAttribute('aria-expanded', String(Boolean(open)));
            });

            drawerClose?.addEventListener('click', () => {
                sidebarBottom?.classList.remove('drawer-open');
                drawerToggle?.setAttribute('aria-expanded', 'false');
            });

            document.addEventListener('click', e => {
                if (sidebarBottom?.classList.contains('drawer-open') && !sidebarBottom.contains(e.target)) {
                    sidebarBottom.classList.remove('drawer-open');
                    drawerToggle?.setAttribute('aria-expanded', 'false');
                }
            });

            /* Toggle sidebar panjang <-> pendek (desktop) */
            function setCollapsed(state) {
                if (!app) return;
                app.classList.toggle('collapsed', state);
                btn?.setAttribute('aria-expanded', String(!state));
                btn?.setAttribute('aria-label', state ? 'Perbesar sidebar' : 'Perkecil sidebar');
                if (!state) {
                    sidebarBottom?.classList.remove('drawer-open');
                    drawerToggle?.setAttribute('aria-expanded', 'false');
                }
                try {
                    localStorage.setItem('sidebarCollapsed', state ? '1' : '0');
                } catch (e) {}
            }

            btn?.addEventListener('click', () => {
                setCollapsed(!app.classList.contains('collapsed'));
            });

            try {
                if (localStorage.getItem('sidebarCollapsed') === '1') setCollapsed(true);
            } catch (e) {}
        })();
    </script>

    <x-popup />
    <x-password-modal />
    @stack('scripts')
</body>

</html>
