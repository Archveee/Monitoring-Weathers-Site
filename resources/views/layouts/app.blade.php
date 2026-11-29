<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — STAMET BMKG Sabang</title>

    {{-- Anti-FOUC Theme Script --}}
    <script>
        (function () {
            const theme = localStorage.getItem('theme') || 'dark';
            const isDark = theme === 'dark' || (theme === 'auto' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', isDark);
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        @keyframes navWaveFront {
            0% { transform: translate3d(0, 0, 0); }
            100% { transform: translate3d(-50%, 0, 0); }
        }

        @keyframes navWaveBack {
            0% { transform: translate3d(-50%, 0, 0); }
            100% { transform: translate3d(0, 0, 0); }
        }

        @keyframes navLiquidFillMount {
            0% {
                transform: translate3d(0, 118%, 0);
            }
            100% {
                transform: translate3d(0, 0%, 0);
            }
        }

        @keyframes navWaveCalmDown {
            0% {
                opacity: 1;
                transform: translate3d(0, 0, 0) scaleY(1);
            }
            100% {
                opacity: 0;
                transform: translate3d(0, 4px, 0) scaleY(0.2);
            }
        }

        .nav-liquid-link {
            position: relative;
            overflow: hidden;
            isolation: isolate;
            -webkit-tap-highlight-color: transparent;
        }

        /* Kontainer cairan bergerak murni lewat GPU translate3d (60/120fps) */
        .nav-liquid-chamber {
            position: absolute;
            inset: 0;
            z-index: 0;
            pointer-events: none;
            will-change: transform;
            backface-visibility: hidden;
            transform: translate3d(0, 122%, 0);
            transition: transform 0.48s cubic-bezier(0.22, 1, 0.36, 1);
        }

        /* Badan air penuh gradasi Cyan -> Indigo -> Fuchsia */
        .nav-liquid-body {
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg, #06b6d4 0%, #6366f1 50%, #d946ef 100%);
        }

        /* Hover lembut: riak air naik tipis di dasar kapsul */
        .nav-liquid-link:not(.is-active):not(.is-filling):hover .nav-liquid-chamber {
            transform: translate3d(0, 82%, 0);
            transition-duration: 0.42s;
        }

        /* Tekan aktif (active press feedback) */
        .nav-liquid-link:active {
            transform: scale(0.985);
        }

        /* Saat diklik: air naik mengisi penuh kapsul dengan kurva fluida halus */
        .nav-liquid-link.is-filling .nav-liquid-chamber {
            transform: translate3d(0, 0%, 0) !important;
            transition: transform 0.46s cubic-bezier(0.22, 1, 0.36, 1) !important;
        }

        /* Menu aktif sebelumnya: air surut turun secara bersamaan */
        .nav-liquid-link.is-draining .nav-liquid-chamber {
            animation: none !important;
            transform: translate3d(0, 122%, 0) !important;
            transition: transform 0.44s cubic-bezier(0.32, 0, 0.67, 0) !important;
        }

        /* Halaman aktif (kunjungan langsung via URL) */
        .nav-liquid-link.is-active:not(.is-draining) .nav-liquid-chamber {
            transform: translate3d(0, 0%, 0);
            animation: navLiquidFillMount 0.56s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }

        /* Halaman aktif lanjutan setelah klik (langsung tenang tanpa ulang dari bawah) */
        .nav-liquid-link.is-active.is-settled:not(.is-draining) .nav-liquid-chamber {
            animation: none;
            transform: translate3d(0, 0%, 0);
        }

        /* Permukaan gelombang ganda di bagian atas cairan */
        .nav-liquid-crest {
            position: absolute;
            left: 0;
            right: 0;
            bottom: calc(100% - 1px);
            height: 10px;
            overflow: hidden;
            pointer-events: none;
            will-change: transform, opacity;
        }

        .nav-liquid-link.is-active:not(.is-draining) .nav-liquid-crest {
            animation: navWaveCalmDown 0.75s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }

        .nav-liquid-link.is-filling .nav-liquid-crest,
        .nav-liquid-link.is-draining .nav-liquid-crest {
            animation: none !important;
            opacity: 1 !important;
            transform: translate3d(0, 0, 0) scaleY(1) !important;
        }

        .nav-wave-track {
            position: absolute;
            left: 0;
            bottom: 0;
            width: 200%;
            height: 10px;
            background-repeat: repeat-x;
            background-size: 50% 10px;
            will-change: transform;
        }

        /* Gelombang belakang lebih lembut untuk efek kedalaman air */
        .nav-wave-back {
            opacity: 0.45;
            bottom: 1px;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 120 12' preserveAspectRatio='none'%3E%3Cdefs%3E%3ClinearGradient id='g' x1='0%25' y1='0%25' x2='100%25' y2='0%25'%3E%3Cstop offset='0%25' stop-color='%2306b6d4'/%3E%3Cstop offset='50%25' stop-color='%236366f1'/%3E%3Cstop offset='100%25' stop-color='%23d946ef'/%3E%3C/linearGradient%3E%3C/defs%3E%3Cpath d='M0,6 C30,12 60,0 90,6 C105,9 115,8 120,6 L120,12 L0,12 Z' fill='url(%23g)'/%3E%3C/svg%3E");
            animation: navWaveBack 2.2s linear infinite;
        }

        /* Gelombang depan utama */
        .nav-wave-front {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 120 12' preserveAspectRatio='none'%3E%3Cdefs%3E%3ClinearGradient id='g' x1='0%25' y1='0%25' x2='100%25' y2='0%25'%3E%3Cstop offset='0%25' stop-color='%2306b6d4'/%3E%3Cstop offset='50%25' stop-color='%236366f1'/%3E%3Cstop offset='100%25' stop-color='%23d946ef'/%3E%3C/linearGradient%3E%3C/defs%3E%3Cpath d='M0,6 C20,0 40,12 60,6 C80,0 100,12 120,6 L120,12 L0,12 Z' fill='url(%23g)'/%3E%3C/svg%3E");
            animation: navWaveFront 1.45s linear infinite;
        }

        /* Sinkronisasi warna teks & ikon saat air naik menutupi tombol */
        .nav-liquid-label,
        .nav-liquid-icon {
            transition: color 0.32s cubic-bezier(0.22, 1, 0.36, 1) 0.1s;
        }

        .nav-liquid-link.is-filling .nav-liquid-label,
        .nav-liquid-link.is-filling .nav-liquid-icon {
            color: #ffffff !important;
        }

        .nav-liquid-link.is-draining .nav-liquid-label {
            color: rgb(71 85 105) !important;
            transition-delay: 0.06s;
        }

        .dark .nav-liquid-link.is-draining .nav-liquid-label {
            color: rgb(203 213 225) !important;
        }

        .nav-liquid-link.is-draining .nav-liquid-icon {
            color: rgb(148 163 184) !important;
            transition-delay: 0.06s;
        }
    </style>
</head>
<body x-data="{
        sidebarOpen: false,
        theme: localStorage.getItem('theme') || 'dark',
        utcTime: '',
        wibTime: '',
        setTheme(mode) {
            this.theme = mode;
            localStorage.setItem('theme', mode);
            const isDark = mode === 'dark' || (mode === 'auto' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', isDark);
        },
        cycleTheme() {
            const order = ['light', 'dark', 'auto'];
            const next = order[(order.indexOf(this.theme) + 1) % order.length];
            this.setTheme(next);
        },
        updateClocks() {
            const now = new Date();
            this.utcTime = now.toLocaleTimeString('en-GB', { timeZone: 'UTC', hour12: false }) + ' UTC';
            this.wibTime = now.toLocaleTimeString('en-GB', { timeZone: 'Asia/Jakarta', hour12: false }) + ' WIB';
        }
    }"
    x-init="
        updateClocks();
        setInterval(() => updateClocks(), 1000);
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
            if (this.theme === 'auto') this.setTheme('auto');
        });
    "
    class="min-h-screen flex flex-col bg-gradient-to-br from-sky-50 via-indigo-50/70 to-fuchsia-50/80 text-slate-900 dark:from-slate-950 dark:via-[#0f172a] dark:to-[#13112b] dark:text-slate-100 antialiased selection:bg-indigo-500 selection:text-white">

    {{-- Ambient Mesh Gradient Background (Fixed) --}}
    <div class="pointer-events-none fixed inset-0 z-0 overflow-hidden">
        <div class="absolute -top-32 -left-32 h-[520px] w-[520px] rounded-full bg-cyan-300/35 dark:bg-cyan-500/15 blur-[120px]"></div>
        <div class="absolute top-1/3 -right-32 h-[500px] w-[500px] rounded-full bg-fuchsia-300/30 dark:bg-fuchsia-500/15 blur-[120px]"></div>
        <div class="absolute -bottom-32 left-1/3 h-[520px] w-[520px] rounded-full bg-indigo-300/35 dark:bg-indigo-500/15 blur-[130px]"></div>
        <div class="absolute inset-0 bg-[radial-gradient(#6366f1_1px,transparent_1px)] [background-size:28px_28px] opacity-[0.04] dark:opacity-[0.08]"></div>
    </div>

    {{-- Top Navbar (Glassmorphism V14) --}}
    <header class="sticky top-0 z-40 h-16 border-b border-white/70 dark:border-white/10 bg-white/70 dark:bg-slate-900/70 backdrop-blur-xl shadow-[0_4px_30px_rgba(79,70,229,0.04)]">
        <div class="h-full px-4 lg:px-6 flex items-center justify-between gap-4">
            {{-- Kiri: Toggle Mobile + Brand + Jam Operasional --}}
            <div class="flex items-center gap-4 min-w-0">
                <button type="button" @click="sidebarOpen = !sidebarOpen"
                        aria-label="Toggle Menu"
                        class="lg:hidden p-2 rounded-xl text-slate-600 hover:bg-white/80 dark:text-slate-300 dark:hover:bg-white/10 transition cursor-pointer">
                    <svg width="20" height="20" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <a href="{{ route('app.dashboard') }}" class="flex items-center gap-3 shrink-0 group">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-cyan-500 via-indigo-500 to-fuchsia-500 flex items-center justify-center font-extrabold text-sm text-white shadow-md shadow-indigo-500/25 ring-2 ring-white/70 dark:ring-white/10 transition-transform group-hover:scale-105">
                        BM
                    </div>
                    <div class="leading-tight">
                        <div class="text-sm font-extrabold tracking-wide text-slate-900 dark:text-white">STAMET SABANG</div>
                        <div class="text-[11px] font-mono font-semibold bg-gradient-to-r from-cyan-600 via-indigo-600 to-fuchsia-600 dark:from-cyan-400 dark:via-indigo-400 dark:to-fuchsia-400 bg-clip-text text-transparent">
                            WMO 96001 · WITT
                        </div>
                    </div>
                </a>

                {{-- Jam Real-time UTC & WIB --}}
                <div class="hidden sm:flex items-center gap-2 ml-2 pl-4 border-l border-slate-200/80 dark:border-white/10">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-gradient-to-r from-cyan-500/10 to-indigo-500/10 border border-indigo-500/20 dark:border-cyan-400/20 font-mono text-xs font-semibold text-indigo-700 dark:text-cyan-300 shadow-2xs">
                        <svg width="14" height="14" class="w-3.5 h-3.5 shrink-0 text-cyan-600 dark:text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span x-text="utcTime"></span>
                    </span>
                    <span class="px-3 py-1 rounded-xl bg-white/70 dark:bg-white/5 border border-white/80 dark:border-white/10 font-mono text-xs font-medium text-slate-600 dark:text-slate-300 shadow-2xs"
                          x-text="wibTime"></span>
                </div>
            </div>

            {{-- Kanan: Single Cycle Theme Button + User + Logout --}}
            <div class="flex items-center gap-2.5 shrink-0">
                <button type="button"
                        @click="cycleTheme()"
                        :title="theme === 'light' ? 'Tema: Terang (Klik untuk Gelap)' : (theme === 'dark' ? 'Tema: Gelap (Klik untuk Otomatis)' : 'Tema: Otomatis Sistem (Klik untuk Terang)')"
                        aria-label="Ganti Tema Tampilan"
                        class="p-2 rounded-xl border border-white/80 dark:border-white/10 bg-white/70 dark:bg-white/5 hover:bg-white dark:hover:bg-white/10 shadow-2xs transition cursor-pointer">
                    {{-- Ikon Light (Matahari) --}}
                    <svg x-show="theme === 'light'" x-cloak width="16" height="16" class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>

                    {{-- Ikon Dark (Bulan) --}}
                    <svg x-show="theme === 'dark'" x-cloak width="16" height="16" class="w-4 h-4 text-indigo-500 dark:text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                    </svg>

                    {{-- Ikon Auto (Monitor Sistem) --}}
                    <svg x-show="theme === 'auto'" x-cloak width="16" height="16" class="w-4 h-4 text-fuchsia-600 dark:text-fuchsia-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </button>

                <div class="hidden md:block h-5 w-px bg-slate-200/80 dark:bg-white/10"></div>

                <div class="hidden md:flex items-center gap-2 px-3 py-1.5 rounded-xl bg-white/60 dark:bg-white/5 border border-white/80 dark:border-white/10 text-xs font-semibold text-slate-700 dark:text-slate-200 max-w-[200px]">
                    <span class="h-2 w-2 rounded-full bg-gradient-to-r from-cyan-400 to-indigo-500 shrink-0"></span>
                    <span class="truncate">{{ auth()->user()->name ?? 'Observer' }}</span>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold text-rose-600 bg-rose-50/70 hover:bg-rose-100/80 border border-rose-200/60 dark:text-rose-300 dark:bg-rose-500/10 dark:hover:bg-rose-500/20 dark:border-rose-500/20 transition cursor-pointer">
                        <svg width="14" height="14" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </div>
    </header>

    {{-- Body Wrapper: Sidebar + Main Content --}}
    <div class="flex-1 flex relative z-10">
        {{-- Mobile Backdrop --}}
        <div x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false" style="display: none;"
             class="fixed inset-0 z-30 bg-slate-950/50 backdrop-blur-sm lg:hidden"></div>

        {{-- Sidebar Navigation (Glassmorphism V14 + Silky Liquid Wave Fill) --}}
        <aside x-data="{
                    fillingRoute: null,
                    settledRoute: null,
                    navigating: false,
                    init() {
                        const savedScroll = sessionStorage.getItem('stamet_sidebar_scroll');
                        if (savedScroll) {
                            this.$el.scrollTop = parseInt(savedScroll, 10);
                        }
                        const justClicked = sessionStorage.getItem('stamet_nav_just_clicked');
                        if (justClicked) {
                            this.settledRoute = justClicked;
                            sessionStorage.removeItem('stamet_nav_just_clicked');
                        }
                    },
                    selectNav(event, routeName, url, isActive) {
                        if (!url || url === '#') return;
                        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return;
                        if (isActive || this.navigating) return;

                        event.preventDefault();
                        this.navigating = true;
                        this.fillingRoute = routeName;
                        sessionStorage.setItem('stamet_sidebar_scroll', this.$el.scrollTop);
                        sessionStorage.setItem('stamet_nav_just_clicked', routeName);

                        setTimeout(() => {
                            window.location.href = url;
                        }, 440);
                    }
               }"
               :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed lg:sticky top-16 left-0 z-30 w-64 h-[calc(100vh-4rem)] shrink-0 overflow-y-auto border-r border-white/70 dark:border-white/10 bg-white/65 dark:bg-slate-900/65 backdrop-blur-xl px-3.5 py-5 transition-transform duration-200">
            @php
                $user = auth()->user();
                $userRole = $user?->role;
                $isAdmin = $user && (
                    (method_exists($user, 'isAdmin') && $user->isAdmin()) ||
                    (method_exists($user, 'hasRole') && $user->hasRole('admin')) ||
                    (($userRole instanceof \BackedEnum ? $userRole->value : $userRole) === 'admin')
                );

                $navGroups = [
                    'DASHBOARD' => [
                        [
                            'label' => 'Dashboard Utama',
                            'route' => 'app.dashboard',
                            'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>',
                        ],
                        [
                            'label' => 'Data Cuaca Harian',
                            'route' => 'app.dch',
                            'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>',
                        ],
                    ],
                    'PENGAMATAN' => [
                        [
                            'label' => 'Data Sinoptik',
                            'route' => 'app.weather.sinoptik',
                            'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z"/>',
                        ],
                        [
                            'label' => 'Data AWS',
                            'route' => 'app.weather.aws',
                            'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/>',
                        ],
                        [
                            'label' => 'Data AWOS',
                            'route' => 'app.weather.awos',
                            'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>',
                        ],
                        [
                            'label' => 'AWS Maritim',
                            'route' => 'app.weather.aws-maritim',
                            'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/>',
                        ],
                    ],
                    'OPERASIONAL' => [
                        [
                            'label' => 'GTS Messages',
                            'route' => 'app.ops.gts',
                            'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>',
                        ],
                        [
                            'label' => 'Observer on Duty',
                            'route' => 'app.ops.observer',
                            'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>',
                        ],
                        [
                            'label' => 'TAF Verification',
                            'route' => 'app.ops.taf',
                            'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>',
                        ],
                        [
                            'label' => 'MET REPORT',
                            'route' => 'app.ops.met-report',
                            'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>',
                        ],
                    ],
                    'MONITORING' => [
                        [
                            'label' => 'Monitoring Sinoptik',
                            'route' => 'app.mon.sinoptik',
                            'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>',
                        ],
                        [
                            'label' => 'Monitoring GTS',
                            'route' => 'app.mon.gts',
                            'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0"/>',
                        ],
                        [
                            'label' => 'Monitoring Peralatan',
                            'route' => 'app.mon.peralatan',
                            'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01"/>',
                        ],
                    ],
                    'VISUALISASI' => [
                        [
                            'label' => 'Citra Cuaca',
                            'route' => 'app.vis.citra',
                            'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>',
                        ],
                        [
                            'label' => 'CCTV Stasiun',
                            'route' => 'app.vis.cctv',
                            'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>',
                        ],
                    ],
                ];

                if ($isAdmin) {
                    $navGroups['SISTEM'] = [
                        [
                            'label' => 'Master Peralatan',
                            'route' => 'app.sys.peralatan',
                            'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/>',
                        ],
                        [
                            'label' => 'Pengguna & Role',
                            'route' => 'app.sys.users',
                            'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>',
                        ],
                        [
                            'label' => 'Pengaturan Sistem',
                            'route' => 'app.sys.settings',
                            'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><circle cx="12" cy="12" r="3" stroke-width="1.75"/>',
                        ],
                        [
                            'label' => 'Backup Database',
                            'route' => 'app.sys.backup',
                            'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/>',
                        ],
                    ];
                }
            @endphp

            <nav class="space-y-6">
                @foreach ($navGroups as $groupLabel => $items)
                    <div>
                        <div class="px-3 mb-2 text-[10px] font-bold tracking-widest uppercase text-slate-400 dark:text-slate-500">
                            {{ $groupLabel }}
                        </div>
                        <ul class="space-y-1">
                            @foreach ($items as $item)
                                @php
                                    $active = request()->routeIs($item['route']) || request()->routeIs($item['route'] . '.*');
                                    $href = Route::has($item['route']) ? route($item['route']) : '#';
                                @endphp
                                <li>
                                    <a href="{{ $href }}"
                                       @click="selectNav($event, '{{ $item['route'] }}', '{{ $href }}', {{ $active ? 'true' : 'false' }})"
                                       :class="{
                                           'is-filling !font-semibold shadow-md shadow-indigo-500/25': fillingRoute === '{{ $item['route'] }}',
                                           'is-draining !shadow-none !font-medium': {{ $active ? 'true' : 'false' }} && fillingRoute && fillingRoute !== '{{ $item['route'] }}',
                                           'is-settled': settledRoute === '{{ $item['route'] }}'
                                       }"
                                       class="nav-liquid-link group flex items-center gap-3 px-3 py-2.5 rounded-2xl text-xs font-medium transition-[background-color,box-shadow,transform] duration-200 {{ $active
                                           ? 'is-active text-white font-semibold shadow-md shadow-indigo-500/25'
                                           : 'text-slate-600 hover:bg-white/80 hover:text-indigo-700 hover:shadow-2xs dark:text-slate-300 dark:hover:bg-white/10 dark:hover:text-white' }}">

                                        {{-- Kontainer Cairan GPU (Badan Air + 2 Lapisan Gelombang) --}}
                                        <span aria-hidden="true" class="nav-liquid-chamber">
                                            <span class="nav-liquid-crest">
                                                <span class="nav-wave-track nav-wave-back"></span>
                                                <span class="nav-wave-track nav-wave-front"></span>
                                            </span>
                                            <span class="nav-liquid-body"></span>
                                        </span>

                                        <svg width="16" height="16"
                                             class="nav-liquid-icon relative z-10 w-4 h-4 shrink-0 {{ $active
                                                 ? 'text-white'
                                                 : 'text-slate-400 group-hover:text-indigo-500 dark:text-slate-500 dark:group-hover:text-cyan-400' }}"
                                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            {!! $item['icon'] !!}
                                        </svg>
                                        <span class="nav-liquid-label relative z-10 truncate">{{ $item['label'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>
        </aside>

        {{-- Main Content + Footer --}}
        <div class="flex-1 flex flex-col min-w-0">
            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                <div class="max-w-[1600px] mx-auto">
                    @yield('content')
                </div>
            </main>

            <footer class="border-t border-white/60 dark:border-white/10 bg-white/40 dark:bg-slate-900/40 backdrop-blur-md px-4 sm:px-6 lg:px-8 py-4 text-[11px] text-slate-500 dark:text-slate-400 flex flex-col sm:flex-row items-center justify-between gap-2">
                <span>Stasiun Meteorologi Kelas III Maimun Saleh — Sabang (WMO ID: 96001)</span>
                <span class="font-medium text-indigo-600/80 dark:text-cyan-400/80">BMKGSABANG APP v2 · Pure Laravel Blade</span>
            </footer>
        </div>
    </div>
</body>
</html>