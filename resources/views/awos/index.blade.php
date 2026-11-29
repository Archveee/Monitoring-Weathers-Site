@extends('layouts.app')
@section('title', 'Data AWOS')

@section('content')
@php
    $hasAdvancedFilter = !empty($filters['start_date'])
        || !empty($filters['end_date'])
        || ($filters['device'] ?? 'all') !== 'all'
        || ($filters['qc'] ?? 'all') !== 'all'
        || (int) ($filters['per_page'] ?? 24) !== 24;

    $primaryDevice = $deviceStatuses[0] ?? [
        'device_id' => 'AWOS-WITN-01',
        'status' => 'OFFLINE',
        'latest_utc' => null,
        'age_minutes' => null,
    ];

    $statusBadge = match ($primaryDevice['status']) {
        'ONLINE' => [
            'dot' => 'bg-emerald-500 animate-pulse',
            'pill' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/30 hover:bg-emerald-500/25',
        ],
        'DELAYED' => [
            'dot' => 'bg-amber-500',
            'pill' => 'bg-amber-500/15 text-amber-700 dark:text-amber-300 border-amber-500/30 hover:bg-amber-500/25',
        ],
        default => [
            'dot' => 'bg-rose-500',
            'pill' => 'bg-rose-500/15 text-rose-700 dark:text-rose-300 border-rose-500/30 hover:bg-rose-500/25',
        ],
    };

    $latestQc = $latestRecord?->qc_result ?? ['status' => 'NO DATA', 'flags' => []];
    $latestQcBadge = match ($latestQc['status']) {
        'PASS' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/30 hover:bg-emerald-500/25',
        'WARNING' => 'bg-amber-500/15 text-amber-700 dark:text-amber-300 border-amber-500/30 hover:bg-amber-500/25',
        'FAIL' => 'bg-rose-500/15 text-rose-700 dark:text-rose-300 border-rose-500/30 hover:bg-rose-500/25',
        default => 'bg-slate-500/15 text-slate-600 dark:text-slate-300 border-slate-500/25',
    };

    $hasChartData = count($chartPayload) > 0;
@endphp

@if ($hasChartData)
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
@endif

<script>
    window.awosIndexPage = function (config) {
        return {
            selectedIds: [],
            allIds: config.allIds,
            expandedRowId: null,
            toolsOpen: false,
            colsOpen: false,
            filterOpen: config.initialFilterOpen,
            runwayOpen: false,
            runwayHeading: 180,
            chartsOpen: JSON.parse(localStorage.getItem('awos_charts_open') ?? 'true'),
            modalCsv: false,
            busy: false,
            toast: { show: false, text: '', error: false },
            cols: JSON.parse(localStorage.getItem('awos_cols') || '{"wind10":true,"wind2":true,"temp":true,"pressure":true,"rainSolar":true,"qc":true}'),
            charts: {},

            init() {
                if (config.hasChartData && this.chartsOpen) {
                    this.$nextTick(() => this.renderCharts());
                }
            },
            get runwayComponents() {
                const dir = config.latestWindDir;
                const spd = config.latestWindSpd;
                if (dir === null || spd === null) return null;
                let diff = ((dir - this.runwayHeading + 540) % 360) - 180;
                const rad = diff * (Math.PI / 180);
                const hw = spd * Math.cos(rad);
                const cw = spd * Math.sin(rad);
                return {
                    headwind: hw >= 0 ? hw.toFixed(1) + ' kt' : '0.0 kt',
                    tailwind: hw < 0 ? Math.abs(hw).toFixed(1) + ' kt' : '0.0 kt',
                    crosswind: Math.abs(cw).toFixed(1) + ' kt ' + (cw >= 0 ? '(R)' : '(L)')
                };
            },
            toggleCharts() {
                this.chartsOpen = !this.chartsOpen;
                localStorage.setItem('awos_charts_open', JSON.stringify(this.chartsOpen));
                if (this.chartsOpen && config.hasChartData) {
                    this.$nextTick(() => this.renderCharts());
                }
            },
            toggleCol(key) {
                this.cols[key] = !this.cols[key];
                localStorage.setItem('awos_cols', JSON.stringify(this.cols));
            },
            toggleDetail(id) {
                this.expandedRowId = this.expandedRowId === id ? null : id;
            },
            toggleAll(checked) {
                this.selectedIds = checked ? [...this.allIds] : [];
            },
            showToast(text, error = false) {
                this.toast = { show: true, text, error };
                setTimeout(() => this.toast.show = false, 4500);
            },
            async postAction(url, body = {}) {
                if (this.busy) return null;
                this.busy = true;
                try {
                    const res = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                        },
                        body: JSON.stringify(body)
                    });
                    const json = await res.json();
                    if (!res.ok) throw new Error(json.message || 'Operasi gagal dijalankan.');
                    this.showToast(json.message, false);
                    return json;
                } catch (e) {
                    this.showToast(e.message, true);
                    return null;
                } finally {
                    this.busy = false;
                }
            },
            renderCharts() {
                if (typeof Chart === 'undefined' || !config.chartData || config.chartData.length === 0) return;

                Object.values(this.charts).forEach(c => c && c.destroy());
                this.charts = {};

                const labels = config.chartData.map(d => d.label);
                const isDark = document.documentElement.classList.contains('dark');
                const gridColor = isDark ? 'rgba(148, 163, 184, 0.10)' : 'rgba(15, 23, 42, 0.07)';
                const tickColor = isDark ? '#94a3b8' : '#64748b';

                const baseOptions = (unit) => ({
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: {
                            position: 'top',
                            align: 'end',
                            labels: { color: tickColor, boxWidth: 8, boxHeight: 8, usePointStyle: true, font: { size: 11 } }
                        },
                        tooltip: {
                            callbacks: {
                                title: (items) => config.chartData[items[0].dataIndex]?.full_ts || items[0].label
                            }
                        }
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: tickColor, maxTicksLimit: 8, font: { size: 10 } } },
                        y: {
                            grid: { color: gridColor },
                            ticks: { color: tickColor, font: { size: 10 }, callback: (v) => v + ' ' + unit }
                        }
                    }
                });

                const elWind = document.getElementById('chartAwosWind');
                if (elWind) {
                    this.charts.wind = new Chart(elWind, {
                        type: 'line',
                        data: {
                            labels,
                            datasets: [
                                { label: '10m (kt)', data: config.chartData.map(d => d.spd10), borderColor: '#14b8a6', backgroundColor: 'rgba(20,184,166,0.14)', fill: true, tension: 0.3, pointRadius: 1.5, borderWidth: 2 },
                                { label: '2m (kt)', data: config.chartData.map(d => d.spd2), borderColor: '#38bdf8', tension: 0.3, pointRadius: 0, borderWidth: 1.5 },
                                { label: 'Gust 10m', data: config.chartData.map(d => d.gust10), borderColor: '#f43f5e', borderDash: [4, 3], tension: 0.3, pointRadius: 0, borderWidth: 1.5 }
                            ]
                        },
                        options: baseOptions('kt')
                    });
                }

                const elPress = document.getElementById('chartAwosPress');
                if (elPress) {
                    this.charts.press = new Chart(elPress, {
                        type: 'line',
                        data: {
                            labels,
                            datasets: [
                                { label: 'QNH (hPa)', data: config.chartData.map(d => d.qnh), borderColor: '#6366f1', backgroundColor: 'rgba(99,102,241,0.12)', fill: true, tension: 0.3, pointRadius: 1.5, borderWidth: 2 },
                                { label: 'QFE (hPa)', data: config.chartData.map(d => d.qfe), borderColor: '#a855f7', tension: 0.3, pointRadius: 0, borderWidth: 1.5 }
                            ]
                        },
                        options: baseOptions('hPa')
                    });
                }

                const elTemp = document.getElementById('chartAwosTemp');
                if (elTemp) {
                    this.charts.temp = new Chart(elTemp, {
                        type: 'line',
                        data: {
                            labels,
                            datasets: [
                                { label: 'TT 5m (°C)', data: config.chartData.map(d => d.tt), borderColor: '#f59e0b', backgroundColor: 'rgba(245,158,11,0.12)', fill: true, tension: 0.3, pointRadius: 1.5, borderWidth: 2 },
                                { label: 'Td 5m (°C)', data: config.chartData.map(d => d.td), borderColor: '#10b981', tension: 0.3, pointRadius: 0, borderWidth: 1.5 }
                            ]
                        },
                        options: baseOptions('°C')
                    });
                }

                const elSolar = document.getElementById('chartAwosSolar');
                if (elSolar) {
                    this.charts.solar = new Chart(elSolar, {
                        type: 'line',
                        data: {
                            labels,
                            datasets: [
                                { label: 'Radiasi (W/m²)', data: config.chartData.map(d => d.sr_w), borderColor: '#eab308', backgroundColor: 'rgba(234,179,8,0.16)', fill: true, tension: 0.3, pointRadius: 1, borderWidth: 2 }
                            ]
                        },
                        options: baseOptions('W/m²')
                    });
                }
            }
        };
    };
