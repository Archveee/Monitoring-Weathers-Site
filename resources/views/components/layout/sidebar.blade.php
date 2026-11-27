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

<aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
       class="fixed inset-y-0 left-0 z-40 w-68 bg-white dark:bg-slate-900 border-r border-slate-200 dark:border-slate-800 flex flex-col transition-transform duration-200 lg:translate-x-0">

    {{-- Brand Header --}}
    <div class="h-16 px-5 flex items-center justify-between border-b border-slate-200 dark:border-slate-800">
        <a href="{{ route('app.dashboard') }}" class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-sky-600 text-white flex items-center justify-center font-bold shadow-xs">
                BM
            </div>
            <div>
                <div class="text-sm font-bold tracking-tight text-slate-900 dark:text-white">STAMET SABANG</div>
                <div class="text-[11px] font-medium text-sky-600 dark:text-sky-400">WMO 96001 · WITT</div>
            </div>
        </a>
        <button @click="sidebarOpen = false" class="lg:hidden text-slate-500 hover:text-slate-700 dark:text-slate-400">
            &times;
        </button>
    </div>

    {{-- Navigation Links --}}
    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
        @foreach ($groups as $groupName => $items)
            <div>
                <div class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                    {{ $groupName }}
                </div>
                <ul class="space-y-1">
                    @foreach ($items as $item)
                        @php $active = request()->routeIs($item['pattern']); @endphp
                        <li>
                            <a href="{{ route($item['route']) }}"
                               class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                                      {{ $active
                                          ? 'bg-sky-50 text-sky-700 dark:bg-sky-950/70 dark:text-sky-300'
                                          : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800/70 dark:hover:text-white' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $active ? 'bg-sky-600 dark:bg-sky-400' : 'bg-slate-300 dark:bg-slate-600' }}"></span>
                                {{ $item['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>
</aside>