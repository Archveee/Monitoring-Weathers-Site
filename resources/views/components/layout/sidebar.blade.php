@php
    $groups = [
        'Dashboard' => [
            ['label' => 'Dashboard Utama', 'route' => 'app.dashboard', 'pattern' => 'app.dashboard'],
            ['label' => 'Data Cuaca Harian', 'route' => 'app.dch', 'pattern' => 'app.dch'],
        ],
        'Pengamatan' => [
            ['label' => 'Data Sinoptik', 'route' => 'app.weather.sinoptik', 'pattern' => 'app.weather.sinoptik*'],
            ['label' => 'Data AWS', 'route' => 'app.weather.aws', 'pattern' => 'app.weather.aws*'],
            ['label' => 'Data AWOS', 'route' => 'app.weather.awos', 'pattern' => 'app.weather.awos*'],
            ['label' => 'AWS Maritim', 'route' => 'app.weather.maritim', 'pattern' => 'app.weather.maritim*'],
        ],
        'Operasional' => [
            ['label' => 'GTS Messages', 'route' => 'app.ops.gts', 'pattern' => 'app.ops.gts*'],
            ['label' => 'Observer on Duty', 'route' => 'app.ops.observer', 'pattern' => 'app.ops.observer*'],
            ['label' => 'TAF Verification', 'route' => 'app.ops.taf', 'pattern' => 'app.ops.taf*'],
            ['label' => 'MET REPORT', 'route' => 'app.ops.met-report', 'pattern' => 'app.ops.met-report*'],
        ],
        'Monitoring' => [
            ['label' => 'Monitoring Sinoptik', 'route' => 'app.mon.sinoptik', 'pattern' => 'app.mon.sinoptik*'],
            ['label' => 'Monitoring GTS', 'route' => 'app.mon.gts', 'pattern' => 'app.mon.gts*'],
            ['label' => 'Monitoring Peralatan', 'route' => 'app.mon.peralatan', 'pattern' => 'app.mon.peralatan*'],
        ],
        'Visualisasi' => [
            ['label' => 'Citra Cuaca', 'route' => 'app.vis.citra', 'pattern' => 'app.vis.citra*'],
            ['label' => 'CCTV Stasiun', 'route' => 'app.vis.cctv', 'pattern' => 'app.vis.cctv*'],
        ],
        'Master Data & Sistem' => [
            ['label' => 'Data Peralatan', 'route' => 'app.sys.peralatan', 'pattern' => 'app.sys.peralatan*'],
            ['label' => 'Pengguna & Role', 'route' => 'app.sys.users', 'pattern' => 'app.sys.users*'],
            ['label' => 'Pengaturan Sistem', 'route' => 'app.sys.settings', 'pattern' => 'app.sys.settings*'],
        ],
    ];
@endphp

<style>
    @keyframes sidebarWaveFlow {
        0% { transform: translateX(0); }
        100% { transform: translateX(-50%); }
    }

    @keyframes sidebarWaterFillActive {
        0% {
            height: 0%;
            opacity: 0.55;
        }
        65% {
            height: 112%;
            opacity: 1;
        }
        100% {
            height: 100%;
            opacity: 1;
        }
    }

    @keyframes sidebarGaugeFill {
        0% {
            transform: scaleY(0);
            opacity: 0.4;
        }
        100% {
            transform: scaleY(1);
            opacity: 1;
        }
    }

    .nav-water-item {
        position: relative;
        overflow: hidden;
        isolation: isolate;
    }

    .nav-water-layer {
        position: absolute;
        left: 0;
        right: 0;
        bottom: 0;
        height: 0%;
        z-index: -1;
        pointer-events: none;
        transition: height 0.48s cubic-bezier(0.22, 1, 0.36, 1), background-color 0.25s ease;
    }

    /* Hover: air naik mengisi tombol */
    .nav-water-item:not(.is-active):hover .nav-water-layer {
        height: 100%;
    }

    /* Klik pindah halaman: air langsung mengisi penuh dengan cepat */
    .nav-water-item.is-filling .nav-water-layer {
        height: 105% !important;
        transition: height 0.35s cubic-bezier(0.16, 1, 0.3, 1);
    }

    /* Halaman aktif: animasi air terisi dari bawah ke atas */
    .nav-water-item.is-active .nav-water-layer {
        height: 100%;
        animation: sidebarWaterFillActive 0.68s cubic-bezier(0.22, 1, 0.36, 1) forwards;
    }

    .nav-water-wave {
        position: absolute;
        left: 0;
        bottom: calc(100% - 1px);
        width: 200%;
        height: 7px;
        pointer-events: none;
        animation: sidebarWaveFlow 2.4s linear infinite;
    }

    .nav-water-gauge {
        transform-origin: bottom;
        animation: sidebarGaugeFill 0.55s cubic-bezier(0.22, 1, 0.36, 1) forwards;
    }
</style>

