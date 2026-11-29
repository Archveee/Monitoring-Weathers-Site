@extends('layouts.app')
@section('title', 'Data AWS Maritim')

@section('content')
@php
    $hasAdvancedFilter = !empty($filters['start_date'])
        || !empty($filters['end_date'])
        || ($filters['device'] ?? 'all') !== 'all'
        || ($filters['qc'] ?? 'all') !== 'all'
        || (int) ($filters['per_page'] ?? 24) !== 24;

    $primaryDevice = $deviceStatuses[0] ?? [
        'idaws' => $station['default_idaws'],
        'status' => 'OFFLINE',
        'latest_utc' => null,
        'age_minutes' => null,
    ];

    $statusIndicator = match ($primaryDevice['status']) {
        'ONLINE' => [
            'dot' => 'bg-emerald-500 animate-pulse',
            'badge' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/30 hover:bg-emerald-500/25',
        ],
        'DELAYED' => [
            'dot' => 'bg-amber-500',
            'badge' => 'bg-amber-500/15 text-amber-700 dark:text-amber-300 border-amber-500/30 hover:bg-amber-500/25',
        ],
        default => [
            'dot' => 'bg-rose-500',
            'badge' => 'bg-rose-500/15 text-rose-700 dark:text-rose-300 border-rose-500/30 hover:bg-rose-500/25',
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
    window.awsMaritimPage = function (config) {
        return {
            selectedIds: [],
            allIds: config.allIds,
            expandedRowId: null,
            toolsOpen: false,
            colsOpen: false,
            filterOpen: config.initialFilterOpen,
            chartsOpen: JSON.parse(localStorage.getItem('awsmaritim_charts_open') ?? 'true'),
            modalCsv: false,
            busy: false,
            activeKpi: 0,
            kpiPaused: false,
            kpiTimer: null,
            toast: { show: false, text: '', error: false },
            cols: JSON.parse(localStorage.getItem('awsmaritim_cols') || '{"wind":true,"temp":true,"marine":true,"pressure":true,"rad":true,"qc":true}'),
            charts: {},

            init() {
                this.startKpiCycle();
                if (config.hasChartData && this.chartsOpen) {
                    this.$nextTick(() => this.renderCharts());
                }
            },
            startKpiCycle() {
                if (this.kpiTimer) clearInterval(this.kpiTimer);
                this.kpiTimer = setInterval(() => {
                    if (!this.kpiPaused) {
                        this.activeKpi = (this.activeKpi + 1) % 4;
                    }
                }, 1000);
            },
            toggleCharts() {
                this.chartsOpen = !this.chartsOpen;
                localStorage.setItem('awsmaritim_charts_open', JSON.stringify(this.chartsOpen));
                if (this.chartsOpen && config.hasChartData) {
                    this.$nextTick(() => this.renderCharts());
                }
            },
            toggleCol(key) {
                this.cols[key] = !this.cols[key];
                localStorage.setItem('awsmaritim_cols', JSON.stringify(this.cols));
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

                const elWind = document.getElementById('chartMaritimWind');
                if (elWind) {
                    this.charts.wind = new Chart(elWind, {
                        type: 'line',
                        data: {
                            labels,
                            datasets: [
                                { label: 'Angin (kt)', data: config.chartData.map(d => d.ws_kt), borderColor: '#14b8a6', backgroundColor: 'rgba(20,184,166,0.14)', fill: true, tension: 0.3, pointRadius: 1.5, borderWidth: 2 },
                                { label: 'Angin (m/s)', data: config.chartData.map(d => d.ws_ms), borderColor: '#06b6d4', tension: 0.3, pointRadius: 0, borderWidth: 1.5 }
                            ]
                        },
                        options: baseOptions('kt')
                    });
                }

                const elTemp = document.getElementById('chartMaritimTemp');
                if (elTemp) {
                    this.charts.temp = new Chart(elTemp, {
                        type: 'line',
                        data: {
                            labels,
                            datasets: [
                                { label: 'Suhu Udara (°C)', data: config.chartData.map(d => d.temp), borderColor: '#f59e0b', backgroundColor: 'rgba(245,158,11,0.12)', fill: true, tension: 0.3, pointRadius: 1.5, borderWidth: 2 },
                                { label: 'Suhu Air (°C)', data: config.chartData.map(d => d.watertemp), borderColor: '#0ea5e9', tension: 0.3, pointRadius: 1.5, borderWidth: 2 }
                            ]
                        },
                        options: baseOptions('°C')
                    });
                }

                const elPress = document.getElementById('chartMaritimPress');
                if (elPress) {
                    this.charts.press = new Chart(elPress, {
                        type: 'line',
                        data: {
                            labels,
                            datasets: [
                                { label: 'Tekanan (hPa)', data: config.chartData.map(d => d.pressure), borderColor: '#6366f1', backgroundColor: 'rgba(99,102,241,0.12)', fill: true, tension: 0.3, pointRadius: 1.5, borderWidth: 2 }
                            ]
                        },
                        options: baseOptions('hPa')
                    });
                }

                const elRad = document.getElementById('chartMaritimRad');
                if (elRad) {
                    this.charts.rad = new Chart(elRad, {
                        type: 'line',
                        data: {
                            labels,
                            datasets: [
                                { label: 'Solar Rad', data: config.chartData.map(d => d.solrad), borderColor: '#eab308', backgroundColor: 'rgba(234,179,8,0.14)', fill: true, tension: 0.3, pointRadius: 1, borderWidth: 2 },
                                { label: 'Net Rad', data: config.chartData.map(d => d.netrad), borderColor: '#10b981', tension: 0.3, pointRadius: 0, borderWidth: 1.5 }
                            ]
                        },
                        options: baseOptions('W/m²')
                    });
                }
            }
        };
    };
</script>

<div x-data="awsMaritimPage({
        allIds: @js($records->pluck('id')->values()->all()),
        initialFilterOpen: {{ $hasAdvancedFilter ? 'true' : 'false' }},
        hasChartData: {{ $hasChartData ? 'true' : 'false' }},
        chartData: @js($chartPayload)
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
    <div x-show="toast.show" x-transition style="display: none;"
         :class="toast.error ? 'bg-gradient-to-r from-rose-600 to-orange-600' : 'bg-gradient-to-r from-emerald-600 to-teal-600'"
         class="fixed bottom-5 right-5 z-50 rounded-xl px-4 py-3 text-xs font-semibold text-white shadow-xl">
        <span x-text="toast.text"></span>
    </div>

    {{-- Page Header Banner (tanpa overflow-hidden di outer agar dropdown tidak terpotong) --}}
    <div class="relative z-20 rounded-2xl border border-cyan-200/80 dark:border-slate-800 bg-gradient-to-br from-white via-cyan-50/50 to-sky-50/60 dark:from-slate-900 dark:via-cyan-950/25 dark:to-sky-950/30 p-5 sm:p-6 shadow-xs">
        {{-- Decorative Background Layer --}}
        <div class="pointer-events-none absolute inset-0 overflow-hidden rounded-2xl">
            <div class="h-1 w-full bg-gradient-to-r from-cyan-500 via-teal-400 via-amber-400 to-indigo-500 absolute top-0 left-0"></div>
            <div class="absolute -right-16 -top-16 h-56 w-56 rounded-full bg-cyan-500/15 blur-3xl"></div>
            <div class="absolute -left-16 -bottom-16 h-48 w-48 rounded-full bg-teal-500/15 blur-3xl"></div>
        </div>

        <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="min-w-0 space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full font-mono text-[11px] font-semibold bg-cyan-500/15 text-cyan-700 dark:text-cyan-300 border border-cyan-500/25 hover:bg-cyan-500/25 transition-colors">
                        {{ $station['wmo_id'] }} &middot; {{ $primaryDevice['idaws'] }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full font-mono text-[11px] font-semibold border transition-colors {{ $statusIndicator['badge'] }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $statusIndicator['dot'] }}"></span>
                        {{ $primaryDevice['status'] }}
                    </span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-mono font-semibold border transition-colors {{ $latestQcBadge }}">
                        QC: {{ $latestQc['status'] }}
                    </span>
                </div>

                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight bg-gradient-to-r from-slate-900 via-cyan-900 to-sky-900 dark:from-white dark:via-cyan-200 dark:to-sky-200 bg-clip-text text-transparent">
                        Data Pengamatan AWS Maritim
                    </h1>
                    <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">
                        {{ $station['name'] }} &middot; Telemetri laut &amp; atmosfer permukaan <span class="font-mono font-semibold text-cyan-600 dark:text-cyan-400 whitespace-nowrap">(UTC)</span>
                    </p>
                </div>
            </div>

            {{-- Action Buttons --}}
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <div class="relative" @click.outside="toolsOpen = false">
                    <button type="button" @click="toolsOpen = !toolsOpen"
                            class="group inline-flex items-center gap-2 whitespace-nowrap rounded-xl border border-cyan-200 dark:border-slate-700 bg-white/95 dark:bg-slate-800/90 hover:border-cyan-400 dark:hover:border-cyan-500 hover:bg-cyan-50 dark:hover:bg-cyan-950/60 hover:text-cyan-700 dark:hover:text-cyan-300 hover:shadow-md hover:shadow-cyan-500/15 hover:-translate-y-0.5 active:scale-95 px-3.5 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200 shadow-2xs transition-all duration-200 cursor-pointer">
                        <svg width="14" height="14" class="w-3.5 h-3.5 text-cyan-500 shrink-0 transition-transform duration-300 group-hover:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>Sinkronisasi &amp; Alat</span>
                        <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform duration-200" :class="toolsOpen ? 'rotate-180 text-cyan-500' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>

                    <div x-show="toolsOpen" x-transition.origin.top.right style="display: none;"
                         class="absolute right-0 mt-2 w-72 rounded-2xl border border-slate-200 dark:border-slate-700/80 bg-white dark:bg-slate-900 p-1.5 shadow-2xl shadow-slate-950/40 z-50 space-y-0.5">
                        <button type="button"
                                @click="toolsOpen = false; postAction('{{ route('app.weather.aws-maritim.pull-server') }}').then(r => { if (r) setTimeout(() => location.reload(), 900); })"
                                class="group w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-cyan-500/10 hover:text-cyan-700 dark:hover:text-cyan-300 hover:translate-x-1 transition-all duration-150 cursor-pointer">
                            <span class="w-7 h-7 rounded-lg bg-cyan-500/15 text-cyan-600 dark:text-cyan-400 group-hover:bg-cyan-500 group-hover:text-white flex items-center justify-center shrink-0 transition-colors">
                                <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10"/></svg>
                            </span>
                            <div>
                                <div class="font-semibold">Tarik Data Server Maritim</div>
                                <div class="text-[10px] text-slate-400">Ambil telemetri terbaru stasiun</div>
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
                                <div class="text-[10px] text-slate-400">Unggah arsip AWS Maritim (.csv)</div>
                            </div>
                        </button>

                        <a href="{{ route('app.weather.aws-maritim.export', request()->only(['start_date', 'end_date'])) }}"
                           class="group w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-sky-500/10 hover:text-sky-700 dark:hover:text-sky-300 hover:translate-x-1 transition-all duration-150">
                            <span class="w-7 h-7 rounded-lg bg-sky-500/15 text-sky-600 dark:text-sky-400 group-hover:bg-sky-500 group-hover:text-white flex items-center justify-center shrink-0 transition-colors">
                                <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            </span>
                            <div>
                                <div class="font-semibold">Export CSV</div>
                                <div class="text-[10px] text-slate-400">Unduh dataset AWS Maritim</div>
                            </div>
                        </a>
                    </div>
                </div>

                <a href="{{ route('app.weather.aws-maritim.create') }}"
                   class="group inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl bg-gradient-to-r from-cyan-500 via-sky-600 to-teal-600 hover:from-cyan-400 hover:via-sky-500 hover:to-teal-500 px-4 py-2.5 text-xs font-semibold text-white shadow-md shadow-cyan-500/30 hover:shadow-lg hover:shadow-sky-500/35 hover:-translate-y-0.5 active:scale-95 transition-all duration-200">
                    <span class="text-sm font-bold leading-none transition-transform duration-200 group-hover:rotate-90">+</span>
                    <span>Input Pengamatan</span>
                </a>
            </div>
        </div>
    </div>

    {{-- 4 Harmonized Colorful Maritime Telemetry KPI Cards (Presisi Sejajar + Auto-Hover Cycle 1 Detik) --}}
    <div @mouseenter="kpiPaused = true" @mouseleave="kpiPaused = false"
         class="relative z-10 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 items-stretch">

        {{-- KPI 1 (Index 0): Angin Laut — Teal / Emerald Theme --}}
        <div @mouseenter="activeKpi = 0"
             :class="activeKpi === 0
                ? 'border-teal-400 dark:border-teal-500/70 -translate-y-1 shadow-lg shadow-teal-500/15'
                : 'border-teal-200/80 dark:border-teal-900/50 shadow-2xs'"
             class="group relative overflow-hidden rounded-2xl border bg-gradient-to-br from-white via-white to-teal-50/70 dark:from-slate-900 dark:via-slate-900 dark:to-teal-950/30 p-4 transition-all duration-300 flex flex-col justify-between">
            <div :class="activeKpi === 0 ? 'opacity-100' : 'opacity-75'"
                 class="h-1 w-full bg-gradient-to-r from-teal-400 to-emerald-600 absolute top-0 left-0 transition-opacity duration-300"></div>

            <div class="flex items-center justify-between gap-2 pt-0.5 min-w-0">
                <div class="flex items-center gap-2 min-w-0">
                    <span :class="activeKpi === 0 ? 'bg-teal-500 text-white scale-105' : 'bg-teal-500/15 text-teal-600 dark:text-teal-400'"
                          class="w-6 h-6 rounded-lg shrink-0 flex items-center justify-center transition-all duration-300">
                        <svg width="13" height="13" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </span>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 truncate">
                        Angin Laut
                    </span>
                </div>
                <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-teal-500/15 text-teal-700 dark:text-teal-300 border border-teal-500/20 whitespace-nowrap">
                    {{ $latestRecord?->winddir !== null ? str_pad((string) round($latestRecord->winddir), 3, '0', STR_PAD_LEFT) . '°' : 'ARAH —°' }}
                </span>
            </div>

            <div class="my-3.5 min-h-8 flex items-baseline gap-1.5 tabular-nums whitespace-nowrap overflow-hidden">
                @if ($latestRecord?->wind_speed_kt !== null)
                    <span :class="activeKpi === 0 ? 'scale-105' : ''"
                          class="text-2xl font-extrabold font-mono tracking-tight text-teal-600 dark:text-teal-400 origin-left transition-transform duration-300">
                        {{ number_format($latestRecord->wind_speed_kt, 1, '.', '') }}
                    </span>
                    <span class="text-xs font-mono font-medium text-slate-500 dark:text-slate-400">kt</span>
                    <span class="text-[11px] font-mono text-teal-700/80 dark:text-teal-300/80 truncate">({{ $latestRecord->wind_speed_ms }} m/s)</span>
                @else
                    <span class="text-sm font-bold text-slate-500 dark:text-slate-400">Belum ada data</span>
                @endif
            </div>

            <div class="pt-2.5 border-t border-teal-100 dark:border-slate-800/80 flex items-center justify-between gap-2 text-[11px] tabular-nums whitespace-nowrap">
                <span class="text-slate-500 dark:text-slate-400 shrink-0">Beaufort</span>
                <strong class="font-mono font-semibold text-teal-700 dark:text-teal-300 truncate">
                    {{ $latestRecord?->beaufort_scale ? 'Bft ' . $latestRecord->beaufort_scale['force'] . ' · ' . $latestRecord->beaufort_scale['label'] : 'Bft —' }}
                </strong>
            </div>
        </div>

        {{-- KPI 2 (Index 1): Suhu Udara & Air — Amber / Cyan Theme --}}
        <div @mouseenter="activeKpi = 1"
             :class="activeKpi === 1
                ? 'border-amber-400 dark:border-amber-500/70 -translate-y-1 shadow-lg shadow-amber-500/15'
                : 'border-amber-200/80 dark:border-amber-900/50 shadow-2xs'"
             class="group relative overflow-hidden rounded-2xl border bg-gradient-to-br from-white via-white to-amber-50/70 dark:from-slate-900 dark:via-slate-900 dark:to-amber-950/30 p-4 transition-all duration-300 flex flex-col justify-between">
            <div :class="activeKpi === 1 ? 'opacity-100' : 'opacity-75'"
                 class="h-1 w-full bg-gradient-to-r from-amber-400 to-orange-500 absolute top-0 left-0 transition-opacity duration-300"></div>

            <div class="flex items-center justify-between gap-2 pt-0.5 min-w-0">
                <div class="flex items-center gap-2 min-w-0">
                    <span :class="activeKpi === 1 ? 'bg-amber-500 text-white scale-105' : 'bg-amber-500/15 text-amber-600 dark:text-amber-400'"
                          class="w-6 h-6 rounded-lg shrink-0 flex items-center justify-center transition-all duration-300">
                        <svg width="13" height="13" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    </span>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 truncate">
                        Suhu &amp; Air
                    </span>
                </div>
                <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/20 whitespace-nowrap">
                    RH {{ $latestRecord?->rh !== null ? round($latestRecord->rh) . '%' : '—%' }}
                </span>
            </div>

            <div class="my-3.5 min-h-8 flex items-baseline gap-1.5 tabular-nums whitespace-nowrap overflow-hidden">
                @if ($latestRecord?->temp !== null)
                    <span :class="activeKpi === 1 ? 'scale-105' : ''"
                          class="text-2xl font-extrabold font-mono tracking-tight text-amber-600 dark:text-amber-400 origin-left transition-transform duration-300">
                        {{ number_format($latestRecord->temp, 1, '.', '') }}
                    </span>
                    <span class="text-xs font-mono font-medium text-slate-500 dark:text-slate-400">°C</span>
                    @if ($latestRecord?->dew_point_c !== null)
                        <span class="text-[11px] font-mono text-amber-700/80 dark:text-amber-300/80 truncate">(Td {{ $latestRecord->dew_point_c }}°C)</span>
                    @endif
                @else
                    <span class="text-sm font-bold text-slate-500 dark:text-slate-400">Belum ada data</span>
                @endif
            </div>

            <div class="pt-2.5 border-t border-amber-100 dark:border-slate-800/80 flex items-center justify-between gap-2 text-[11px] tabular-nums whitespace-nowrap">
                <span class="text-slate-500 dark:text-slate-400 shrink-0">Suhu Air (wt)</span>
                <strong class="font-mono font-semibold text-cyan-600 dark:text-cyan-400 shrink-0">
                    {{ $latestRecord?->watertemp !== null ? number_format($latestRecord->watertemp, 1, '.', '') . ' °C' : '— °C' }}
                </strong>
            </div>
        </div>

        {{-- KPI 3 (Index 2): Tekanan & Muka Air — Indigo / Purple Theme --}}
        <div @mouseenter="activeKpi = 2"
             :class="activeKpi === 2
                ? 'border-indigo-400 dark:border-indigo-500/70 -translate-y-1 shadow-lg shadow-indigo-500/15'
                : 'border-indigo-200/80 dark:border-indigo-900/50 shadow-2xs'"
             class="group relative overflow-hidden rounded-2xl border bg-gradient-to-br from-white via-white to-indigo-50/70 dark:from-slate-900 dark:via-slate-900 dark:to-indigo-950/30 p-4 transition-all duration-300 flex flex-col justify-between">
            <div :class="activeKpi === 2 ? 'opacity-100' : 'opacity-75'"
                 class="h-1 w-full bg-gradient-to-r from-indigo-500 to-purple-600 absolute top-0 left-0 transition-opacity duration-300"></div>

            <div class="flex items-center justify-between gap-2 pt-0.5 min-w-0">
                <div class="flex items-center gap-2 min-w-0">
                    <span :class="activeKpi === 2 ? 'bg-indigo-500 text-white scale-105' : 'bg-indigo-500/15 text-indigo-600 dark:text-indigo-400'"
                          class="w-6 h-6 rounded-lg shrink-0 flex items-center justify-center transition-all duration-300">
                        <svg width="13" height="13" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    </span>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 truncate">
                        Tekanan &amp; Pasang
                    </span>
                </div>
                <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 border border-indigo-500/20 whitespace-nowrap">
                    MSLP &middot; WL
                </span>
            </div>

            <div class="my-3.5 min-h-8 flex items-baseline gap-1.5 tabular-nums whitespace-nowrap overflow-hidden">
                @if ($latestRecord?->pressure !== null)
                    <span :class="activeKpi === 2 ? 'scale-105' : ''"
                          class="text-2xl font-extrabold font-mono tracking-tight text-indigo-600 dark:text-indigo-400 origin-left transition-transform duration-300">
                        {{ number_format($latestRecord->pressure, 1, '.', '') }}
                    </span>
                    <span class="text-xs font-mono font-medium text-slate-500 dark:text-slate-400">hPa</span>
                @else
                    <span class="text-sm font-bold text-slate-500 dark:text-slate-400">Belum ada data</span>
                @endif
            </div>

            <div class="pt-2.5 border-t border-indigo-100 dark:border-slate-800/80 flex items-center justify-between gap-2 text-[11px] tabular-nums whitespace-nowrap">
                <span class="text-slate-500 dark:text-slate-400 shrink-0">Water Level</span>
                <strong class="font-mono font-semibold text-purple-600 dark:text-purple-400 shrink-0">
                    {{ $latestRecord?->waterlevel !== null ? number_format($latestRecord->waterlevel, 2, '.', '') . ' m' : '— m' }}
                </strong>
            </div>
        </div>

        {{-- KPI 4 (Index 3): Hujan & Radiasi — Cyan / Yellow Theme --}}
        <div @mouseenter="activeKpi = 3"
             :class="activeKpi === 3
                ? 'border-cyan-400 dark:border-cyan-500/70 -translate-y-1 shadow-lg shadow-cyan-500/15'
                : 'border-cyan-200/80 dark:border-cyan-900/50 shadow-2xs'"
             class="group relative overflow-hidden rounded-2xl border bg-gradient-to-br from-white via-white to-cyan-50/70 dark:from-slate-900 dark:via-slate-900 dark:to-cyan-950/30 p-4 transition-all duration-300 flex flex-col justify-between">
            <div :class="activeKpi === 3 ? 'opacity-100' : 'opacity-75'"
                 class="h-1 w-full bg-gradient-to-r from-cyan-400 via-sky-500 to-amber-400 absolute top-0 left-0 transition-opacity duration-300"></div>

            <div class="flex items-center justify-between gap-2 pt-0.5 min-w-0">
                <div class="flex items-center gap-2 min-w-0">
                    <span :class="activeKpi === 3 ? 'bg-cyan-500 text-white scale-105' : 'bg-cyan-500/15 text-cyan-600 dark:text-cyan-400'"
                          class="w-6 h-6 rounded-lg shrink-0 flex items-center justify-center transition-all duration-300">
                        <svg width="13" height="13" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z"/></svg>
                    </span>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 truncate">
                        Hujan &amp; Radiasi
                    </span>
                </div>
                <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-cyan-500/15 text-cyan-700 dark:text-cyan-300 border border-cyan-500/20 whitespace-nowrap">
                    {{ $latestRecord?->waktu ? $latestRecord->waktu->copy()->timezone('UTC')->format('H:i') . ' UTC' : 'MARITIM' }}
                </span>
            </div>

            <div class="my-3.5 min-h-8 flex items-baseline gap-1.5 tabular-nums whitespace-nowrap overflow-hidden">
                @if ($latestRecord?->rain !== null)
                    <span :class="activeKpi === 3 ? 'scale-105' : ''"
                          class="text-2xl font-extrabold font-mono tracking-tight text-cyan-600 dark:text-cyan-400 origin-left transition-transform duration-300">
                        {{ number_format($latestRecord->rain, 1, '.', '') }}
                    </span>
                    <span class="text-xs font-mono font-medium text-slate-500 dark:text-slate-400">mm</span>
                @else
                    <span class="text-sm font-bold text-slate-500 dark:text-slate-400">Belum ada data</span>
                @endif
            </div>

            <div class="pt-2.5 border-t border-cyan-100 dark:border-slate-800/80 flex items-center justify-between gap-2 text-[11px] tabular-nums whitespace-nowrap">
                <span class="text-slate-500 dark:text-slate-400 truncate">SR: <strong class="font-mono font-semibold text-amber-600 dark:text-amber-400">{{ $latestRecord?->solrad !== null ? round($latestRecord->solrad) . ' W/m²' : '—' }}</strong></span>
                <span class="text-slate-500 dark:text-slate-400 shrink-0">NR: <strong class="font-mono font-semibold text-emerald-600 dark:text-emerald-400">{{ $latestRecord?->netrad !== null ? round($latestRecord->netrad) . ' W/m²' : '—' }}</strong></span>
            </div>
        </div>
    </div>

    {{-- Panel Grafik Tren Chart.js --}}
    @if ($hasChartData)
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 overflow-hidden shadow-2xs hover:border-cyan-300/80 dark:hover:border-slate-700 transition-colors">
            <div class="px-4 sm:px-5 py-3.5 border-b border-slate-200/80 dark:border-slate-800/80 bg-gradient-to-r from-slate-50 via-cyan-50/40 to-sky-50/40 dark:from-slate-900 dark:via-cyan-950/20 dark:to-sky-950/20 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-gradient-to-tr from-cyan-500 to-teal-500 animate-pulse"></span>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-100">
                        Tren Parameter AWS Maritim
                    </h2>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-cyan-500/10 text-cyan-700 dark:text-cyan-300">
                        {{ count($chartPayload) }} titik
                    </span>
                </div>

                <div class="flex items-center gap-2">
                    <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-slate-100 dark:bg-slate-950 border border-slate-200/80 dark:border-slate-800">
                        @foreach (['1h' => '1J', '6h' => '6J', '24h' => '24J', '7d' => '7H'] as $rKey => $rLabel)
                            <a href="{{ route('app.weather.aws-maritim', array_merge(request()->except('page'), ['chart_range' => $rKey])) }}"
                               class="px-2.5 py-1 rounded-lg text-[11px] font-mono font-semibold transition-all duration-150 {{ $filters['chart_range'] === $rKey
                                   ? 'bg-gradient-to-r from-cyan-500 to-sky-500 text-white shadow-sm'
                                   : 'text-slate-600 dark:text-slate-400 hover:bg-white dark:hover:bg-slate-800 hover:text-cyan-600 dark:hover:text-cyan-300' }}">
                                {{ $rLabel }}
                            </a>
                        @endforeach
                    </div>

                    <button type="button" @click="toggleCharts()"
                            class="px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-[11px] font-semibold text-slate-700 dark:text-slate-200 hover:border-cyan-400 hover:bg-cyan-500 hover:text-white hover:shadow-sm transition-all duration-150 cursor-pointer"
                            x-text="chartsOpen ? 'Tutup Grafik' : 'Buka Grafik'"></button>
                </div>
            </div>

            <div x-show="chartsOpen" x-transition class="p-4 sm:p-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="rounded-xl border border-teal-200/70 dark:border-teal-900/40 bg-gradient-to-b from-teal-50/40 to-white dark:from-teal-950/20 dark:to-slate-950/50 p-3.5 hover:border-teal-400 hover:shadow-md hover:shadow-teal-500/10 transition-all duration-200">
                        <div class="flex items-center gap-1.5 text-[11px] font-bold text-teal-700 dark:text-teal-300 mb-2">
                            <span class="w-2 h-2 rounded-full bg-teal-500"></span>
                            <span>Kecepatan Angin Laut (kt &amp; m/s)</span>
                        </div>
                        <div class="h-44"><canvas id="chartMaritimWind"></canvas></div>
                    </div>

                    <div class="rounded-xl border border-amber-200/70 dark:border-amber-900/40 bg-gradient-to-b from-amber-50/40 to-white dark:from-amber-950/20 dark:to-slate-950/50 p-3.5 hover:border-amber-400 hover:shadow-md hover:shadow-amber-500/10 transition-all duration-200">
                        <div class="flex items-center gap-1.5 text-[11px] font-bold text-amber-700 dark:text-amber-300 mb-2">
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                            <span>Suhu Udara &amp; Suhu Air Laut (°C)</span>
                        </div>
                        <div class="h-44"><canvas id="chartMaritimTemp"></canvas></div>
                    </div>

                    <div class="rounded-xl border border-indigo-200/70 dark:border-indigo-900/40 bg-gradient-to-b from-indigo-50/40 to-white dark:from-indigo-950/20 dark:to-slate-950/50 p-3.5 hover:border-indigo-400 hover:shadow-md hover:shadow-indigo-500/10 transition-all duration-200">
                        <div class="flex items-center gap-1.5 text-[11px] font-bold text-indigo-700 dark:text-indigo-300 mb-2">
                            <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                            <span>Tekanan Udara (hPa)</span>
                        </div>
                        <div class="h-44"><canvas id="chartMaritimPress"></canvas></div>
                    </div>

                    <div class="rounded-xl border border-yellow-200/80 dark:border-yellow-900/40 bg-gradient-to-b from-yellow-50/50 to-white dark:from-yellow-950/20 dark:to-slate-950/50 p-3.5 hover:border-yellow-400 hover:shadow-md hover:shadow-yellow-500/10 transition-all duration-200">
                        <div class="flex items-center gap-1.5 text-[11px] font-bold text-yellow-700 dark:text-yellow-300 mb-2">
                            <span class="w-2 h-2 rounded-full bg-yellow-500"></span>
                            <span>Radiasi Matahari &amp; Netto (W/m²)</span>
                        </div>
                        <div class="h-44"><canvas id="chartMaritimRad"></canvas></div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Unified Data Workbench Card --}}
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 shadow-2xs">

        {{-- Single-Row Toolbar --}}
        <div class="rounded-t-2xl p-3.5 sm:px-5 border-b border-slate-200/80 dark:border-slate-800/80 bg-gradient-to-r from-slate-50/80 via-white to-cyan-50/40 dark:from-slate-900 dark:via-slate-900 dark:to-cyan-950/20 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-3">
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
                    <a href="{{ route('app.weather.aws-maritim', array_merge(request()->except('page'), ['tab' => $tabKey])) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium whitespace-nowrap transition-all duration-150 {{ $filters['tab'] === $tabKey
                           ? 'bg-gradient-to-r from-cyan-500 to-sky-500 text-white font-semibold shadow-sm'
                           : 'text-slate-600 dark:text-slate-400 hover:bg-white dark:hover:bg-slate-800 hover:text-cyan-600 dark:hover:text-cyan-300 hover:shadow-2xs' }}">
                        <span>{{ $tabLabel }}</span>
                        <span class="px-1.5 py-0.2 rounded-md text-[10px] font-mono tabular-nums {{ $filters['tab'] === $tabKey ? 'bg-white/20 text-white font-bold' : 'bg-slate-200/70 dark:bg-slate-800 text-slate-600 dark:text-slate-400' }}">
                            {{ $counts[$tabKey] }}
                        </span>
                    </a>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ route('app.weather.aws-maritim') }}" class="relative flex-1 sm:w-52">
                    <input type="hidden" name="tab" value="{{ $filters['tab'] }}">
                    <input type="hidden" name="interval" value="{{ $filters['interval'] }}">
                    <svg width="14" height="14" class="w-3.5 h-3.5 text-cyan-500 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari waktu / ID AWS..."
                           class="h-9 w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 pl-8 pr-3 text-xs text-slate-900 dark:text-white placeholder:text-slate-400 hover:border-cyan-400 focus:bg-white dark:focus:bg-slate-900 focus:outline-hidden focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 transition-all">
                </form>

                {{-- Custom Styled Select --}}
                <div class="relative">
                    <select onchange="window.location.href = this.value"
                            aria-label="Filter Interval Waktu"
                            class="h-9 appearance-none rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 pl-3 pr-8 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:border-cyan-400 hover:bg-cyan-50/50 dark:hover:bg-slate-700/80 focus:outline-hidden focus:border-cyan-500 transition-all cursor-pointer">
                        @foreach (['all' => 'Interval: Semua', '10min' => 'Interval: 10 Menit', 'hourly' => 'Interval: Per Jam (:00)', 'main' => 'Interval: Jam Utama'] as $iKey => $iLabel)
                            <option value="{{ route('app.weather.aws-maritim', array_merge(request()->except('page'), ['interval' => $iKey])) }}"
                                    @selected($filters['interval'] === $iKey)>
                                {{ $iLabel }}
                            </option>
                        @endforeach
                    </select>
                    <svg width="14" height="14" class="w-3.5 h-3.5 text-cyan-500 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>

                <button type="button" @click="filterOpen = !filterOpen"
                        :class="filterOpen ? 'border-cyan-500 bg-cyan-500 text-white shadow-sm shadow-cyan-500/25' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:border-cyan-400 hover:bg-cyan-50 dark:hover:bg-cyan-950/40 hover:text-cyan-700 dark:hover:text-cyan-300'"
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

                    <div x-show="colsOpen" x-transition.origin.top.right style="display: none;"
                         class="absolute right-0 mt-2 w-56 rounded-2xl border border-slate-200 dark:border-slate-700/80 bg-white dark:bg-slate-900 p-2 shadow-2xl z-40 space-y-1">
                        @foreach ([
                            'wind' => 'Angin (dd / FF / Bft)',
                            'temp' => 'Suhu Udara & RH',
                            'marine' => 'Suhu Air & Water Level',
                            'pressure' => 'Tekanan & Hujan',
                            'rad' => 'Radiasi (Solar / Net)',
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
        <div x-show="filterOpen" x-transition style="display: none;"
             class="px-4 sm:px-5 py-4 bg-gradient-to-r from-cyan-50/70 via-slate-50/80 to-sky-50/70 dark:from-slate-950/70 dark:via-cyan-950/20 dark:to-sky-950/20 border-b border-slate-200/80 dark:border-slate-800/80">
            <form method="GET" action="{{ route('app.weather.aws-maritim') }}"
                  class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                <input type="hidden" name="tab" value="{{ $filters['tab'] }}">
                <input type="hidden" name="interval" value="{{ $filters['interval'] }}">

                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">Dari Tanggal (UTC)</label>
                    <input type="date" name="start_date" value="{{ $filters['start_date'] }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-white hover:border-cyan-400 focus:border-cyan-500 focus:outline-none transition-colors">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">Sampai Tanggal (UTC)</label>
                    <input type="date" name="end_date" value="{{ $filters['end_date'] }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-white hover:border-cyan-400 focus:border-cyan-500 focus:outline-none transition-colors">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">ID Stasiun (IDAWS)</label>
                    <select name="device" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-white hover:border-cyan-400 focus:border-cyan-500 focus:outline-none transition-colors">
                        <option value="all">Semua IDAWS</option>
                        @foreach ($deviceStatuses as $dev)
                            <option value="{{ $dev['idaws'] }}" @selected($filters['device'] === $dev['idaws'])>{{ $dev['idaws'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">Evaluasi QC</label>
                    <select name="qc" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-white hover:border-cyan-400 focus:border-cyan-500 focus:outline-none transition-colors">
                        <option value="all" @selected($filters['qc'] === 'all')>Semua Data</option>
                        <option value="PASS" @selected($filters['qc'] === 'PASS')>Lolos QC (PASS)</option>
                        <option value="ANOMALY" @selected($filters['qc'] === 'ANOMALY')>Perlu Cek (Anomali)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">Baris / Halaman</label>
                    <select name="per_page" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-white hover:border-cyan-400 focus:border-cyan-500 focus:outline-none transition-colors">
                        @foreach ([12, 24, 48, 96] as $pp)
                            <option value="{{ $pp }}" @selected($filters['per_page'] === $pp)>{{ $pp }} baris</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit"
                            class="flex-1 rounded-xl bg-gradient-to-r from-cyan-500 to-sky-500 hover:from-cyan-400 hover:to-sky-400 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:shadow-md hover:shadow-cyan-500/25 hover:-translate-y-0.5 active:scale-95 transition-all cursor-pointer">
                        Terapkan
                    </button>
                    <a href="{{ route('app.weather.aws-maritim') }}"
                       class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:border-slate-400 transition-all">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        {{-- Bulk Action Bar --}}
        <div x-show="selectedIds.length > 0" x-transition style="display: none;"
             class="px-5 py-2.5 bg-gradient-to-r from-rose-500/15 to-orange-500/10 border-b border-rose-500/25 flex items-center justify-between gap-4">
            <span class="text-xs font-semibold text-rose-700 dark:text-rose-300">
                <strong x-text="selectedIds.length"></strong> rekaman AWS Maritim dipilih
            </span>
            <form method="POST" action="{{ route('app.weather.aws-maritim.bulk-destroy') }}"
                  onsubmit="return confirm('Hapus seluruh rekaman AWS Maritim yang dipilih?')">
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

        {{-- Table --}}
        <div class="overflow-x-auto {{ $records->hasPages() ? '' : 'rounded-b-2xl' }}">
            <table class="w-full text-xs text-left border-collapse tabular-nums">
                <thead>
                    <tr class="bg-gradient-to-r from-slate-100/90 via-cyan-50/70 to-sky-50/70 dark:from-slate-950/80 dark:via-cyan-950/30 dark:to-sky-950/30 text-slate-600 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800 text-[11px] uppercase tracking-wider font-bold">
                        <th class="px-4 py-3 w-10">
                            <input type="checkbox" @change="toggleAll($event.target.checked)"
                                   class="rounded border-slate-300 dark:border-slate-700 text-cyan-500 cursor-pointer">
                        </th>
                        <th class="px-3 py-3 whitespace-nowrap text-sky-700 dark:text-sky-300">Waktu (UTC)</th>
                        <th class="px-3 py-3 whitespace-nowrap">ID AWS</th>
                        <th x-show="cols.wind" class="px-3 py-3 text-center whitespace-nowrap text-teal-700 dark:text-teal-300">Angin Laut (dd / FF)</th>
                        <th x-show="cols.temp" class="px-3 py-3 text-center whitespace-nowrap text-amber-700 dark:text-amber-300">Suhu / Td / RH</th>
                        <th x-show="cols.marine" class="px-3 py-3 text-center whitespace-nowrap text-cyan-700 dark:text-cyan-300">Suhu Air / WL</th>
                        <th x-show="cols.pressure" class="px-3 py-3 text-center whitespace-nowrap text-indigo-700 dark:text-indigo-300">Tekanan / Hujan</th>
                        <th x-show="cols.rad" class="px-3 py-3 text-center whitespace-nowrap text-yellow-700 dark:text-yellow-300">Radiasi (SR / NR)</th>
                        <th x-show="cols.qc" class="px-3 py-3 text-center whitespace-nowrap">QC</th>
                        <th class="px-4 py-3 text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800/70">
                    @forelse ($records as $row)
                        @php
                            $utc = $row->waktu?->copy()->timezone('UTC');
                            $qcData = $row->qc_result;
                            $qcBadge = match ($qcData['status']) {
                                'FAIL' => 'bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-500/30',
                                'WARNING' => 'bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/30',
                                default => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30',
                            };
                        @endphp
                        <tr class="group hover:bg-gradient-to-r hover:from-cyan-500/10 hover:via-sky-500/5 hover:to-transparent dark:hover:from-cyan-500/15 dark:hover:via-sky-500/10 dark:hover:to-transparent transition-all duration-150">
                            <td class="px-4 py-3 border-l-2 border-transparent group-hover:border-cyan-500 transition-colors">
                                <input type="checkbox" value="{{ $row->id }}" x-model="selectedIds"
                                       class="rounded border-slate-300 dark:border-slate-700 text-cyan-500 cursor-pointer">
                            </td>

                            <td class="px-3 py-3 whitespace-nowrap">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-mono font-bold text-slate-900 dark:text-white group-hover:text-cyan-600 dark:group-hover:text-cyan-300 transition-colors">
                                        {{ $utc?->format('Y-m-d H:i') }}
                                    </span>
                                    @if ($row->isMainSynopHour() && $row->isHourlySlot())
                                        <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-gradient-to-r from-cyan-500/20 to-sky-500/20 text-cyan-700 dark:text-cyan-300 border border-cyan-500/30">
                                            SYNOP
                                        </span>
                                    @endif
                                </div>
                                <div class="text-[10px] text-slate-400 font-mono">
                                    {{ $utc?->addHours($station['utc_diff'])->format('H:i') }} WIB
                                </div>
                            </td>

                            <td class="px-3 py-3 whitespace-nowrap font-mono text-[11px]">
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800/90 text-slate-600 dark:text-slate-300 group-hover:bg-cyan-500/10 group-hover:text-cyan-700 dark:group-hover:text-cyan-300 transition-colors">
                                    {{ $row->idaws ?: $station['default_idaws'] }}
                                </span>
                            </td>

                            <td x-show="cols.wind" class="px-3 py-3 text-center font-mono whitespace-nowrap">
                                <div>
                                    <span class="text-slate-600 dark:text-slate-300">{{ $row->winddir !== null ? str_pad((string) round($row->winddir), 3, '0', STR_PAD_LEFT) . '°' : '—' }}</span>
                                    <span class="text-slate-300 dark:text-slate-600">/</span>
                                    <span class="font-bold text-teal-600 dark:text-teal-400">{{ $row->wind_speed_kt !== null ? number_format($row->wind_speed_kt, 1, '.', '') . ' kt' : '—' }}</span>
                                    @if ($row->wind_speed_ms !== null)
                                        <span class="text-slate-400">({{ $row->wind_speed_ms }} m/s)</span>
                                    @endif
                                </div>
                                @if ($row->beaufort_scale)
                                    <div class="text-[10px] font-medium text-teal-700/80 dark:text-teal-300/80">Bft {{ $row->beaufort_scale['force'] }} &middot; {{ $row->beaufort_scale['label'] }}</div>
                                @endif
                            </td>

                            <td x-show="cols.temp" class="px-3 py-3 text-center font-mono whitespace-nowrap">
                                <span class="font-bold text-amber-600 dark:text-amber-400">{{ $row->temp !== null ? number_format($row->temp, 1, '.', '') : '—' }}</span>
                                <span class="text-slate-300 dark:text-slate-600">/</span>
                                <span class="font-semibold text-emerald-600 dark:text-emerald-400">{{ $row->dew_point_c !== null ? number_format($row->dew_point_c, 1, '.', '') : '—' }}</span>
                                <span class="text-slate-300 dark:text-slate-600">&middot;</span>
                                @if ($row->rh !== null)
                                    <span class="px-1.5 py-0.5 rounded-md bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 font-semibold">
                                        {{ round($row->rh) }}%
                                    </span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>

                            <td x-show="cols.marine" class="px-3 py-3 text-center font-mono whitespace-nowrap">
                                <div class="font-bold text-cyan-600 dark:text-cyan-400">
                                    {{ $row->watertemp !== null ? number_format($row->watertemp, 1, '.', '') . ' °C' : '—' }}
                                </div>
                                <div class="text-[10px] text-sky-600/90 dark:text-sky-300/90">
                                    WL {{ $row->waterlevel !== null ? number_format($row->waterlevel, 2, '.', '') . ' m' : '—' }}
                                </div>
                            </td>

                            <td x-show="cols.pressure" class="px-3 py-3 text-center font-mono whitespace-nowrap">
                                <div class="font-bold text-indigo-600 dark:text-indigo-400">
                                    {{ $row->pressure !== null ? number_format($row->pressure, 1, '.', '') . ' hPa' : '—' }}
                                </div>
                                <div class="text-[10px] {{ ($row->rain ?? 0) > 0 ? 'font-bold text-sky-600 dark:text-sky-400' : 'text-slate-400' }}">
                                    Hujan {{ $row->rain !== null ? number_format($row->rain, 1, '.', '') . ' mm' : '—' }}
                                </div>
                            </td>

                            <td x-show="cols.rad" class="px-3 py-3 text-center font-mono whitespace-nowrap">
                                <div class="font-medium text-amber-600 dark:text-amber-400">
                                    {{ $row->solrad !== null ? round($row->solrad) . ' W/m²' : '—' }}
                                </div>
                                <div class="text-[10px] text-emerald-600/90 dark:text-emerald-400/90">
                                    NR {{ $row->netrad !== null ? round($row->netrad) : '—' }}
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

                                    <a href="{{ route('app.weather.aws-maritim.edit', $row) }}"
                                       class="px-2.5 py-1 rounded-lg border border-amber-500/20 bg-amber-500/10 text-amber-700 dark:text-amber-300 hover:bg-amber-500 hover:text-white hover:border-amber-500 hover:shadow-md hover:shadow-amber-500/25 hover:-translate-y-0.5 active:scale-95 text-[11px] font-semibold transition-all duration-150">
                                        Edit
                                    </a>

                                    <form method="POST" action="{{ route('app.weather.aws-maritim.destroy', $row) }}"
                                          onsubmit="return confirm('Hapus rekaman AWS Maritim ini?')" class="inline">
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
                        <tr x-show="expandedRowId === {{ $row->id }}" style="display: none;"
                            class="bg-gradient-to-r from-cyan-50/70 via-sky-50/40 to-slate-50/70 dark:from-slate-950/90 dark:via-cyan-950/20 dark:to-slate-950/90">
                            <td colspan="10" class="px-5 py-4 text-xs border-l-2 border-cyan-500">
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div class="rounded-xl border border-amber-200/70 dark:border-amber-900/40 bg-white/80 dark:bg-slate-900/80 p-3">
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400 mb-1.5">Ekstrem Suhu &amp; Interaksi Udara-Laut</div>
                                        <div class="font-mono text-[11px] text-slate-600 dark:text-slate-300 space-y-0.5">
                                            <div>Ta Min / Max: <strong class="text-sky-600 dark:text-sky-400">{{ $row->ta_min !== null ? $row->ta_min . '°C' : '—' }}</strong> / <strong class="text-amber-600 dark:text-amber-400">{{ $row->ta_max !== null ? $row->ta_max . '°C' : '—' }}</strong></div>
                                            <div>Dew Point (Td): <strong class="text-emerald-600 dark:text-emerald-400">{{ $row->dew_point_c !== null ? $row->dew_point_c . '°C' : '—' }}</strong></div>
                                            <div>Delta Ta - Tw: <strong class="text-cyan-600 dark:text-cyan-400">{{ $row->air_water_temp_diff !== null ? $row->air_water_temp_diff . '°C' : '—' }}</strong></div>
                                        </div>
                                    </div>

                                    <div class="rounded-xl border border-cyan-200/70 dark:border-cyan-900/40 bg-white/80 dark:bg-slate-900/80 p-3">
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-cyan-600 dark:text-cyan-400 mb-1.5">Sensor Panci Penguapan &amp; Radiasi</div>
                                        <div class="font-mono text-[11px] text-slate-600 dark:text-slate-300 space-y-0.5">
                                            <div>Panci Level / Temp: <strong class="text-teal-600 dark:text-teal-400">{{ $row->pancilevel ?? '—' }} mm</strong> / {{ $row->pancitemp ?? '—' }} °C</div>
                                            <div>Solar / Net Rad: <strong class="text-amber-600 dark:text-amber-400">{{ $row->solrad ?? '—' }}</strong> / <strong class="text-emerald-600 dark:text-emerald-400">{{ $row->netrad ?? '—' }}</strong> W/m²</div>
                                            <div>Water Level: <strong class="text-indigo-600 dark:text-indigo-400">{{ $row->waterlevel !== null ? $row->waterlevel . ' m' : '—' }}</strong></div>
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
                                                ✓ Seluruh parameter sensor AWS Maritim lolos QC.
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-6 py-16 text-center">
                                <div class="max-w-sm mx-auto space-y-3">
                                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-cyan-500/20 to-teal-500/20 text-cyan-600 dark:text-cyan-400 flex items-center justify-center mx-auto shadow-xs">
                                        <svg width="20" height="20" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
                                    </div>
                                    <div class="space-y-1">
                                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Belum Ada Rekaman AWS Maritim</h3>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                                            Mulai catat observasi maritim baru atau tarik telemetri langsung dari server AWS Maritim BMKG.
                                        </p>
                                    </div>
                                    <div class="pt-1 flex flex-wrap items-center justify-center gap-2.5">
                                        <a href="{{ route('app.weather.aws-maritim.create') }}"
                                           class="h-9 inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl bg-gradient-to-r from-cyan-500 to-sky-500 hover:from-cyan-400 hover:to-sky-400 px-4 text-xs font-semibold text-white shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all">
                                            <span>+ Input Pengamatan</span>
                                        </a>
                                        <button type="button"
                                                @click="postAction('{{ route('app.weather.aws-maritim.pull-server') }}').then(r => { if (r) setTimeout(() => location.reload(), 900); })"
                                                class="h-9 inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl border border-cyan-300 dark:border-cyan-800 bg-cyan-50/70 dark:bg-cyan-950/30 hover:bg-cyan-500 hover:text-white hover:border-cyan-500 px-4 text-xs font-semibold text-cyan-700 dark:text-cyan-300 transition-all cursor-pointer">
                                            <span>Tarik Data Server</span>
                                        </button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($records->hasPages())
            <div class="rounded-b-2xl px-4 py-3 border-t border-slate-200 dark:border-slate-800">
                {{ $records->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Import CSV Logger AWS Maritim --}}
    <div x-show="modalCsv" x-transition.opacity style="display: none;"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-xs">
        <form @click.outside="modalCsv = false" method="POST" action="{{ route('app.weather.aws-maritim.import-csv') }}" enctype="multipart/form-data"
              class="relative overflow-hidden w-full max-w-md rounded-2xl border border-emerald-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 shadow-2xl space-y-4">
            @csrf
            <div class="h-1 w-full bg-gradient-to-r from-teal-400 to-emerald-600 absolute top-0 left-0"></div>
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Import Data Logger AWS Maritim (CSV)</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Mendukung pemisah koma (<code>,</code>) maupun titik koma (<code>;</code>) dengan kolom waktu UTC (<code>waktu</code> / <code>timestamp</code>).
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
{{-- END OF AWS MARITIM INDEX --}}