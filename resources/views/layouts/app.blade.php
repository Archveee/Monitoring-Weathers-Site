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
    class="min-h-screen flex flex-col bg-slate-100 text-slate-900 dark:bg-slate-950 dark:text-slate-100 antialiased selection:bg-sky-500 selection:text-white">

    {{-- Top Navbar --}}
    <header class="sticky top-0 z-40 h-16 border-b border-slate-200 dark:border-slate-800 bg-white/95 dark:bg-slate-900/95 backdrop-blur-xs">
        <div class="h-full px-4 lg:px-6 flex items-center justify-between gap-4">
            {{-- Kiri: Toggle Mobile + Brand + Jam Operasional --}}
            <div class="flex items-center gap-4 min-w-0">
                <button type="button" @click="sidebarOpen = !sidebarOpen"
                        aria-label="Toggle Menu"
                        class="lg:hidden p-2 rounded-lg text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800 transition cursor-pointer">
                    <svg width="20" height="20" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <a href="{{ route('app.dashboard') }}" class="flex items-center gap-3 shrink-0">
                    <div class="w-9 h-9 rounded-xl bg-sky-500 flex items-center justify-center font-extrabold text-sm text-white shadow-sm shadow-sky-500/30">
                        BM
                    </div>
                    <div class="leading-tight">
                        <div class="text-sm font-extrabold tracking-wide text-slate-900 dark:text-white">STAMET SABANG</div>
                        <div class="text-[11px] font-mono font-semibold text-sky-600 dark:text-sky-400">WMO 96001 · WITT</div>
                    </div>
                </a>

                {{-- Jam Real-time UTC & WIB --}}
                <div class="hidden sm:flex items-center gap-2 ml-2 pl-4 border-l border-slate-200 dark:border-slate-800">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-sky-500/10 border border-sky-500/25 font-mono text-xs font-semibold text-sky-700 dark:text-sky-400">
                        <svg width="14" height="14" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span x-text="utcTime"></span>
                    </span>
                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-mono text-xs font-medium text-slate-600 dark:text-slate-300"
                          x-text="wibTime"></span>
                </div>
            </div>

            {{-- Kanan: Single Cycle Theme Button + User + Logout --}}
            <div class="flex items-center gap-3 shrink-0">
                <button type="button"
                        @click="cycleTheme()"
                        :title="theme === 'light' ? 'Tema: Terang (Klik untuk Gelap)' : (theme === 'dark' ? 'Tema: Gelap (Klik untuk Otomatis)' : 'Tema: Otomatis Sistem (Klik untuk Terang)')"
                        aria-label="Ganti Tema Tampilan"
                        class="p-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-100 dark:bg-slate-950 hover:bg-slate-200/70 dark:hover:bg-slate-800 transition cursor-pointer">
                    {{-- Ikon Light (Matahari) --}}
                    <svg x-show="theme === 'light'" x-cloak width="16" height="16" class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>

                    {{-- Ikon Dark (Bulan) --}}
                    <svg x-show="theme === 'dark'" x-cloak width="16" height="16" class="w-4 h-4 text-sky-500 dark:text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                    </svg>

                    {{-- Ikon Auto (Monitor Sistem) --}}
                    <svg x-show="theme === 'auto'" x-cloak width="16" height="16" class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </button>

                <div class="hidden md:block h-5 w-px bg-slate-200 dark:bg-slate-800"></div>

                <div class="hidden md:block text-xs font-medium text-slate-600 dark:text-slate-300 truncate max-w-[180px]">
                    {{ auth()->user()->name ?? 'Observer' }}
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-semibold text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/50 transition cursor-pointer">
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
    <div class="flex-1 flex relative">
        <div x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false" style="display: none;"
             class="fixed inset-0 z-30 bg-slate-950/60 backdrop-blur-xs lg:hidden"></div>

        {{-- Sidebar Navigation --}}
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed lg:sticky top-16 left-0 z-30 w-64 h-[calc(100vh-4rem)] shrink-0 overflow-y-auto border-r border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/95 px-3 py-5 transition-transform duration-200">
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
                        <div class="px-3 mb-2 text-[10px] font-bold tracking-wider uppercase text-slate-400 dark:text-slate-500">
                            {{ $groupLabel }}
                        </div>
                        <ul class="space-y-1">
                            @foreach ($items as $item)
                                @php
                                    $active = request()->routeIs($item['route']) || request()->routeIs($item['route'] . '.*');
                                @endphp
                                <li>
                                    <a href="{{ Route::has($item['route']) ? route($item['route']) : '#' }}"
                                       class="group flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-medium transition {{ $active
                                           ? 'bg-sky-500/15 text-sky-700 dark:text-sky-300 font-semibold border border-sky-500/20 shadow-2xs'
                                           : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800/70 dark:hover:text-white' }}">
                                        <svg width="16" height="16"
                                             class="w-4 h-4 shrink-0 transition-colors {{ $active
                                                 ? 'text-sky-600 dark:text-sky-400'
                                                 : 'text-slate-400 group-hover:text-slate-700 dark:text-slate-500 dark:group-hover:text-slate-200' }}"
                                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            {!! $item['icon'] !!}
                                        </svg>
                                        <span class="truncate">{{ $item['label'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>
        </aside>

        {{-- Main Content + Footer --}}
        <div class="flex-1 flex flex-col min-w-0 bg-slate-100 dark:bg-slate-950">
            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                <div class="max-w-[1600px] mx-auto">
                    @yield('content')
                </div>
            </main>

            <footer class="border-t border-slate-200/80 dark:border-slate-800/80 px-4 sm:px-6 lg:px-8 py-4 text-[11px] text-slate-500 dark:text-slate-400 flex flex-col sm:flex-row items-center justify-between gap-2">
                <span>Stasiun Meteorologi Kelas III Maimun Saleh — Sabang (WMO ID: 96001)</span>
                <span>BMKGSABANG APP v2 · Pure Laravel Blade</span>
            </footer>
        </div>
    </div>
</body>
</html>