</script>

<div x-data="awosIndexPage({
        allIds: @js($records->pluck('id')->values()->all()),
        initialFilterOpen: {{ $hasAdvancedFilter ? 'true' : 'false' }},
        hasChartData: {{ $hasChartData ? 'true' : 'false' }},
        chartData: @js($chartPayload),
        latestWindDir: @js($latestRecord?->wind_dir_10m ?? $latestRecord?->wind_dir_2m),
        latestWindSpd: @js($latestRecord?->wind_spd_10m_kt ?? $latestRecord?->wind_spd_2m_kt)
     })"
     class="space-y-6 pb-10">

    {{-- Flash Alerts --}}
    @if (session('success'))
        <div class="flex items-center gap-2.5 rounded-2xl border border-emerald-500/40 bg-gradient-to-r from-emerald-500/15 to-teal-500/10 px-4 py-3 text-xs font-medium text-emerald-800 dark:text-emerald-200 shadow-xs hover:shadow-md hover:shadow-emerald-500/10 transition-all">
            <span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-emerald-500 text-white text-[11px] font-bold shadow-xs">✓</span>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if (session('error'))
        <div class="flex items-center gap-2.5 rounded-2xl border border-rose-500/40 bg-gradient-to-r from-rose-500/15 to-orange-500/10 px-4 py-3 text-xs font-medium text-rose-800 dark:text-rose-200 shadow-xs hover:shadow-md hover:shadow-rose-500/10 transition-all">
            <span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-rose-500 text-white text-[11px] font-bold shadow-xs">!</span>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- Toast AJAX --}}
    <div x-show="toast.show" x-transition x-cloak
         :class="toast.error ? 'bg-gradient-to-r from-rose-600 to-orange-600' : 'bg-gradient-to-r from-emerald-600 to-teal-600'"
         class="fixed bottom-5 right-5 z-50 rounded-xl px-4 py-3 text-xs font-semibold text-white shadow-xl">
        <span x-text="toast.text"></span>
    </div>

    {{-- Page Header Banner --}}
    <div class="relative overflow-hidden rounded-2xl border border-sky-200/80 dark:border-slate-800 bg-gradient-to-br from-white via-sky-50/50 to-indigo-50/60 dark:from-slate-900 dark:via-sky-950/25 dark:to-indigo-950/30 p-5 sm:p-6 shadow-xs">
        <div class="h-1 w-full bg-gradient-to-r from-sky-500 via-teal-400 via-amber-400 to-indigo-500 absolute top-0 left-0"></div>
        <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-cyan-500/15 blur-3xl"></div>
        <div class="pointer-events-none absolute -left-16 -bottom-16 h-48 w-48 rounded-full bg-indigo-500/15 blur-3xl"></div>

        <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="min-w-0 space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-mono font-semibold border transition-colors {{ $statusBadge['pill'] }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $statusBadge['dot'] }}"></span>
                        <span>{{ $primaryDevice['device_id'] }} &middot; {{ $primaryDevice['status'] }}</span>
                    </span>

                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-mono font-semibold border transition-colors {{ $latestQcBadge }}">
                        QC: {{ $latestQc['status'] }}
                    </span>

                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-mono text-sky-700 dark:text-sky-300 bg-sky-500/10 border border-sky-500/20 hover:bg-sky-500/20 transition-colors">
                        <span class="opacity-75">Observasi:</span>
                        <strong class="font-bold">
                            {{ $latestRecord?->data_timestamp?->copy()->timezone('UTC')->format('d M H:i') ?? '—' }} UTC
                        </strong>
                    </span>
                </div>

                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight bg-gradient-to-r from-slate-900 via-sky-900 to-indigo-900 dark:from-white dark:via-sky-200 dark:to-indigo-200 bg-clip-text text-transparent">
                        Data Pengamatan AWOS
                    </h1>
                    <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">
                        Bandara Maimun Saleh (<span class="font-mono font-semibold text-sky-600 dark:text-sky-400">{{ $station['icao'] }}/{{ $station['iata'] }}</span>) &middot; WMO {{ $station['wmo_id'] }} &middot; Elevasi {{ $station['elevation'] }} m
                    </p>
                </div>
            </div>

            {{-- Action Buttons --}}
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <div class="relative" @click.outside="toolsOpen = false">
                    <button type="button" @click="toolsOpen = !toolsOpen"
                            class="group inline-flex items-center gap-2 whitespace-nowrap rounded-xl border border-sky-200 dark:border-slate-700 bg-white/95 dark:bg-slate-800/90 hover:border-sky-400 dark:hover:border-sky-500 hover:bg-sky-50 dark:hover:bg-sky-950/60 hover:text-sky-700 dark:hover:text-sky-300 hover:shadow-md hover:shadow-sky-500/15 hover:-translate-y-0.5 active:scale-95 px-3.5 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200 shadow-2xs transition-all duration-200 cursor-pointer">
                        <svg width="14" height="14" class="w-3.5 h-3.5 text-sky-500 shrink-0 transition-transform duration-300 group-hover:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>Alat &amp; Sinkronisasi</span>
                        <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform duration-200" :class="toolsOpen ? 'rotate-180 text-sky-500' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>

                    <div x-show="toolsOpen" x-transition.origin.top.right x-cloak
                         class="absolute right-0 mt-2 w-68 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-1.5 shadow-xl z-30 space-y-0.5">
                        <button type="button"
                                @click="toolsOpen = false; postAction('{{ route('app.weather.awos.pull-server') }}').then(r => { if (r) setTimeout(() => location.reload(), 900); })"
                                class="group w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-sky-500/10 hover:text-sky-700 dark:hover:text-sky-300 hover:translate-x-1 transition-all duration-150 cursor-pointer">
                            <span class="w-7 h-7 rounded-lg bg-sky-500/15 text-sky-600 dark:text-sky-400 group-hover:bg-sky-500 group-hover:text-white flex items-center justify-center shrink-0 transition-colors">
                                <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10"/></svg>
                            </span>
                            <div>
                                <div class="font-semibold">Tarik Data Server AWOS</div>
                                <div class="text-[10px] text-slate-400">Polling payload terbaru dari logger</div>
                            </div>
                        </button>

                        <button type="button"
                                @click="toolsOpen = false; postAction('{{ route('app.weather.awos.sync-to-aws') }}')"
                                class="group w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-indigo-500/10 hover:text-indigo-700 dark:hover:text-indigo-300 hover:translate-x-1 transition-all duration-150 cursor-pointer">
                            <span class="w-7 h-7 rounded-lg bg-indigo-500/15 text-indigo-600 dark:text-indigo-400 group-hover:bg-indigo-500 group-hover:text-white flex items-center justify-center shrink-0 transition-colors">
                                <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                            </span>
                            <div>
                                <div class="font-semibold">Bridge AWOS &rarr; Data AWS</div>
                                <div class="text-[10px] text-slate-400">Kirim 60 record valid (filter FAIL QC)</div>
                            </div>
                        </button>

                        <button type="button"
                                @click="toolsOpen = false; runwayOpen = !runwayOpen"
                                class="group w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-teal-500/10 hover:text-teal-700 dark:hover:text-teal-300 hover:translate-x-1 transition-all duration-150 cursor-pointer">
                            <span class="w-7 h-7 rounded-lg bg-teal-500/15 text-teal-600 dark:text-teal-400 group-hover:bg-teal-500 group-hover:text-white flex items-center justify-center shrink-0 transition-colors">
                                <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                            </span>
                            <div>
                                <div class="font-semibold">Kalkulator Angin Runway</div>
                                <div class="text-[10px] text-slate-400">Hitung Headwind / Crosswind {{ $station['icao'] }}</div>
                            </div>
                        </button>

                        <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>

                        <button type="button"
                                @click="toolsOpen = false; modalCsv = true"
                                class="group w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-emerald-500/10 hover:text-emerald-700 dark:hover:text-emerald-300 hover:translate-x-1 transition-all duration-150 cursor-pointer">
                            <span class="w-7 h-7 rounded-lg bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 group-hover:bg-emerald-500 group-hover:text-white flex items-center justify-center shrink-0 transition-colors">
                                <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                            </span>
                            <div>
                                <div class="font-semibold">Import CSV Logger</div>
                                <div class="text-[10px] text-slate-400">Unggah arsip logger AWOS (.csv)</div>
                            </div>
                        </button>

                        <a href="{{ route('app.weather.awos.export', request()->only(['start_date', 'end_date'])) }}"
                           class="group w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-cyan-500/10 hover:text-cyan-700 dark:hover:text-cyan-300 hover:translate-x-1 transition-all duration-150">
                            <span class="w-7 h-7 rounded-lg bg-cyan-500/15 text-cyan-600 dark:text-cyan-400 group-hover:bg-cyan-500 group-hover:text-white flex items-center justify-center shrink-0 transition-colors">
                                <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            </span>
                            <div>
                                <div class="font-semibold">Export CSV</div>
                                <div class="text-[10px] text-slate-400">Unduh dataset AWOS lengkap</div>
                            </div>
                        </a>
                    </div>
                </div>

                <a href="{{ route('app.weather.awos.create') }}"
                   class="group inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl bg-gradient-to-r from-sky-500 via-blue-600 to-indigo-600 hover:from-sky-400 hover:via-blue-500 hover:to-indigo-500 px-4 py-2.5 text-xs font-semibold text-white shadow-md shadow-sky-500/30 hover:shadow-lg hover:shadow-indigo-500/35 hover:-translate-y-0.5 active:scale-95 transition-all duration-200">
                    <span class="text-sm font-bold leading-none transition-transform duration-200 group-hover:rotate-90">+</span>
                    <span>Input AWOS</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Optional Collapsible Runway Wind Component Strip --}}
    <div x-show="runwayOpen" x-transition x-cloak
         class="relative overflow-hidden rounded-2xl border border-teal-300/80 dark:border-teal-800/60 bg-gradient-to-r from-teal-50/80 via-sky-50/70 to-indigo-50/80 dark:from-teal-950/30 dark:via-sky-950/20 dark:to-indigo-950/30 px-4 py-3.5 flex flex-wrap items-center justify-between gap-4 shadow-xs">
        <div class="flex flex-wrap items-center gap-3">
            <span class="inline-flex items-center gap-1.5 text-xs font-bold text-teal-700 dark:text-teal-300">
                <span class="w-2 h-2 rounded-full bg-teal-500 animate-pulse"></span>
                Komponen Angin Runway ({{ $station['icao'] }})
            </span>
            <div class="inline-flex items-center gap-1.5 text-xs">
                <label class="text-slate-600 dark:text-slate-400 font-medium">Heading True (°):</label>
                <input type="number" x-model.number="runwayHeading" min="0" max="360"
                       class="w-20 rounded-lg border border-teal-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-1 font-mono text-xs font-semibold text-slate-900 dark:text-white focus:border-teal-500 focus:outline-none">
                <button type="button" @click="runwayHeading = 180"
                        :class="runwayHeading === 180 ? 'bg-teal-500 text-white shadow-xs' : 'bg-white/90 dark:bg-slate-800 text-teal-700 dark:text-teal-300 hover:bg-teal-500 hover:text-white'"
                        class="px-2.5 py-1 rounded-lg border border-teal-500/25 text-[11px] font-mono font-semibold transition-all cursor-pointer">RWY 18</button>
                <button type="button" @click="runwayHeading = 360"
                        :class="runwayHeading === 360 ? 'bg-teal-500 text-white shadow-xs' : 'bg-white/90 dark:bg-slate-800 text-teal-700 dark:text-teal-300 hover:bg-teal-500 hover:text-white'"
                        class="px-2.5 py-1 rounded-lg border border-teal-500/25 text-[11px] font-mono font-semibold transition-all cursor-pointer">RWY 36</button>
            </div>
        </div>
        <div class="flex items-center gap-4 text-xs font-mono">
            <template x-if="runwayComponents">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="px-2.5 py-1 rounded-lg bg-emerald-500/15 border border-emerald-500/25 text-emerald-700 dark:text-emerald-300">
                        Headwind: <strong x-text="runwayComponents.headwind"></strong>
                    </span>
                    <span class="px-2.5 py-1 rounded-lg bg-amber-500/15 border border-amber-500/25 text-amber-700 dark:text-amber-300">
                        Tailwind: <strong x-text="runwayComponents.tailwind"></strong>
                    </span>
                    <span class="px-2.5 py-1 rounded-lg bg-sky-500/15 border border-sky-500/25 text-sky-700 dark:text-sky-300">
                        Crosswind: <strong x-text="runwayComponents.crosswind"></strong>
                    </span>
                </div>
            </template>
            <template x-if="!runwayComponents">
                <span class="text-slate-500 dark:text-slate-400">Menunggu observasi angin aktif...</span>
            </template>
            <button type="button" @click="runwayOpen = false"
                    class="w-7 h-7 rounded-lg bg-white/80 dark:bg-slate-800 text-slate-500 hover:bg-rose-500 hover:text-white flex items-center justify-center transition-colors cursor-pointer">✕</button>
        </div>
    </div>

    {{-- 4 Harmonized Colorful Aviation Telemetry KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        {{-- KPI 1: Surface Wind (10m) — Teal / Emerald Theme --}}
        <div class="group relative overflow-hidden rounded-2xl border border-teal-200/80 dark:border-teal-900/50 bg-gradient-to-br from-white via-white to-teal-50/70 dark:from-slate-900 dark:via-slate-900 dark:to-teal-950/30 p-5 shadow-2xs hover:border-teal-400 dark:hover:border-teal-500/70 hover:-translate-y-1 hover:shadow-lg hover:shadow-teal-500/15 transition-all duration-200 flex flex-col justify-between">
            <div class="h-1 w-full bg-gradient-to-r from-teal-400 to-emerald-600 absolute top-0 left-0 opacity-80 group-hover:opacity-100 transition-opacity"></div>
            <div class="flex items-center justify-between gap-2 pt-0.5">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-teal-500/15 text-teal-600 dark:text-teal-400 group-hover:bg-teal-500 group-hover:text-white flex items-center justify-center transition-colors">
                        <svg width="13" height="13" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </span>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                        Surface Wind (10m)
                    </span>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-teal-500/15 text-teal-700 dark:text-teal-300 border border-teal-500/20">
                    {{ $latestRecord?->wind_dir_10m !== null ? str_pad((string)$latestRecord->wind_dir_10m, 3, '0', STR_PAD_LEFT) . '°' : 'VRB / —' }}
                    {{ $latestRecord?->wind_variation_code ? '· ' . $latestRecord->wind_variation_code : '' }}
                </span>
            </div>

            <div class="my-3 flex items-baseline gap-2 tabular-nums">
                @if ($latestRecord?->wind_spd_10m_kt !== null)
                    <span class="text-2xl sm:text-[26px] font-extrabold font-mono tracking-tight text-teal-600 dark:text-teal-400 group-hover:scale-105 origin-left transition-transform">
                        {{ number_format($latestRecord->wind_spd_10m_kt, 1) }}
                    </span>
                    <span class="text-xs font-mono font-medium text-slate-500 dark:text-slate-400">kt</span>
                    @if ($latestRecord?->wind_speed_10m_ms !== null)
                        <span class="text-xs font-mono text-teal-700/80 dark:text-teal-300/80">({{ $latestRecord->wind_speed_10m_ms }} m/s)</span>
                    @endif
                @else
                    <span class="text-2xl font-semibold text-slate-300 dark:text-slate-600">—</span>
                    <span class="text-xs font-mono text-slate-400">kt</span>
                @endif
            </div>

            <div class="pt-3 border-t border-teal-100 dark:border-slate-800/80 flex items-center justify-between text-[11px] tabular-nums text-slate-500 dark:text-slate-400">
                <span>Gust: <strong class="font-mono font-semibold text-rose-600 dark:text-rose-400">{{ $latestRecord?->effective_gust_10m_kt !== null ? number_format($latestRecord->effective_gust_10m_kt, 1) . ' kt' : '—' }}</strong></span>
                <span>2m: <strong class="font-mono font-semibold text-sky-600 dark:text-sky-400">{{ $latestRecord?->wind_spd_2m_kt !== null ? number_format($latestRecord->wind_spd_2m_kt, 1) . ' kt' : '—' }}</strong></span>
            </div>
        </div>

        {{-- KPI 2: Tekanan Penerbangan (QNH) — Indigo / Purple Theme --}}
        <div class="group relative overflow-hidden rounded-2xl border border-indigo-200/80 dark:border-indigo-900/50 bg-gradient-to-br from-white via-white to-indigo-50/70 dark:from-slate-900 dark:via-slate-900 dark:to-indigo-950/30 p-5 shadow-2xs hover:border-indigo-400 dark:hover:border-indigo-500/70 hover:-translate-y-1 hover:shadow-lg hover:shadow-indigo-500/15 transition-all duration-200 flex flex-col justify-between">
            <div class="h-1 w-full bg-gradient-to-r from-indigo-500 to-purple-600 absolute top-0 left-0 opacity-80 group-hover:opacity-100 transition-opacity"></div>
            <div class="flex items-center justify-between gap-2 pt-0.5">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-indigo-500/15 text-indigo-600 dark:text-indigo-400 group-hover:bg-indigo-500 group-hover:text-white flex items-center justify-center transition-colors">
                        <svg width="13" height="13" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    </span>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                        Tekanan QNH
                    </span>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 border border-indigo-500/20">
                    {{ $latestRecord?->qnh_metar_code ?? 'QNH' }}{{ $latestRecord?->qnh_inhg !== null ? ' · ' . number_format($latestRecord->qnh_inhg, 2) . '"' : '' }}
                </span>
            </div>

            <div class="my-3 flex items-baseline gap-2 tabular-nums">
                @if ($latestRecord?->qnh_1m_mb !== null)
                    <span class="text-2xl sm:text-[26px] font-extrabold font-mono tracking-tight text-indigo-600 dark:text-indigo-400 group-hover:scale-105 origin-left transition-transform">
                        {{ number_format($latestRecord->qnh_1m_mb, 1) }}
                    </span>
                    <span class="text-xs font-mono font-medium text-slate-500 dark:text-slate-400">hPa</span>
                @else
                    <span class="text-2xl font-semibold text-slate-300 dark:text-slate-600">—</span>
                    <span class="text-xs font-mono text-slate-400">hPa</span>
                @endif
            </div>

            <div class="pt-3 border-t border-indigo-100 dark:border-slate-800/80 flex items-center justify-between text-[11px] tabular-nums text-slate-500 dark:text-slate-400">
                <span>QFE: <strong class="font-mono font-semibold text-purple-600 dark:text-purple-400">{{ $latestRecord?->qfe_1m_mb !== null ? number_format($latestRecord->qfe_1m_mb, 1) . ' hPa' : '—' }}</strong></span>
                <span>BPLOW: <strong class="font-mono font-semibold text-slate-700 dark:text-slate-200">{{ $latestRecord?->bplow_1m_mb !== null ? number_format($latestRecord->bplow_1m_mb, 1) : '—' }}</strong></span>
            </div>
        </div>

        {{-- KPI 3: Suhu & Titik Embun (5m) — Amber / Orange Theme --}}
        <div class="group relative overflow-hidden rounded-2xl border border-amber-200/80 dark:border-amber-900/50 bg-gradient-to-br from-white via-white to-amber-50/70 dark:from-slate-900 dark:via-slate-900 dark:to-amber-950/30 p-5 shadow-2xs hover:border-amber-400 dark:hover:border-amber-500/70 hover:-translate-y-1 hover:shadow-lg hover:shadow-amber-500/15 transition-all duration-200 flex flex-col justify-between">
            <div class="h-1 w-full bg-gradient-to-r from-amber-400 to-orange-500 absolute top-0 left-0 opacity-80 group-hover:opacity-100 transition-opacity"></div>
            <div class="flex items-center justify-between gap-2 pt-0.5">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-amber-500/15 text-amber-600 dark:text-amber-400 group-hover:bg-amber-500 group-hover:text-white flex items-center justify-center transition-colors">
                        <svg width="13" height="13" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    </span>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                        Suhu &amp; Titik Embun
                    </span>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/20">
                    RH {{ $latestRecord?->rh_5m !== null ? round($latestRecord->rh_5m) . '%' : '—' }}
                </span>
            </div>

            <div class="my-3 flex items-baseline gap-2 tabular-nums">
                @if ($latestRecord?->at_5m_c !== null)
                    <span class="text-2xl sm:text-[26px] font-extrabold font-mono tracking-tight text-amber-600 dark:text-amber-400 group-hover:scale-105 origin-left transition-transform">
                        {{ number_format($latestRecord->at_5m_c, 1) }}
                    </span>
                    <span class="text-xs font-mono font-medium text-slate-500 dark:text-slate-400">°C</span>
                    @if ($latestRecord?->dew_point_spread !== null)
                        <span class="text-xs font-mono text-amber-700/80 dark:text-amber-300/80">(ΔT {{ $latestRecord->dew_point_spread }}°C)</span>
                    @endif
                @else
                    <span class="text-2xl font-semibold text-slate-300 dark:text-slate-600">—</span>
                    <span class="text-xs font-mono text-slate-400">°C</span>
                @endif
            </div>

            <div class="pt-3 border-t border-amber-100 dark:border-slate-800/80 flex items-center justify-between text-[11px] tabular-nums text-slate-500 dark:text-slate-400">
                <span>Dew Point (Td)</span>
                <strong class="font-mono font-semibold text-emerald-600 dark:text-emerald-400">
                    {{ $latestRecord?->dp_5m_c !== null ? number_format($latestRecord->dp_5m_c, 1) . ' °C' : '—' }}
                </strong>
            </div>
        </div>

        {{-- KPI 4: Curah Hujan & Radiasi — Cyan / Yellow Theme --}}
        <div class="group relative overflow-hidden rounded-2xl border border-cyan-200/80 dark:border-cyan-900/50 bg-gradient-to-br from-white via-white to-cyan-50/70 dark:from-slate-900 dark:via-slate-900 dark:to-cyan-950/30 p-5 shadow-2xs hover:border-cyan-400 dark:hover:border-cyan-500/70 hover:-translate-y-1 hover:shadow-lg hover:shadow-cyan-500/15 transition-all duration-200 flex flex-col justify-between">
            <div class="h-1 w-full bg-gradient-to-r from-cyan-400 via-sky-500 to-amber-400 absolute top-0 left-0 opacity-80 group-hover:opacity-100 transition-opacity"></div>
            <div class="flex items-center justify-between gap-2 pt-0.5">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-cyan-500/15 text-cyan-600 dark:text-cyan-400 group-hover:bg-cyan-500 group-hover:text-white flex items-center justify-center transition-colors">
                        <svg width="13" height="13" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z"/></svg>
                    </span>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                        Hujan &amp; Radiasi
                    </span>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-cyan-500/15 text-cyan-700 dark:text-cyan-300 border border-cyan-500/20">
                    {{ $latestRecord?->data_timestamp?->copy()->timezone('UTC')->format('H:i') . ' UTC' ?? '1H / 6H' }}
                </span>
            </div>

            <div class="my-3 flex items-baseline gap-2 tabular-nums">
                @if ($latestRecord?->pp_1h_mm !== null)
                    <span class="text-2xl sm:text-[26px] font-extrabold font-mono tracking-tight text-cyan-600 dark:text-cyan-400 group-hover:scale-105 origin-left transition-transform">
                        {{ number_format($latestRecord->pp_1h_mm, 1) }}
                    </span>
                    <span class="text-xs font-mono font-medium text-slate-500 dark:text-slate-400">mm / 1j</span>
                @else
                    <span class="text-2xl font-semibold text-slate-300 dark:text-slate-600">—</span>
                    <span class="text-xs font-mono text-slate-400">mm / 1j</span>
                @endif
            </div>

            <div class="pt-3 border-t border-cyan-100 dark:border-slate-800/80 flex items-center justify-between text-[11px] tabular-nums text-slate-500 dark:text-slate-400">
                <span>6j: <strong class="font-mono font-semibold text-sky-600 dark:text-sky-400">{{ $latestRecord?->pp_6h_mm !== null ? number_format($latestRecord->pp_6h_mm, 1) . ' mm' : '—' }}</strong></span>
                <span>SR: <strong class="font-mono font-semibold text-amber-600 dark:text-amber-400">{{ $latestRecord?->sr_6m_w_m2 !== null ? round($latestRecord->sr_6m_w_m2) . ' W/m²' : '—' }}</strong></span>
            </div>
        </div>
    </div>

    {{-- Panel Grafik Tren Chart.js --}}
    @if ($hasChartData)
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 overflow-hidden shadow-2xs hover:border-sky-300/80 dark:hover:border-slate-700 transition-colors">
            <div class="px-4 sm:px-5 py-3.5 border-b border-slate-200/80 dark:border-slate-800/80 bg-gradient-to-r from-slate-50 via-sky-50/40 to-indigo-50/40 dark:from-slate-900 dark:via-sky-950/20 dark:to-indigo-950/20 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-gradient-to-tr from-sky-500 to-indigo-500 animate-pulse"></span>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-100">
                        Tren Parameter AWOS
                    </h2>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-sky-500/10 text-sky-600 dark:text-sky-400">
                        {{ count($chartPayload) }} titik
                    </span>
                </div>

                <div class="flex items-center gap-2">
                    <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-slate-100 dark:bg-slate-950 border border-slate-200/80 dark:border-slate-800">
                        @foreach (['1h' => '1J', '6h' => '6J', '24h' => '24J', '7d' => '7H'] as $rKey => $rLabel)
                            <a href="{{ route('app.weather.awos', array_merge(request()->except('page'), ['chart_range' => $rKey])) }}"
                               class="px-2.5 py-1 rounded-lg text-[11px] font-mono font-semibold transition-all duration-150 {{ $filters['chart_range'] === $rKey
                                   ? 'bg-gradient-to-r from-sky-500 to-indigo-500 text-white shadow-sm'
                                   : 'text-slate-600 dark:text-slate-400 hover:bg-white dark:hover:bg-slate-800 hover:text-sky-600 dark:hover:text-sky-300' }}">
                                {{ $rLabel }}
                            </a>
                        @endforeach
                    </div>

                    <button type="button" @click="toggleCharts()"
                            class="px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-[11px] font-semibold text-slate-700 dark:text-slate-200 hover:border-sky-400 hover:bg-sky-500 hover:text-white hover:shadow-sm transition-all duration-150 cursor-pointer"
                            x-text="chartsOpen ? 'Tutup Grafik' : 'Buka Grafik'"></button>
                </div>
            </div>

            <div x-show="chartsOpen" x-transition class="p-4 sm:p-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="rounded-xl border border-teal-200/70 dark:border-teal-900/40 bg-gradient-to-b from-teal-50/40 to-white dark:from-teal-950/20 dark:to-slate-950/50 p-3.5 hover:border-teal-400 hover:shadow-md hover:shadow-teal-500/10 transition-all duration-200">
                        <div class="flex items-center gap-1.5 text-[11px] font-bold text-teal-700 dark:text-teal-300 mb-2">
                            <span class="w-2 h-2 rounded-full bg-teal-500"></span>
                            <span>Surface Wind 10m, 2m &amp; Gust (kt)</span>
                        </div>
                        <div class="h-44"><canvas id="chartAwosWind"></canvas></div>
                    </div>

                    <div class="rounded-xl border border-indigo-200/70 dark:border-indigo-900/40 bg-gradient-to-b from-indigo-50/40 to-white dark:from-indigo-950/20 dark:to-slate-950/50 p-3.5 hover:border-indigo-400 hover:shadow-md hover:shadow-indigo-500/10 transition-all duration-200">
                        <div class="flex items-center gap-1.5 text-[11px] font-bold text-indigo-700 dark:text-indigo-300 mb-2">
                            <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                            <span>Tekanan Penerbangan QNH &amp; QFE (hPa)</span>
                        </div>
                        <div class="h-44"><canvas id="chartAwosPress"></canvas></div>
                    </div>

                    <div class="rounded-xl border border-amber-200/70 dark:border-amber-900/40 bg-gradient-to-b from-amber-50/40 to-white dark:from-amber-950/20 dark:to-slate-950/50 p-3.5 hover:border-amber-400 hover:shadow-md hover:shadow-amber-500/10 transition-all duration-200">
                        <div class="flex items-center gap-1.5 text-[11px] font-bold text-amber-700 dark:text-amber-300 mb-2">
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                            <span>Suhu Udara &amp; Titik Embun 5m (°C)</span>
                        </div>
                        <div class="h-44"><canvas id="chartAwosTemp"></canvas></div>
                    </div>

                    <div class="rounded-xl border border-yellow-200/80 dark:border-yellow-900/40 bg-gradient-to-b from-yellow-50/50 to-white dark:from-yellow-950/20 dark:to-slate-950/50 p-3.5 hover:border-yellow-400 hover:shadow-md hover:shadow-yellow-500/10 transition-all duration-200">
                        <div class="flex items-center gap-1.5 text-[11px] font-bold text-yellow-700 dark:text-yellow-300 mb-2">
                            <span class="w-2 h-2 rounded-full bg-yellow-500"></span>
                            <span>Radiasi Matahari 6m (W/m²)</span>
                        </div>
                        <div class="h-44"><canvas id="chartAwosSolar"></canvas></div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Unified Data Workbench Card --}}
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 overflow-hidden shadow-2xs">

        {{-- Single-Row Toolbar --}}
        <div class="p-3.5 sm:px-5 border-b border-slate-200/80 dark:border-slate-800/80 bg-gradient-to-r from-slate-50/80 via-white to-sky-50/40 dark:from-slate-900 dark:via-slate-900 dark:to-sky-950/20 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-3">
            @php
                $tabs = [
                    'all' => 'Semua',
                    'today' => 'Hari Ini',
                    'yesterday' => 'Kemarin',
                    '7days' => '7 Hari',
                    'month' => 'Bulan Ini',
                ];
            @endphp
            <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-slate-100/90 dark:bg-slate-950 border border-slate-200/80 dark:border-slate-800 self-start overflow-x-auto max-w-full">
                @foreach ($tabs as $tabKey => $tabLabel)
                    <a href="{{ route('app.weather.awos', array_merge(request()->except('page'), ['tab' => $tabKey])) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium whitespace-nowrap transition-all duration-150 {{ $filters['tab'] === $tabKey
                           ? 'bg-gradient-to-r from-sky-500 to-indigo-500 text-white font-semibold shadow-sm'
                           : 'text-slate-600 dark:text-slate-400 hover:bg-white dark:hover:bg-slate-800 hover:text-sky-600 dark:hover:text-sky-300 hover:shadow-2xs' }}">
                        <span>{{ $tabLabel }}</span>
                        <span class="px-1.5 py-0.2 rounded-md text-[10px] font-mono tabular-nums {{ $filters['tab'] === $tabKey ? 'bg-white/20 text-white font-bold' : 'bg-slate-200/70 dark:bg-slate-800 text-slate-600 dark:text-slate-400' }}">
                            {{ $counts[$tabKey] }}
                        </span>
                    </a>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ route('app.weather.awos') }}" class="relative flex-1 sm:w-52">
                    <input type="hidden" name="tab" value="{{ $filters['tab'] }}">
                    <input type="hidden" name="interval" value="{{ $filters['interval'] }}">
                    <svg width="14" height="14" class="w-3.5 h-3.5 text-sky-500 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari waktu / device..."
                           class="h-9 w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 pl-8 pr-3 text-xs text-slate-900 dark:text-white placeholder:text-slate-400 hover:border-sky-400 focus:bg-white dark:focus:bg-slate-900 focus:outline-hidden focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 transition-all">
                </form>

                <select onchange="window.location.href = this.value"
                        aria-label="Filter Interval Waktu"
                        class="h-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:border-sky-400 hover:bg-sky-50/50 dark:hover:bg-slate-700/80 focus:outline-hidden focus:border-sky-500 transition-all cursor-pointer">
                    @foreach (['all' => 'Interval: Semua', '10min' => 'Interval: 10 Menit', 'hourly' => 'Interval: Per Jam (:00)', 'main' => 'Interval: Jam Utama'] as $iKey => $iLabel)
                        <option value="{{ route('app.weather.awos', array_merge(request()->except('page'), ['interval' => $iKey])) }}"
                                @selected($filters['interval'] === $iKey)>
                            {{ $iLabel }}
                        </option>
                    @endforeach
                </select>

                <button type="button" @click="filterOpen = !filterOpen"
                        :class="filterOpen ? 'border-sky-500 bg-sky-500 text-white shadow-sm shadow-sky-500/25' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:border-sky-400 hover:bg-sky-50 dark:hover:bg-sky-950/40 hover:text-sky-600 dark:hover:text-sky-300'"
                        class="h-9 inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl border px-3 text-xs font-semibold transition-all duration-150 cursor-pointer">
                    <svg width="14" height="14" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    <span>Filter</span>
                    @if ($hasAdvancedFilter)
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-ping"></span>
                    @endif
                </button>

                <div class="relative" @click.outside="colsOpen = false">
                    <button type="button" @click="colsOpen = !colsOpen"
                            :class="colsOpen ? 'border-indigo-500 bg-indigo-500 text-white shadow-sm' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:border-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 hover:text-indigo-600 dark:hover:text-indigo-300'"
                            class="h-9 inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl border px-3 text-xs font-semibold transition-all duration-150 cursor-pointer">
                        <svg width="14" height="14" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7"/></svg>
                        <span>Kolom</span>
                    </button>

                    <div x-show="colsOpen" x-transition.origin.top.right x-cloak
                         class="absolute right-0 mt-2 w-56 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-2 shadow-xl z-30 space-y-1">
                        @foreach ([
                            'wind10' => 'Angin 10m (dd/FF/Gust)',
                            'wind2' => 'Angin 2m (dd/FF)',
                            'temp' => 'Suhu, Td & RH (5m)',
                            'pressure' => 'Tekanan (QNH / QFE)',
                            'rainSolar' => 'Hujan 1j/6j & Radiasi',
                            'qc' => 'Status QC',
                        ] as $cKey => $cLabel)
                            <label class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-xs text-slate-700 dark:text-slate-200 hover:bg-indigo-500/10 hover:text-indigo-700 dark:hover:text-indigo-300 transition-colors cursor-pointer">
                                <input type="checkbox" :checked="cols.{{ $cKey }}" @change="toggleCol('{{ $cKey }}')"
                                       class="rounded border-slate-300 dark:border-slate-700 text-indigo-500">
                                <span>{{ $cLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Collapsible Advanced Filter Drawer --}}
        <div x-show="filterOpen" x-transition x-cloak
             class="px-4 sm:px-5 py-4 bg-gradient-to-r from-sky-50/70 via-slate-50/80 to-indigo-50/70 dark:from-slate-950/70 dark:via-sky-950/20 dark:to-indigo-950/20 border-b border-slate-200/80 dark:border-slate-800/80">
            <form method="GET" action="{{ route('app.weather.awos') }}"
                  class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                <input type="hidden" name="tab" value="{{ $filters['tab'] }}">
                <input type="hidden" name="interval" value="{{ $filters['interval'] }}">

                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">Dari Tanggal (UTC)</label>
                    <input type="date" name="start_date" value="{{ $filters['start_date'] }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-white hover:border-sky-400 focus:border-sky-500 focus:outline-none transition-colors">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">Sampai Tanggal (UTC)</label>
                    <input type="date" name="end_date" value="{{ $filters['end_date'] }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-white hover:border-sky-400 focus:border-sky-500 focus:outline-none transition-colors">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">Perangkat (Device ID)</label>
                    <select name="device" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-white hover:border-sky-400 focus:border-sky-500 focus:outline-none transition-colors">
                        <option value="all">Semua Perangkat</option>
                        @foreach ($deviceStatuses as $dev)
                            <option value="{{ $dev['device_id'] }}" @selected($filters['device'] === $dev['device_id'])>{{ $dev['device_id'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">Evaluasi QC</label>
                    <select name="qc" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-white hover:border-sky-400 focus:border-sky-500 focus:outline-none transition-colors">
                        <option value="all" @selected($filters['qc'] === 'all')>Semua Data</option>
                        <option value="PASS" @selected($filters['qc'] === 'PASS')>Lolos QC (PASS)</option>
                        <option value="ANOMALY" @selected($filters['qc'] === 'ANOMALY')>Perlu Cek (Anomali)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">Baris / Halaman</label>
                    <select name="per_page" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-white hover:border-sky-400 focus:border-sky-500 focus:outline-none transition-colors">
                        @foreach ([12, 24, 48, 96] as $pp)
                            <option value="{{ $pp }}" @selected($filters['per_page'] === $pp)>{{ $pp }} baris</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit"
                            class="flex-1 rounded-xl bg-gradient-to-r from-sky-500 to-indigo-500 hover:from-sky-400 hover:to-indigo-400 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:shadow-md hover:shadow-sky-500/25 hover:-translate-y-0.5 active:scale-95 transition-all cursor-pointer">
                        Terapkan
                    </button>
                    <a href="{{ route('app.weather.awos') }}"
                       class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:border-slate-400 transition-all">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        {{-- Bulk Action Bar --}}
        <div x-show="selectedIds.length > 0" x-transition x-cloak
             class="px-5 py-2.5 bg-gradient-to-r from-rose-500/15 to-orange-500/10 border-b border-rose-500/25 flex items-center justify-between gap-4">
            <span class="text-xs font-semibold text-rose-700 dark:text-rose-300">
                <strong x-text="selectedIds.length"></strong> rekaman AWOS dipilih
            </span>
            <form method="POST" action="{{ route('app.weather.awos.bulk-destroy') }}"
                  onsubmit="return confirm('Hapus seluruh rekaman AWOS yang dipilih?')">
                @csrf
                <template x-for="id in selectedIds" :key="id">
                    <input type="hidden" name="ids[]" :value="id">
                </template>
                <button type="submit"
                        class="rounded-lg bg-rose-600 hover:bg-rose-500 px-3 py-1 text-xs font-semibold text-white shadow-sm hover:shadow-md hover:shadow-rose-500/25 hover:-translate-y-0.5 active:scale-95 transition-all cursor-pointer">
                    Hapus Terpilih
                </button>
            </form>
        </div>

        {{-- Table or Empty State --}}
        @if ($records->isEmpty())
            <div class="px-6 py-16 text-center">
                <div class="max-w-md mx-auto space-y-4">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-sky-500/20 to-indigo-500/20 text-sky-600 dark:text-sky-400 flex items-center justify-center mx-auto shadow-xs">
                        <svg width="22" height="22" class="w-5.5 h-5.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z"/></svg>
                    </div>
                    <div class="space-y-1">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Belum Ada Rekaman Data AWOS</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                            Belum ada observasi sensor penerbangan pada rentang filter ini. Anda dapat menarik data dari server AWOS, mengunggah CSV logger, atau melakukan input manual.
                        </p>
                    </div>
                    <div class="pt-1 flex flex-wrap items-center justify-center gap-2.5">
                        <button type="button"
                                @click="postAction('{{ route('app.weather.awos.pull-server') }}').then(r => { if (r) setTimeout(() => location.reload(), 900); })"
                                class="h-9 inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl bg-gradient-to-r from-sky-500 to-indigo-500 hover:from-sky-400 hover:to-indigo-400 px-4 text-xs font-semibold text-white shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all cursor-pointer">
                            <span>Tarik Data Server</span>
                        </button>
                        <button type="button" @click="modalCsv = true"
                                class="h-9 inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl border border-emerald-300 dark:border-emerald-800 bg-emerald-50/70 dark:bg-emerald-950/30 hover:bg-emerald-500 hover:text-white hover:border-emerald-500 px-4 text-xs font-semibold text-emerald-700 dark:text-emerald-300 transition-all cursor-pointer">
                            <span>Import CSV</span>
                        </button>
                        <a href="{{ route('app.weather.awos.create') }}"
                           class="h-9 inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl border border-sky-300 dark:border-sky-800 bg-sky-50/70 dark:bg-sky-950/30 hover:bg-sky-500 hover:text-white hover:border-sky-500 px-4 text-xs font-semibold text-sky-700 dark:text-sky-300 transition-all">
                            <span>+ Input Manual</span>
                        </a>
                    </div>
                </div>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left border-collapse tabular-nums">
                    <thead>
                        <tr class="bg-gradient-to-r from-slate-100/90 via-sky-50/70 to-indigo-50/70 dark:from-slate-950/80 dark:via-sky-950/30 dark:to-indigo-950/30 text-slate-600 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800 text-[11px] uppercase tracking-wider font-bold">
                            <th class="px-4 py-3 w-10">
                                <input type="checkbox" @change="toggleAll($event.target.checked)"
                                       class="rounded border-slate-300 dark:border-slate-700 text-sky-500 cursor-pointer">
                            </th>
                            <th class="px-3 py-3 whitespace-nowrap text-sky-700 dark:text-sky-300">Waktu (UTC)</th>
                            <th class="px-3 py-3 whitespace-nowrap">Device</th>
                            <th x-show="cols.wind10" class="px-3 py-3 text-center whitespace-nowrap text-teal-700 dark:text-teal-300">Angin 10m (dd / FF / Gust)</th>
                            <th x-show="cols.wind2" class="px-3 py-3 text-center whitespace-nowrap text-sky-700 dark:text-sky-300">Angin 2m</th>
                            <th x-show="cols.temp" class="px-3 py-3 text-center whitespace-nowrap text-amber-700 dark:text-amber-300">TT / Td / RH (5m)</th>
                            <th x-show="cols.pressure" class="px-3 py-3 text-center whitespace-nowrap text-indigo-700 dark:text-indigo-300">QNH / QFE</th>
                            <th x-show="cols.rainSolar" class="px-3 py-3 text-center whitespace-nowrap text-cyan-700 dark:text-cyan-300">Hujan / Radiasi</th>
                            <th x-show="cols.qc" class="px-3 py-3 text-center whitespace-nowrap">QC</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800/70">
                        @foreach ($records as $row)
                            @php
                                $utc = $row->data_timestamp?->copy()->timezone('UTC');
                                $qcData = $row->qc_result;
                                $qcBadge = match ($qcData['status']) {
                                    'FAIL' => 'bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-500/30',
                                    'WARNING' => 'bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/30',
                                    default => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30',
                                };
                                $isGustSignificant = $row->effective_gust_10m_kt !== null
                                    && $row->wind_spd_10m_kt !== null
                                    && ($row->effective_gust_10m_kt - $row->wind_spd_10m_kt) >= 10;
                            @endphp
                            <tr class="group hover:bg-gradient-to-r hover:from-sky-500/10 hover:via-indigo-500/5 hover:to-transparent dark:hover:from-sky-500/15 dark:hover:via-indigo-500/10 dark:hover:to-transparent transition-all duration-150">
                                <td class="px-4 py-3 border-l-2 border-transparent group-hover:border-sky-500 transition-colors">
                                    <input type="checkbox" value="{{ $row->id }}" x-model="selectedIds"
                                           class="rounded border-slate-300 dark:border-slate-700 text-sky-500 cursor-pointer">
                                </td>

                                <td class="px-3 py-3 whitespace-nowrap">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-mono font-bold text-slate-900 dark:text-white group-hover:text-sky-600 dark:group-hover:text-sky-300 transition-colors">
                                            {{ $utc?->format('Y-m-d H:i') }}
                                        </span>
                                        @if ($row->isMainSynopHour() && $row->isHourlySlot())
                                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-gradient-to-r from-sky-500/20 to-indigo-500/20 text-sky-700 dark:text-sky-300 border border-sky-500/30">
                                                SYNOP
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-[10px] text-slate-400 font-mono">
                                        {{ $utc?->addHours($station['utc_diff'])->format('H:i') }} WIB
                                    </div>
                                </td>

                                <td class="px-3 py-3 whitespace-nowrap font-mono text-[11px]">
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800/90 text-slate-600 dark:text-slate-300 group-hover:bg-sky-500/10 group-hover:text-sky-700 dark:group-hover:text-sky-300 transition-colors">
                                        {{ $row->device_id ?: 'AWOS-WITN-01' }}
                                    </span>
                                </td>

                                <td x-show="cols.wind10" class="px-3 py-3 text-center font-mono whitespace-nowrap">
                                    <div>
                                        <span class="text-slate-600 dark:text-slate-300">{{ $row->wind_dir_10m !== null ? str_pad((string)$row->wind_dir_10m, 3, '0', STR_PAD_LEFT) . '°' : '—' }}</span>
                                        <span class="text-slate-300 dark:text-slate-600">/</span>
                                        <span class="font-bold text-teal-600 dark:text-teal-400">{{ $row->wind_spd_10m_kt !== null ? number_format($row->wind_spd_10m_kt, 1) . ' kt' : '—' }}</span>
                                        @if ($row->effective_gust_10m_kt !== null)
                                            <span class="{{ $isGustSignificant ? 'text-rose-600 dark:text-rose-400 font-bold' : 'text-rose-500/80 dark:text-rose-400/80' }}">
                                                (G {{ number_format($row->effective_gust_10m_kt, 1) }})
                                            </span>
                                        @endif
                                    </div>
                                    @if ($row->wind_variation_code)
                                        <div class="text-[10px] font-semibold text-amber-600 dark:text-amber-400">{{ $row->wind_variation_code }}</div>
                                    @endif
                                </td>

                                <td x-show="cols.wind2" class="px-3 py-3 text-center font-mono whitespace-nowrap text-slate-600 dark:text-slate-300">
                                    <span>{{ $row->wind_dir_2m !== null ? str_pad((string)$row->wind_dir_2m, 3, '0', STR_PAD_LEFT) . '°' : '—' }}</span>
                                    <span class="text-slate-300 dark:text-slate-600">/</span>
                                    <span class="font-semibold text-sky-600 dark:text-sky-400">{{ $row->wind_spd_2m_kt !== null ? number_format($row->wind_spd_2m_kt, 1) . ' kt' : '—' }}</span>
                                </td>

                                <td x-show="cols.temp" class="px-3 py-3 text-center font-mono whitespace-nowrap">
                                    <span class="font-bold text-amber-600 dark:text-amber-400">{{ $row->at_5m_c !== null ? number_format($row->at_5m_c, 1) : '—' }}</span>
                                    <span class="text-slate-300 dark:text-slate-600">/</span>
                                    <span class="font-semibold text-emerald-600 dark:text-emerald-400">{{ $row->dp_5m_c !== null ? number_format($row->dp_5m_c, 1) : '—' }}</span>
                                    <span class="text-slate-300 dark:text-slate-600">&middot;</span>
                                    @if ($row->rh_5m !== null)
                                        <span class="px-1.5 py-0.5 rounded-md bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 font-semibold">
                                            {{ round($row->rh_5m) }}%
                                        </span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>

                                <td x-show="cols.pressure" class="px-3 py-3 text-center font-mono whitespace-nowrap">
                                    <div class="font-bold text-indigo-600 dark:text-indigo-400">
                                        {{ $row->qnh_1m_mb !== null ? number_format($row->qnh_1m_mb, 1) . ' hPa' : '—' }}
                                    </div>
                                    <div class="text-[10px] text-purple-600/90 dark:text-purple-300/90">
                                        QFE {{ $row->qfe_1m_mb !== null ? number_format($row->qfe_1m_mb, 1) : '—' }}
                                    </div>
                                </td>

                                <td x-show="cols.rainSolar" class="px-3 py-3 text-center font-mono whitespace-nowrap">
                                    <div class="{{ ($row->pp_1h_mm ?? 0) > 0 ? 'inline-block px-2 py-0.5 rounded-md bg-cyan-500/15 font-bold text-cyan-700 dark:text-cyan-300' : 'text-slate-500' }}">
                                        {{ $row->pp_1h_mm !== null ? number_format($row->pp_1h_mm, 1) . ' mm' : '—' }}
                                    </div>
                                    <div class="text-[10px] font-medium text-amber-600/90 dark:text-amber-400/90">
                                        {{ $row->sr_6m_w_m2 !== null ? round($row->sr_6m_w_m2) . ' W/m²' : '—' }}
                                    </div>
                                </td>

                                <td x-show="cols.qc" class="px-3 py-3 text-center whitespace-nowrap">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold {{ $qcBadge }}">
                                        {{ $qcData['status'] }}
                                    </span>
                                </td>

                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <button type="button" @click="toggleDetail({{ $row->id }})"
                                                :class="expandedRowId === {{ $row->id }} ? 'bg-indigo-500 text-white border-indigo-500 shadow-sm' : 'bg-indigo-500/10 text-indigo-600 dark:text-indigo-300 border-indigo-500/20 hover:bg-indigo-500 hover:text-white hover:border-indigo-500 hover:shadow-md hover:shadow-indigo-500/25 hover:-translate-y-0.5'"
                                                class="px-2.5 py-1 rounded-lg border text-[11px] font-semibold active:scale-95 transition-all duration-150 cursor-pointer">
                                            Detail
                                        </button>

                                        <a href="{{ route('app.weather.awos.edit', $row) }}"
                                           class="px-2.5 py-1 rounded-lg border border-amber-500/20 bg-amber-500/10 text-amber-700 dark:text-amber-300 hover:bg-amber-500 hover:text-white hover:border-amber-500 hover:shadow-md hover:shadow-amber-500/25 hover:-translate-y-0.5 active:scale-95 text-[11px] font-semibold transition-all duration-150">
                                            Edit
                                        </a>

                                        <form method="POST" action="{{ route('app.weather.awos.destroy', $row) }}"
                                              onsubmit="return confirm('Hapus rekaman AWOS ini?')" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="px-2.5 py-1 rounded-lg border border-rose-500/20 bg-rose-500/10 text-rose-600 dark:text-rose-300 hover:bg-rose-500 hover:text-white hover:border-rose-500 hover:shadow-md hover:shadow-rose-500/25 hover:-translate-y-0.5 active:scale-95 text-[11px] font-semibold transition-all duration-150 cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>

                            {{-- Expandable Detail Row --}}
                            <tr x-show="expandedRowId === {{ $row->id }}" x-cloak
                                class="bg-gradient-to-r from-sky-50/70 via-indigo-50/40 to-slate-50/70 dark:from-slate-950/90 dark:via-indigo-950/20 dark:to-slate-950/90">
                                <td colspan="10" class="px-5 py-4 text-xs border-l-2 border-indigo-500">
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                        <div class="rounded-xl border border-teal-200/70 dark:border-teal-900/40 bg-white/80 dark:bg-slate-900/80 p-3">
                                            <div class="text-[10px] font-bold uppercase tracking-wider text-teal-600 dark:text-teal-400 mb-1.5">Sensor Angin &amp; Variasi</div>
                                            <div class="font-mono text-[11px] text-slate-600 dark:text-slate-300 space-y-0.5">
                                                <div>10m: <strong class="text-teal-600 dark:text-teal-400">{{ $row->wind_spd_10m_kt ?? '—' }} kt</strong> ({{ $row->wind_speed_10m_ms ?? '—' }} m/s) &middot; Peak <strong class="text-rose-600 dark:text-rose-400">{{ $row->wind_peak_10m_kt ?? '—' }} kt</strong></div>
                                                <div>Sektor Variasi: {{ $row->wind_dirccw_10m ?? '—' }}° – {{ $row->wind_dircw_10m ?? '—' }}° (<strong class="text-amber-600 dark:text-amber-400">{{ $row->wind_variation_code ?? 'Normal' }}</strong>)</div>
                                                <div>2m: <strong class="text-sky-600 dark:text-sky-400">{{ $row->wind_spd_2m_kt ?? '—' }} kt</strong> ({{ $row->wind_speed_2m_ms ?? '—' }} m/s) &middot; Max {{ $row->wind_spdx_2m_kt ?? '—' }} kt</div>
                                            </div>
                                        </div>

                                        <div class="rounded-xl border border-indigo-200/70 dark:border-indigo-900/40 bg-white/80 dark:bg-slate-900/80 p-3">
                                            <div class="text-[10px] font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400 mb-1.5">Tekanan Penerbangan, Hujan &amp; Radiasi</div>
                                            <div class="font-mono text-[11px] text-slate-600 dark:text-slate-300 space-y-0.5">
                                                <div>QNH: <strong class="text-indigo-600 dark:text-indigo-400">{{ $row->qnh_1m_mb ?? '—' }} hPa</strong> ({{ $row->qnh_inhg ?? '—' }} inHg &middot; {{ $row->qnh_metar_code ?? '—' }})</div>
                                                <div>QFE / BPLOW: <strong class="text-purple-600 dark:text-purple-400">{{ $row->qfe_1m_mb ?? '—' }} hPa</strong> / {{ $row->bplow_1m_mb ?? '—' }} hPa</div>
                                                <div>Hujan 1j/6j: <strong class="text-cyan-600 dark:text-cyan-400">{{ $row->pp_1h_mm ?? '—' }} / {{ $row->pp_6h_mm ?? '—' }} mm</strong> &middot; SR: <strong class="text-amber-600 dark:text-amber-400">{{ $row->sr_6m_j_mncm2 ?? '—' }} J/cm²</strong></div>
                                            </div>
                                        </div>

                                        <div class="rounded-xl border border-emerald-200/70 dark:border-emerald-900/40 bg-white/80 dark:bg-slate-900/80 p-3">
                                            <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400 mb-1.5">Audit Ingest &amp; Quality Control</div>
                                            <div class="font-mono text-[11px] text-slate-500 dark:text-slate-400 mb-1">
                                                Ingest: {{ $row->created_at?->format('Y-m-d H:i:s') ?? '—' }} UTC ({{ $row->ingestion_lag_seconds !== null ? $row->ingestion_lag_seconds . 's lag' : '—' }})
                                            </div>
                                            @if (!empty($qcData['flags']))
                                                <ul class="space-y-1 text-[11px] text-amber-600 dark:text-amber-300">
                                                    @foreach ($qcData['flags'] as $flag)
                                                        <li>&bull; [{{ $flag['level'] }}] {{ $flag['message'] }}</li>
                                                    @endforeach
                                                </ul>
                                            @else
                                                <div class="text-[11px] text-emerald-600 dark:text-emerald-400 font-semibold">
                                                    ✓ Seluruh parameter sensor AWOS lolos pemeriksaan QC.
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($records->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">
                {{ $records->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Import CSV Logger AWOS --}}
    <div x-show="modalCsv" x-transition.opacity x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-xs">
        <form @click.outside="modalCsv = false" method="POST" action="{{ route('app.weather.awos.import-csv') }}" enctype="multipart/form-data"
              class="relative overflow-hidden w-full max-w-md rounded-2xl border border-emerald-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 shadow-2xl space-y-4">
            @csrf
            <div class="h-1 w-full bg-gradient-to-r from-teal-400 to-emerald-600 absolute top-0 left-0"></div>
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Import Data Logger AWOS (CSV)</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Mendukung pemisah koma (<code>,</code>) maupun titik koma (<code>;</code>) dengan kolom waktu UTC (<code>data_timestamp</code> / <code>timestamp</code>).
            </p>
            <div>
                <input type="file" name="csv_file" accept=".csv,.txt" required
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 p-2.5 text-xs text-slate-700 dark:text-slate-200 hover:border-emerald-400 transition-colors cursor-pointer">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="modalCsv = false"
                        class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700 transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-2 rounded-xl text-xs font-semibold bg-gradient-to-r from-teal-500 to-emerald-600 hover:from-teal-400 hover:to-emerald-500 text-white shadow-sm hover:shadow-md hover:shadow-emerald-500/25 transition-all cursor-pointer">
                    Unggah &amp; Proses
                </button>
            </div>
        </form>
    </div>
</div>
@endsection