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
            'badge' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/25',
        ],
        'DELAYED' => [
            'dot' => 'bg-amber-500',
            'badge' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/25',
        ],
        default => [
            'dot' => 'bg-rose-500',
            'badge' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/25',
        ],
    };

    $latestQc = $latestRecord?->qc_result ?? ['status' => 'NO DATA', 'flags' => []];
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
            toast: { show: false, text: '', error: false },
            cols: JSON.parse(localStorage.getItem('awsmaritim_cols') || '{"wind":true,"temp":true,"marine":true,"pressure":true,"rad":true,"qc":true}'),
            charts: {},

            init() {
                if (config.hasChartData && this.chartsOpen) {
                    this.$nextTick(() => this.renderCharts());
                }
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
                                { label: 'Angin (kt)', data: config.chartData.map(d => d.ws_kt), borderColor: '#06b6d4', backgroundColor: 'rgba(6,182,212,0.12)', fill: true, tension: 0.3, pointRadius: 1.5, borderWidth: 2 },
                                { label: 'Angin (m/s)', data: config.chartData.map(d => d.ws_ms), borderColor: '#38bdf8', tension: 0.3, pointRadius: 0, borderWidth: 1.5 }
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
                                { label: 'Suhu Udara (°C)', data: config.chartData.map(d => d.temp), borderColor: '#f59e0b', backgroundColor: 'rgba(245,158,11,0.08)', tension: 0.3, pointRadius: 1.5, borderWidth: 2 },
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
                                { label: 'Tekanan (hPa)', data: config.chartData.map(d => d.pressure), borderColor: '#818cf8', backgroundColor: 'rgba(129,140,248,0.08)', tension: 0.3, pointRadius: 1.5, borderWidth: 2 }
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
                                { label: 'Solar Rad', data: config.chartData.map(d => d.solrad), borderColor: '#eab308', backgroundColor: 'rgba(234,179,8,0.10)', fill: true, tension: 0.3, pointRadius: 1, borderWidth: 2 },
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
     class="space-y-5">

    {{-- Flash Alerts --}}
    @if (session('success'))
        <div class="flex items-center gap-2.5 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-xs font-medium text-emerald-700 dark:text-emerald-300">
            <svg width="16" height="16" class="w-4 h-4 shrink-0 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if (session('error'))
        <div class="flex items-center gap-2.5 rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-xs font-medium text-rose-700 dark:text-rose-300">
            <svg width="16" height="16" class="w-4 h-4 shrink-0 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- Toast AJAX --}}
    <div x-show="toast.show" x-transition style="display: none;"
         :class="toast.error ? 'bg-rose-600' : 'bg-emerald-600'"
         class="fixed bottom-5 right-5 z-50 rounded-xl px-4 py-3 text-xs font-semibold text-white shadow-xl">
        <span x-text="toast.text"></span>
    </div>

    {{-- Page Header (Ringkas & Sejajar) --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                    Data Pengamatan AWS Maritim
                </h1>
                <span class="px-2 py-0.5 rounded-md font-mono text-[11px] font-semibold bg-sky-500/10 text-sky-600 dark:text-sky-400 border border-sky-500/20">
                    {{ $station['wmo_id'] }} &middot; {{ $primaryDevice['idaws'] }}
                </span>
                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md font-mono text-[11px] font-semibold border {{ $statusIndicator['badge'] }}">
                    <span class="w-1.5 h-1.5 rounded-full {{ $statusIndicator['dot'] }}"></span>
                    {{ $primaryDevice['status'] }}
                </span>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                {{ $station['name'] }} &middot; Telemetri laut &amp; atmosfer permukaan UTC (QC: {{ $latestQc['status'] }})
            </p>
        </div>

        {{-- Action Buttons --}}
        <div class="flex items-center gap-2.5 shrink-0">
            <div class="relative" @click.outside="toolsOpen = false">
                <button type="button" @click="toolsOpen = !toolsOpen"
                        class="h-9.5 inline-flex items-center gap-2 whitespace-nowrap rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:bg-slate-800/60 dark:hover:bg-slate-800 px-3.5 text-xs font-semibold text-slate-700 dark:text-slate-200 shadow-2xs transition cursor-pointer">
                    <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>Sinkronisasi &amp; Alat</span>
                    <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform" :class="toolsOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>

                <div x-show="toolsOpen" x-transition.origin.top.right style="display: none;"
                     class="absolute right-0 mt-2 w-64 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-1.5 shadow-xl z-30">
                    <button type="button"
                            @click="toolsOpen = false; postAction('{{ route('app.weather.aws-maritim.pull-server') }}').then(r => { if (r) setTimeout(() => location.reload(), 900); })"
                            class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                        <svg width="15" height="15" class="w-4 h-4 text-sky-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10"/></svg>
                        <div>
                            <div class="font-semibold">Tarik Data Server Maritim</div>
                            <div class="text-[10px] text-slate-400">Ambil telemetri terbaru stasiun</div>
                        </div>
                    </button>

                    <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>

                    <button type="button"
                            @click="toolsOpen = false; modalCsv = true"
                            class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                        <svg width="15" height="15" class="w-4 h-4 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        <div>
                            <div class="font-semibold">Import CSV Logger</div>
                            <div class="text-[10px] text-slate-400">Unggah arsip AWS Maritim (.csv)</div>
                        </div>
                    </button>

                    <a href="{{ route('app.weather.aws-maritim.export', request()->only(['start_date', 'end_date'])) }}"
                       class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                        <svg width="15" height="15" class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <div>
                            <div class="font-semibold">Export CSV</div>
                            <div class="text-[10px] text-slate-400">Unduh dataset AWS Maritim</div>
                        </div>
                    </a>
                </div>
            </div>

            <a href="{{ route('app.weather.aws-maritim.create') }}"
               class="h-9.5 inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl bg-sky-500 hover:bg-sky-400 px-4 text-xs font-semibold text-white shadow-sm shadow-sky-500/20 transition">
                <svg width="14" height="14" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/></svg>
                <span>Input Pengamatan</span>
            </a>
        </div>
    </div>

    {{-- 4 KPI Cards (Tinggi & Tipografi Simetris) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
        {{-- KPI 1: Angin Laut --}}
        <div class="rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-4 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 whitespace-nowrap">
                    Angin Laut
                </span>
                <span class="px-2 py-0.5 rounded-md text-[11px] font-mono font-semibold bg-sky-500/10 text-sky-600 dark:text-sky-400 whitespace-nowrap">
                    {{ $latestRecord?->winddir !== null ? str_pad((string) round($latestRecord->winddir), 3, '0', STR_PAD_LEFT) . '°' : 'ARAH —°' }}
                </span>
            </div>

            <div class="my-2.5 flex items-baseline gap-2 tabular-nums">
                @if ($latestRecord?->wind_speed_kt !== null)
                    <span class="text-2xl font-bold tracking-tight text-sky-600 dark:text-sky-400">
                        {{ number_format($latestRecord->wind_speed_kt, 1) }}
                    </span>
                    <span class="text-xs font-mono font-medium text-slate-400">kt</span>
                    <span class="text-xs font-mono text-slate-500 dark:text-slate-400">({{ $latestRecord->wind_speed_ms }} m/s)</span>
                @else
                    <span class="text-base font-bold text-slate-700 dark:text-slate-200">Belum ada data</span>
                @endif
            </div>

            <div class="pt-2.5 border-t border-slate-100 dark:border-slate-800/80 flex items-center justify-between text-[11px] tabular-nums text-slate-500 dark:text-slate-400">
                <span>Skala Beaufort</span>
                <strong class="font-mono font-semibold text-slate-700 dark:text-slate-200">
                    {{ $latestRecord?->beaufort_scale ? 'Bft ' . $latestRecord->beaufort_scale['force'] . ' · ' . $latestRecord->beaufort_scale['label'] : 'Bft —' }}
                </strong>
            </div>
        </div>

        {{-- KPI 2: Suhu Udara & Air --}}
        <div class="rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-4 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 whitespace-nowrap">
                    Suhu Udara &amp; Air
                </span>
                <span class="px-2 py-0.5 rounded-md text-[11px] font-mono font-semibold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 whitespace-nowrap">
                    RH {{ $latestRecord?->rh !== null ? round($latestRecord->rh) . '%' : '—%' }}
                </span>
            </div>

            <div class="my-2.5 flex items-baseline gap-2 tabular-nums">
                @if ($latestRecord?->temp !== null)
                    <span class="text-2xl font-bold tracking-tight text-amber-600 dark:text-amber-400">
                        {{ number_format($latestRecord->temp, 1) }}
                    </span>
                    <span class="text-xs font-mono font-medium text-slate-400">°C</span>
                    @if ($latestRecord?->dew_point_c !== null)
                        <span class="text-xs font-mono text-slate-500 dark:text-slate-400">(Td {{ $latestRecord->dew_point_c }}°C)</span>
                    @endif
                @else
                    <span class="text-base font-bold text-slate-700 dark:text-slate-200">Belum ada data</span>
                @endif
            </div>

            <div class="pt-2.5 border-t border-slate-100 dark:border-slate-800/80 flex items-center justify-between text-[11px] tabular-nums text-slate-500 dark:text-slate-400">
                <span>Suhu Air (wt)</span>
                <strong class="font-mono font-semibold text-cyan-600 dark:text-cyan-400">
                    {{ $latestRecord?->watertemp !== null ? number_format($latestRecord->watertemp, 1) . ' °C' : '— °C' }}
                </strong>
            </div>
        </div>

        {{-- KPI 3: Tekanan & Muka Air --}}
        <div class="rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-4 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 whitespace-nowrap">
                    Tekanan &amp; Pasang
                </span>
                <span class="px-2 py-0.5 rounded-md text-[11px] font-mono font-medium bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 whitespace-nowrap">
                    MSLP &middot; WL
                </span>
            </div>

            <div class="my-2.5 flex items-baseline gap-2 tabular-nums">
                @if ($latestRecord?->pressure !== null)
                    <span class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                        {{ number_format($latestRecord->pressure, 1) }}
                    </span>
                    <span class="text-xs font-mono font-medium text-slate-400">hPa</span>
                @else
                    <span class="text-base font-bold text-slate-700 dark:text-slate-200">Belum ada data</span>
                @endif
            </div>

            <div class="pt-2.5 border-t border-slate-100 dark:border-slate-800/80 flex items-center justify-between text-[11px] tabular-nums text-slate-500 dark:text-slate-400">
                <span>Water Level</span>
                <strong class="font-mono font-semibold text-slate-700 dark:text-slate-200">
                    {{ $latestRecord?->waterlevel !== null ? number_format($latestRecord->waterlevel, 2) . ' m' : '— m' }}
                </strong>
            </div>
        </div>

        {{-- KPI 4: Hujan & Radiasi --}}
        <div class="rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-4 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 whitespace-nowrap">
                    Hujan &amp; Radiasi
                </span>
                <span class="px-2 py-0.5 rounded-md text-[11px] font-mono font-medium bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 whitespace-nowrap">
                    {{ $latestRecord?->waktu ? $latestRecord->waktu->copy()->timezone('UTC')->format('H:i') . ' UTC' : 'MARITIM' }}
                </span>
            </div>

            <div class="my-2.5 flex items-baseline gap-2 tabular-nums">
                @if ($latestRecord?->rain !== null)
                    <span class="text-2xl font-bold tracking-tight text-sky-600 dark:text-sky-400">
                        {{ number_format($latestRecord->rain, 1) }}
                    </span>
                    <span class="text-xs font-mono font-medium text-slate-400">mm</span>
                @else
                    <span class="text-base font-bold text-slate-700 dark:text-slate-200">Belum ada data</span>
                @endif
            </div>

            <div class="pt-2.5 border-t border-slate-100 dark:border-slate-800/80 flex items-center justify-between text-[11px] tabular-nums text-slate-500 dark:text-slate-400">
                <span>SR: <strong class="font-mono font-semibold text-slate-700 dark:text-slate-200">{{ $latestRecord?->solrad !== null ? round($latestRecord->solrad) . ' W/m²' : '—' }}</strong></span>
                <span>NR: <strong class="font-mono font-semibold text-slate-700 dark:text-slate-200">{{ $latestRecord?->netrad !== null ? round($latestRecord->netrad) . ' W/m²' : '—' }}</strong></span>
            </div>
        </div>
    </div>

    {{-- Panel Grafik Tren Chart.js --}}
    @if ($hasChartData)
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 overflow-hidden shadow-2xs">
            <div class="px-4 sm:px-5 py-3 border-b border-slate-200/80 dark:border-slate-800/80 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                        Tren Parameter AWS Maritim
                    </h2>
                    <span class="text-[11px] font-mono text-slate-400">({{ count($chartPayload) }} titik)</span>
                </div>

                <div class="flex items-center gap-2">
                    <div class="inline-flex items-center gap-1 p-0.5 rounded-lg bg-slate-100 dark:bg-slate-950 border border-slate-200/70 dark:border-slate-800">
                        @foreach (['1h' => '1J', '6h' => '6J', '24h' => '24J', '7d' => '7H'] as $rKey => $rLabel)
                            <a href="{{ route('app.weather.aws-maritim', array_merge(request()->except('page'), ['chart_range' => $rKey])) }}"
                               class="px-2.5 py-1 rounded-md text-[11px] font-mono font-semibold transition {{ $filters['chart_range'] === $rKey
                                   ? 'bg-white dark:bg-slate-800 text-sky-600 dark:text-sky-400 shadow-2xs'
                                   : 'text-slate-500 hover:text-slate-800 dark:text-slate-400' }}">
                                {{ $rLabel }}
                            </a>
                        @endforeach
                    </div>

                    <button type="button" @click="toggleCharts()"
                            class="px-3 py-1 rounded-lg border border-slate-200 dark:border-slate-700 text-[11px] font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:bg-slate-800/60 dark:hover:bg-slate-800 transition cursor-pointer"
                            x-text="chartsOpen ? 'Tutup Grafik' : 'Buka Grafik'"></button>
                </div>
            </div>

            <div x-show="chartsOpen" x-transition class="p-4 sm:p-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="rounded-xl border border-slate-100 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-950/50 p-3.5">
                        <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-2">Kecepatan Angin Laut (kt &amp; m/s)</div>
                        <div class="h-44"><canvas id="chartMaritimWind"></canvas></div>
                    </div>

                    <div class="rounded-xl border border-slate-100 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-950/50 p-3.5">
                        <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-2">Suhu Udara &amp; Suhu Air Laut (°C)</div>
                        <div class="h-44"><canvas id="chartMaritimTemp"></canvas></div>
                    </div>

                    <div class="rounded-xl border border-slate-100 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-950/50 p-3.5">
                        <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-2">Tekanan Udara (hPa)</div>
                        <div class="h-44"><canvas id="chartMaritimPress"></canvas></div>
                    </div>

                    <div class="rounded-xl border border-slate-100 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-950/50 p-3.5">
                        <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-2">Radiasi Matahari &amp; Netto (W/m²)</div>
                        <div class="h-44"><canvas id="chartMaritimRad"></canvas></div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Unified Data Workbench Card --}}
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 overflow-hidden shadow-2xs">

        {{-- Single-Row Toolbar (Tinggi Seragam h-9) --}}
        <div class="p-3.5 sm:px-5 border-b border-slate-200/80 dark:border-slate-800/80 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-3">
            @php
                $tabs = [
                    'all' => 'Semua',
                    'today' => 'Hari Ini',
                    'yesterday' => 'Kemarin',
                    '7days' => '7 Hari',
                    'month' => 'Bulan Ini',
                ];
            @endphp
            <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-slate-100 dark:bg-slate-950 border border-slate-200/70 dark:border-slate-800 self-start overflow-x-auto max-w-full">
                @foreach ($tabs as $tabKey => $tabLabel)
                    <a href="{{ route('app.weather.aws-maritim', array_merge(request()->except('page'), ['tab' => $tabKey])) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-medium whitespace-nowrap transition {{ $filters['tab'] === $tabKey
                           ? 'bg-white dark:bg-slate-800 text-slate-900 dark:text-white font-semibold shadow-2xs'
                           : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200' }}">
                        <span>{{ $tabLabel }}</span>
                        <span class="text-[10px] font-mono tabular-nums {{ $filters['tab'] === $tabKey ? 'text-sky-600 dark:text-sky-400 font-bold' : 'text-slate-400' }}">
                            {{ $counts[$tabKey] }}
                        </span>
                    </a>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ route('app.weather.aws-maritim') }}" class="relative flex-1 sm:w-52">
                    <input type="hidden" name="tab" value="{{ $filters['tab'] }}">
                    <input type="hidden" name="interval" value="{{ $filters['interval'] }}">
                    <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari waktu / ID AWS..."
                           class="h-9 w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 pl-8 pr-3 text-xs text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-hidden focus:border-sky-500">
                </form>

                {{-- Custom Styled Select (Tinggi Persis h-9) --}}
                <div class="relative">
                    <select onchange="window.location.href = this.value"
                            aria-label="Filter Interval Waktu"
                            class="h-9 appearance-none rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 pl-3 pr-8 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:bg-slate-800/60 dark:hover:bg-slate-700/70 focus:outline-hidden focus:border-sky-500 transition cursor-pointer">
                        @foreach (['all' => 'Interval: Semua', '10min' => 'Interval: 10 Menit', 'hourly' => 'Interval: Per Jam (:00)', 'main' => 'Interval: Jam Utama'] as $iKey => $iLabel)
                            <option value="{{ route('app.weather.aws-maritim', array_merge(request()->except('page'), ['interval' => $iKey])) }}"
                                    @selected($filters['interval'] === $iKey)>
                                {{ $iLabel }}
                            </option>
                        @endforeach
                    </select>
                    <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-400 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>

                <button type="button" @click="filterOpen = !filterOpen"
                        :class="filterOpen ? 'border-sky-500/40 bg-sky-500/10 text-sky-600 dark:text-sky-400' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300'"
                        class="h-9 inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl border px-3 text-xs font-semibold transition cursor-pointer">
                    <svg width="14" height="14" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    <span>Filter</span>
                    @if ($hasAdvancedFilter)
                        <span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span>
                    @endif
                </button>

                <div class="relative" @click.outside="colsOpen = false">
                    <button type="button" @click="colsOpen = !colsOpen"
                            class="h-9 inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:bg-slate-800/60 dark:hover:bg-slate-700/70 transition cursor-pointer">
                        <svg width="14" height="14" class="w-3.5 h-3.5 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7"/></svg>
                        <span>Kolom</span>
                    </button>

                    <div x-show="colsOpen" x-transition.origin.top.right style="display: none;"
                         class="absolute right-0 mt-2 w-52 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-2 shadow-xl z-30 space-y-1">
                        @foreach ([
                            'wind' => 'Angin (dd / FF / Bft)',
                            'temp' => 'Suhu Udara & RH',
                            'marine' => 'Suhu Air & Water Level',
                            'pressure' => 'Tekanan & Hujan',
                            'rad' => 'Radiasi (Solar / Net)',
                            'qc' => 'Status QC',
                        ] as $cKey => $cLabel)
                            <label class="flex items-center gap-2 px-2 py-1.5 rounded-lg text-xs text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer">
                                <input type="checkbox" :checked="cols.{{ $cKey }}" @change="toggleCol('{{ $cKey }}')"
                                       class="rounded border-slate-300 dark:border-slate-700 text-sky-500">
                                <span>{{ $cLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Collapsible Advanced Filter Drawer --}}
        <div x-show="filterOpen" x-transition style="display: none;"
             class="px-4 sm:px-5 py-4 bg-slate-50/70 dark:bg-slate-950/60 border-b border-slate-200/80 dark:border-slate-800/80">
            <form method="GET" action="{{ route('app.weather.aws-maritim') }}"
                  class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                <input type="hidden" name="tab" value="{{ $filters['tab'] }}">
                <input type="hidden" name="interval" value="{{ $filters['interval'] }}">

                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Dari Tanggal (UTC)</label>
                    <input type="date" name="start_date" value="{{ $filters['start_date'] }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-white">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Sampai Tanggal (UTC)</label>
                    <input type="date" name="end_date" value="{{ $filters['end_date'] }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-white">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">ID Stasiun (IDAWS)</label>
                    <select name="device" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-white">
                        <option value="all">Semua IDAWS</option>
                        @foreach ($deviceStatuses as $dev)
                            <option value="{{ $dev['idaws'] }}" @selected($filters['device'] === $dev['idaws'])>{{ $dev['idaws'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Evaluasi QC</label>
                    <select name="qc" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-white">
                        <option value="all" @selected($filters['qc'] === 'all')>Semua Data</option>
                        <option value="PASS" @selected($filters['qc'] === 'PASS')>Lolos QC (PASS)</option>
                        <option value="ANOMALY" @selected($filters['qc'] === 'ANOMALY')>Perlu Cek (Anomali)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Baris / Halaman</label>
                    <select name="per_page" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-white">
                        @foreach ([12, 24, 48, 96] as $pp)
                            <option value="{{ $pp }}" @selected($filters['per_page'] === $pp)>{{ $pp }} baris</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit"
                            class="flex-1 rounded-xl bg-sky-500 hover:bg-sky-400 px-4 py-2 text-xs font-semibold text-white transition cursor-pointer">
                        Terapkan
                    </button>
                    <a href="{{ route('app.weather.aws-maritim') }}"
                       class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        {{-- Bulk Action Bar --}}
        <div x-show="selectedIds.length > 0" x-transition style="display: none;"
             class="px-5 py-2.5 bg-rose-500/10 border-b border-rose-500/20 flex items-center justify-between gap-4">
            <span class="text-xs font-semibold text-rose-600 dark:text-rose-300">
                <strong x-text="selectedIds.length"></strong> rekaman AWS Maritim dipilih
            </span>
            <form method="POST" action="{{ route('app.weather.aws-maritim.bulk-destroy') }}"
                  onsubmit="return confirm('Hapus seluruh rekaman AWS Maritim yang dipilih?')">
                @csrf
                <template x-for="id in selectedIds" :key="id">
                    <input type="hidden" name="ids[]" :value="id">
                </template>
                <button type="submit"
                        class="rounded-lg bg-rose-600 hover:bg-rose-500 px-3 py-1 text-xs font-semibold text-white transition cursor-pointer">
                    Hapus Terpilih
                </button>
            </form>
        </div>

        {{-- Table (Header Kolom Selalu Tampil Seperti Halaman Sinoptik) --}}
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse tabular-nums">
                <thead>
                    <tr class="bg-slate-50/90 dark:bg-slate-950/70 text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800 text-[11px] uppercase tracking-wider font-semibold">
                        <th class="px-4 py-3 w-10">
                            <input type="checkbox" @change="toggleAll($event.target.checked)"
                                   class="rounded border-slate-300 dark:border-slate-700">
                        </th>
                        <th class="px-3 py-3 whitespace-nowrap">Waktu (UTC)</th>
                        <th class="px-3 py-3 whitespace-nowrap">ID AWS</th>
                        <th x-show="cols.wind" class="px-3 py-3 text-center whitespace-nowrap">Angin Laut (dd / FF)</th>
                        <th x-show="cols.temp" class="px-3 py-3 text-center whitespace-nowrap">Suhu / Td / RH</th>
                        <th x-show="cols.marine" class="px-3 py-3 text-center whitespace-nowrap">Suhu Air / WL</th>
                        <th x-show="cols.pressure" class="px-3 py-3 text-center whitespace-nowrap">Tekanan / Hujan</th>
                        <th x-show="cols.rad" class="px-3 py-3 text-center whitespace-nowrap">Radiasi (SR / NR)</th>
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
                                'FAIL' => 'bg-rose-500/15 text-rose-600 dark:text-rose-400',
                                'WARNING' => 'bg-amber-500/15 text-amber-600 dark:text-amber-300',
                                default => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50 dark:bg-slate-800/60 dark:hover:bg-slate-800/40 transition-colors">
                            <td class="px-4 py-3">
                                <input type="checkbox" value="{{ $row->id }}" x-model="selectedIds"
                                       class="rounded border-slate-300 dark:border-slate-700">
                            </td>

                            <td class="px-3 py-3 whitespace-nowrap">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-mono font-bold text-slate-900 dark:text-white">
                                        {{ $utc?->format('Y-m-d H:i') }}
                                    </span>
                                    @if ($row->isMainSynopHour() && $row->isHourlySlot())
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-sky-500/15 text-sky-600 dark:text-sky-400">
                                            SYNOP
                                        </span>
                                    @endif
                                </div>
                                <div class="text-[10px] text-slate-400 font-mono">
                                    {{ $utc?->addHours($station['utc_diff'])->format('H:i') }} WIB
                                </div>
                            </td>

                            <td class="px-3 py-3 whitespace-nowrap font-mono text-[11px] text-slate-600 dark:text-slate-300">
                                {{ $row->idaws ?: $station['default_idaws'] }}
                            </td>

                            <td x-show="cols.wind" class="px-3 py-3 text-center font-mono whitespace-nowrap">
                                <div>
                                    <span>{{ $row->winddir !== null ? str_pad((string) round($row->winddir), 3, '0', STR_PAD_LEFT) . '°' : '—' }}</span>
                                    <span class="text-slate-400">/</span>
                                    <span class="font-bold text-sky-600 dark:text-sky-400">{{ $row->wind_speed_kt !== null ? number_format($row->wind_speed_kt, 1) . ' kt' : '—' }}</span>
                                    @if ($row->wind_speed_ms !== null)
                                        <span class="text-slate-400">({{ $row->wind_speed_ms }} m/s)</span>
                                    @endif
                                </div>
                                @if ($row->beaufort_scale)
                                    <div class="text-[10px] text-slate-400">Bft {{ $row->beaufort_scale['force'] }} &middot; {{ $row->beaufort_scale['label'] }}</div>
                                @endif
                            </td>

                            <td x-show="cols.temp" class="px-3 py-3 text-center font-mono whitespace-nowrap">
                                <span class="font-semibold text-amber-600 dark:text-amber-400">{{ $row->temp !== null ? number_format($row->temp, 1) : '—' }}</span>
                                <span class="text-slate-400">/</span>
                                <span class="text-emerald-600 dark:text-emerald-400">{{ $row->dew_point_c !== null ? number_format($row->dew_point_c, 1) : '—' }}</span>
                                <span class="text-slate-400">&middot;</span>
                                <span>{{ $row->rh !== null ? round($row->rh) . '%' : '—' }}</span>
                            </td>

                            <td x-show="cols.marine" class="px-3 py-3 text-center font-mono whitespace-nowrap">
                                <div class="font-semibold text-cyan-600 dark:text-cyan-400">
                                    {{ $row->watertemp !== null ? number_format($row->watertemp, 1) . ' °C' : '—' }}
                                </div>
                                <div class="text-[10px] text-slate-400">
                                    WL {{ $row->waterlevel !== null ? number_format($row->waterlevel, 2) . ' m' : '—' }}
                                </div>
                            </td>

                            <td x-show="cols.pressure" class="px-3 py-3 text-center font-mono whitespace-nowrap">
                                <div class="font-bold text-slate-900 dark:text-white">
                                    {{ $row->pressure !== null ? number_format($row->pressure, 1) . ' hPa' : '—' }}
                                </div>
                                <div class="text-[10px] {{ ($row->rain ?? 0) > 0 ? 'font-bold text-sky-600 dark:text-sky-400' : 'text-slate-400' }}">
                                    Hujan {{ $row->rain !== null ? number_format($row->rain, 1) . ' mm' : '—' }}
                                </div>
                            </td>

                            <td x-show="cols.rad" class="px-3 py-3 text-center font-mono whitespace-nowrap">
                                <div class="text-slate-700 dark:text-slate-300">
                                    {{ $row->solrad !== null ? round($row->solrad) . ' W/m²' : '—' }}
                                </div>
                                <div class="text-[10px] text-slate-400">
                                    NR {{ $row->netrad !== null ? round($row->netrad) : '—' }}
                                </div>
                            </td>

                            <td x-show="cols.qc" class="px-3 py-3 text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold {{ $qcBadge }}">
                                    {{ $qcData['status'] }}
                                </span>
                            </td>

                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1">
                                    <button type="button" @click="toggleDetail({{ $row->id }})"
                                            class="px-2 py-1 rounded-lg text-[11px] font-semibold bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 transition cursor-pointer">
                                        Detail
                                    </button>

                                    <a href="{{ route('app.weather.aws-maritim.edit', $row) }}"
                                       class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-sky-500/10 hover:bg-sky-500/20 text-sky-600 dark:text-sky-400 transition">
                                        Edit
                                    </a>

                                    <form method="POST" action="{{ route('app.weather.aws-maritim.destroy', $row) }}"
                                          onsubmit="return confirm('Hapus rekaman AWS Maritim ini?')" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 dark:text-rose-400 transition cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>

                        {{-- Expandable Detail Row --}}
                        <tr x-show="expandedRowId === {{ $row->id }}" style="display: none;"
                            class="bg-slate-50/80 dark:bg-slate-950/60">
                            <td colspan="10" class="px-5 py-3.5 text-xs">
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div>
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Ekstrem Suhu &amp; Interaksi Udara-Laut</div>
                                        <div class="font-mono text-[11px] text-slate-600 dark:text-slate-300 space-y-0.5">
                                            <div>Ta Min / Max: {{ $row->ta_min !== null ? $row->ta_min . '°C' : '—' }} / {{ $row->ta_max !== null ? $row->ta_max . '°C' : '—' }}</div>
                                            <div>Dew Point (Td): {{ $row->dew_point_c !== null ? $row->dew_point_c . '°C' : '—' }}</div>
                                            <div>Delta Ta - Tw: {{ $row->air_water_temp_diff !== null ? $row->air_water_temp_diff . '°C' : '—' }}</div>
                                        </div>
                                    </div>

                                    <div>
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Sensor Panci Penguapan &amp; Radiasi</div>
                                        <div class="font-mono text-[11px] text-slate-600 dark:text-slate-300 space-y-0.5">
                                            <div>Panci Level / Temp: {{ $row->pancilevel ?? '—' }} mm / {{ $row->pancitemp ?? '—' }} °C</div>
                                            <div>Solar / Net Rad: {{ $row->solrad ?? '—' }} / {{ $row->netrad ?? '—' }} W/m²</div>
                                            <div>Water Level: {{ $row->waterlevel !== null ? $row->waterlevel . ' m' : '—' }}</div>
                                        </div>
                                    </div>

                                    <div>
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Audit Ingest &amp; Quality Control</div>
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
                                            <div class="text-[11px] text-emerald-600 dark:text-emerald-400 font-medium">
                                                Seluruh parameter sensor AWS Maritim lolos QC.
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
                                    <div class="w-11 h-11 rounded-2xl bg-slate-100 dark:bg-slate-800/80 border border-slate-200/80 dark:border-slate-700/80 text-slate-400 flex items-center justify-center mx-auto">
                                        <svg width="20" height="20" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
                                    </div>
                                    <div class="space-y-1">
                                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Belum Ada Rekaman AWS Maritim</h3>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                                            Mulai catat observasi maritim baru atau tarik telemetri langsung dari server AWS Maritim BMKG.
                                        </p>
                                    </div>
                                    <div class="pt-1 flex items-center justify-center gap-2.5">
                                        <a href="{{ route('app.weather.aws-maritim.create') }}"
                                           class="h-9 inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl bg-sky-500 hover:bg-sky-400 px-4 text-xs font-semibold text-white shadow-xs transition">
                                            <span>+ Input Pengamatan</span>
                                        </a>
                                        <button type="button"
                                                @click="postAction('{{ route('app.weather.aws-maritim.pull-server') }}').then(r => { if (r) setTimeout(() => location.reload(), 900); })"
                                                class="h-9 inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:bg-slate-800/60 dark:hover:bg-slate-700 px-4 text-xs font-semibold text-slate-700 dark:text-slate-200 transition cursor-pointer">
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
            <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">
                {{ $records->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Import CSV Logger AWS Maritim --}}
    <div x-show="modalCsv" x-transition.opacity style="display: none;"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-xs">
        <form @click.outside="modalCsv = false" method="POST" action="{{ route('app.weather.aws-maritim.import-csv') }}" enctype="multipart/form-data"
              class="w-full max-w-md rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 shadow-2xl space-y-4">
            @csrf
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Import Data Logger AWS Maritim (CSV)</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Mendukung pemisah koma (<code>,</code>) maupun titik koma (<code>;</code>) dengan kolom waktu UTC (<code>waktu</code> / <code>timestamp</code>).
            </p>
            <div>
                <input type="file" name="csv_file" accept=".csv,.txt" required
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 p-2.5 text-xs text-slate-700 dark:text-slate-200">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="modalCsv = false"
                        class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-2 rounded-xl text-xs font-semibold bg-emerald-600 hover:bg-emerald-500 text-white cursor-pointer">
                    Unggah &amp; Proses
                </button>
            </div>
        </form>
    </div>
</div>
@endsection