<aside x-data="{
        fillingRoute: null,
        init() {
            const nav = this.$refs.sidebarNav;
            const savedScroll = sessionStorage.getItem('stamet_sidebar_scroll');
            if (nav && savedScroll) {
                nav.scrollTop = parseInt(savedScroll, 10);
            }
        },
        handleNavClick(routeKey) {
            this.fillingRoute = routeKey;
            if (this.$refs.sidebarNav) {
                sessionStorage.setItem('stamet_sidebar_scroll', this.$refs.sidebarNav.scrollTop);
            }
            window.dispatchEvent(new CustomEvent('stamet:nav-filling'));
        }
       }"
       :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
       class="fixed inset-y-0 left-0 z-40 w-68 bg-white dark:bg-slate-900 border-r border-slate-200 dark:border-slate-800 flex flex-col transition-transform duration-300 ease-out lg:translate-x-0">

    {{-- Brand Header (Warna & Garis Dipertahankan) --}}
    <div class="h-16 px-5 flex items-center justify-between border-b border-slate-200 dark:border-slate-800">
        <a href="{{ route('app.dashboard') }}" @click="handleNavClick('app.dashboard')" class="group flex items-center gap-3">
            <div class="relative overflow-hidden animate-float-soft w-9 h-9 rounded-lg bg-sky-600 text-white flex items-center justify-center font-bold shadow-sm shadow-sky-600/30 transition-transform duration-300 group-hover:scale-110 group-hover:rotate-3">
                <span class="relative z-10">BM</span>
                <span class="absolute inset-x-0 bottom-0 h-0 group-hover:h-full bg-sky-400/35 transition-all duration-500 ease-out"></span>
            </div>
            <div>
                <div class="text-sm font-bold tracking-tight text-slate-900 dark:text-white transition-colors group-hover:text-sky-600 dark:group-hover:text-sky-400">STAMET SABANG</div>
                <div class="text-[11px] font-medium text-sky-600 dark:text-sky-400">WMO 96001 · WITT</div>
            </div>
        </a>
        <button @click="sidebarOpen = false" class="lg:hidden text-slate-500 hover:text-slate-700 dark:text-slate-400 transition-transform hover:rotate-90 duration-200">
            &times;
        </button>
    </div>

    {{-- Navigation Links --}}
    <nav x-ref="sidebarNav" class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
        @foreach ($groups as $groupName => $items)
            <div class="animate-slide-left" style="animation-delay: {{ $loop->index * 55 }}ms">
                <div class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                    {{ $groupName }}
                </div>
                <ul class="space-y-1">
                    @foreach ($items as $item)
                        @php $active = request()->routeIs($item['pattern']); @endphp
                        <li>
                            <a href="{{ route($item['route']) }}"
                               @click="handleNavClick('{{ $item['route'] }}')"
                               :class="{ 'is-filling': fillingRoute === '{{ $item['route'] }}' }"
                               class="nav-water-item group flex items-center justify-between gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-all duration-200 hover:translate-x-1 active:scale-[0.98]
                                      {{ $active
                                          ? 'is-active text-sky-700 dark:text-sky-300 shadow-2xs'
                                          : 'text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white' }}">

                                {{-- Lapisan Air Terisi + Gelombang Permukaan --}}
                                <span aria-hidden="true"
                                      :class="fillingRoute === '{{ $item['route'] }}' ? 'bg-sky-50 dark:bg-sky-950/70' : ''"
                                      class="nav-water-layer {{ $active ? 'bg-sky-50 dark:bg-sky-950/70' : 'bg-slate-100/90 dark:bg-slate-800/70' }}">
                                    <svg class="nav-water-wave {{ $active ? 'text-sky-50 dark:text-sky-950/70' : 'text-slate-100/90 dark:text-slate-800/70' }}"
                                         :class="fillingRoute === '{{ $item['route'] }}' ? '!text-sky-50 dark:!text-sky-950/70' : ''"
                                         viewBox="0 0 120 10" preserveAspectRatio="none">
                                        <path d="M0,5 C15,0 30,10 45,5 C60,0 75,10 90,5 C105,0 115,8 120,5 L120,10 L0,10 Z" fill="currentColor" />
                                    </svg>
                                </span>

                                <span class="flex items-center gap-2.5 min-w-0">
                                    <span class="w-1.5 h-1.5 shrink-0 rounded-full transition-all duration-200 group-hover:scale-150
                                          {{ $active ? 'bg-sky-600 dark:bg-sky-400 animate-pulse' : 'bg-slate-300 dark:bg-slate-600 group-hover:bg-sky-500' }}"></span>
                                    <span class="truncate">{{ $item['label'] }}</span>
                                </span>

                                {{-- Garis Indikator Level Air di Tepi Kanan saat Aktif / Diklik --}}
                                <span aria-hidden="true"
                                      x-show="{{ $active ? 'true' : 'false' }} || fillingRoute === '{{ $item['route'] }}'"
                                      class="nav-water-gauge w-1 h-4 shrink-0 rounded-full bg-sky-600 dark:bg-sky-400"></span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>
</aside>