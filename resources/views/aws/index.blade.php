@extends('layouts.app')
@section('title', 'Data AWS')

@section('content')
@php
    $hasAdvancedFilter = !empty($filters['start_date'])
        || !empty($filters['end_date'])
        || ($filters['device'] ?? 'all') !== 'all'
        || ($filters['qc'] ?? 'all') !== 'all'
        || (int) ($filters['per_page'] ?? 24) !== 24;

    $primaryDevice = $deviceStatuses[0] ?? [
        'device_id' => 'AWS-96001',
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

    $hasChartData = count($chartPayload) > 0;
@endphp

@if ($hasChartData)
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
@endif

<script>
    window.awsIndexPage = function (config) {
        return {
            selectedIds: [],
            allIds: config.allIds,
            expandedRowId: null,
            toolsOpen: false,
            colsOpen: false,
            filterOpen: config.initialFilterOpen,
            chartsOpen: JSON.parse(localStorage.getItem('aws_charts_open') ?? 'true'),
            modalExcel: { open: false, timestamp: config.defaultSynopHour, minute: 50 },
            modalCsv: false,
            modalRestart: false,
            busy: false,
            toast: { show: false, text: '', error: false },
            cols: JSON.parse(localStorage.getItem('aws_cols') || '{"wind":true,"temp":true,"pressure":true,"rain":true,"qc":true}'),
            charts: {},

            init() {
                if (config.hasChartData && this.chartsOpen) {
                    this.$nextTick(() => this.renderCharts());
                }
            },
            stepExcelMinute(delta) {
                let next = (parseInt(this.modalExcel.minute, 10) || 0) + delta;
                if (next < 0) next = 59;
                if (next > 59) next = 0;
                this.modalExcel.minute = next;
            },
            toggleCharts() {
                this.chartsOpen = !this.chartsOpen;
                localStorage.setItem('aws_charts_open', JSON.stringify(this.chartsOpen));
                if (this.chartsOpen && config.hasChartData) {
                    this.$nextTick(() => this.renderCharts());
                }
            },
            toggleCol(key) {
                this.cols[key] = !this.cols[key];
                localStorage.setItem('aws_cols', JSON.stringify(this.cols));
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

                const elTemp = document.getElementById('chartAwsTemp');
                if (elTemp) {
                    this.charts.temp = new Chart(elTemp, {
                        type: 'line',
                        data: {
                            labels,
                            datasets: [
                                { label: 'TT', data: config.chartData.map(d => d.tt), borderColor: '#f59e0b', backgroundColor: 'rgba(245,158,11,0.12)', fill: true, tension: 0.3, pointRadius: 1.5, borderWidth: 2 },
                                { label: 'Tw', data: config.chartData.map(d => d.tw), borderColor: '#38bdf8', tension: 0.3, pointRadius: 0, borderWidth: 1.5 },
                                { label: 'Td', data: config.chartData.map(d => d.td), borderColor: '#10b981', tension: 0.3, pointRadius: 0, borderWidth: 1.5 }
                            ]
                        },
                        options: baseOptions('°C')
                    });
                }

                const elPress = document.getElementById('chartAwsPress');
                if (elPress) {
                    this.charts.press = new Chart(elPress, {
                        type: 'line',
                        data: {
                            labels,
                            datasets: [
                                { label: 'QFF', data: config.chartData.map(d => d.qff), borderColor: '#6366f1', backgroundColor: 'rgba(99,102,241,0.12)', fill: true, tension: 0.3, pointRadius: 1.5, borderWidth: 2 },
                                { label: 'QFE', data: config.chartData.map(d => d.qfe), borderColor: '#a855f7', tension: 0.3, pointRadius: 0, borderWidth: 1.5 }
                            ]
                        },
                        options: baseOptions('mb')
                    });
                }

                const elWind = document.getElementById('chartAwsWind');
                if (elWind) {
                    this.charts.wind = new Chart(elWind, {
                        type: 'line',
                        data: {
                            labels,
                            datasets: [
                                { label: 'FF', data: config.chartData.map(d => d.ff_ms), borderColor: '#14b8a6', backgroundColor: 'rgba(20,184,166,0.14)', fill: true, tension: 0.3, pointRadius: 1.5, borderWidth: 2 },
                                { label: 'Gust', data: config.chartData.map(d => d.ff_max_ms), borderColor: '#f43f5e', borderDash: [4, 3], tension: 0.3, pointRadius: 0, borderWidth: 1.5 }
                            ]
                        },
                        options: baseOptions('m/s')
                    });
                }

                const elRain = document.getElementById('chartAwsRain');
                if (elRain) {
                    this.charts.rain = new Chart(elRain, {
                        type: 'bar',
                        data: {
                            labels,
                            datasets: [
                                { label: 'Hujan (mm)', data: config.chartData.map(d => d.rain), backgroundColor: 'rgba(6, 182, 212, 0.8)', hoverBackgroundColor: '#06b6d4', borderRadius: 5 }
                            ]
                        },
                        options: baseOptions('mm')
                    });
                }
            }
        };
    };
</script>

<div x-data="awsIndexPage({
        allIds: @js($records->pluck('id')->values()->all()),
        initialFilterOpen: {{ $hasAdvancedFilter ? 'true' : 'false' }},
        defaultSynopHour: '{{ now('UTC')->format('YmdH') }}',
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
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-mono font-semibold bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-500/30 hover:bg-sky-500/25 transition-colors">
                        WMO {{ $station['wmo_id'] }} · {{ $station['elevation'] }}m
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-mono font-semibold border transition-colors {{ $statusBadge['pill'] }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $statusBadge['dot'] }}"></span>
                        <span>{{ $primaryDevice['device_id'] }} · {{ $primaryDevice['status'] }}</span>
                    </span>
                </div>
                <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight bg-gradient-to-r from-slate-900 via-sky-900 to-indigo-900 dark:from-white dark:via-sky-200 dark:to-indigo-200 bg-clip-text text-transparent">
                    Data Pengamatan AWS
                </h1>
                <p class="text-xs text-slate-600 dark:text-slate-400">
                    Telemetri Automatic Weather Station, evaluasi Quality Control, dan sinkronisasi Excel Sinoptik
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 self-start lg:self-auto">
                {{-- Dropdown Operasional & Alat --}}
                <div class="relative" @click.outside="toolsOpen = false">
                    <button type="button" @click="toolsOpen = !toolsOpen"
                            class="group inline-flex items-center gap-2 rounded-xl border border-sky-200 dark:border-slate-700 bg-white/95 dark:bg-slate-800/90 hover:border-sky-400 dark:hover:border-sky-500 hover:bg-sky-50 dark:hover:bg-sky-950/60 hover:text-sky-700 dark:hover:text-sky-300 hover:shadow-md hover:shadow-sky-500/15 hover:-translate-y-0.5 active:scale-95 px-3.5 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200 shadow-2xs transition-all duration-200 cursor-pointer">
                        <svg width="14" height="14" class="w-3.5 h-3.5 text-sky-500 transition-transform duration-300 group-hover:rotate-45" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>Alat &amp; Sinkronisasi</span>
                        <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" :class="toolsOpen ? 'rotate-180 text-sky-500' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>

                    <div x-show="toolsOpen" x-transition.origin.top.right x-cloak
                         class="absolute right-0 mt-2 w-68 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-1.5 shadow-xl z-30 space-y-0.5">
                        <button type="button"
                                @click="toolsOpen = false; postAction('{{ route('app.weather.aws.sync-bridge') }}').then(r => { if (r) setTimeout(() => location.reload(), 900); })"
                                class="group w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-sky-500/10 hover:text-sky-700 dark:hover:text-sky-300 hover:translate-x-1 transition-all duration-150 cursor-pointer">
                            <span class="w-7 h-7 rounded-lg bg-sky-500/15 text-sky-600 dark:text-sky-400 group-hover:bg-sky-500 group-hover:text-white flex items-center justify-center shrink-0 transition-colors">
                                <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                            </span>
                            <div>
                                <div class="font-semibold">Sync Bridge AWOS &rarr; AWS</div>
                                <div class="text-[10px] text-slate-400">Tarik 60 rekaman terbaru dari AWOS</div>
                            </div>
                        </button>

                        <button type="button"
                                @click="toolsOpen = false; modalExcel.open = true"
                                class="group w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-indigo-500/10 hover:text-indigo-700 dark:hover:text-indigo-300 hover:translate-x-1 transition-all duration-150 cursor-pointer">
                            <span class="w-7 h-7 rounded-lg bg-indigo-500/15 text-indigo-600 dark:text-indigo-400 group-hover:bg-indigo-500 group-hover:text-white flex items-center justify-center shrink-0 transition-colors">
                                <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            </span>
                            <div>
                                <div class="font-semibold">Isi Excel Sinoptik dari AWS</div>
                                <div class="text-[10px] text-slate-400">Kirim jam H-1 menit 50 + hujan 3j</div>
                            </div>
                        </button>

                        <button type="button"
                                @click="toolsOpen = false; modalCsv = true"
                                class="group w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-emerald-500/10 hover:text-emerald-700 dark:hover:text-emerald-300 hover:translate-x-1 transition-all duration-150 cursor-pointer">
                            <span class="w-7 h-7 rounded-lg bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 group-hover:bg-emerald-500 group-hover:text-white flex items-center justify-center shrink-0 transition-colors">
                                <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                            </span>
                            <div>
                                <div class="font-semibold">Import CSV Logger</div>
                                <div class="text-[10px] text-slate-400">Unggah file log sensor (.csv/.txt)</div>
                            </div>
                        </button>

                        <a href="{{ route('app.weather.aws.export', request()->only(['start_date', 'end_date'])) }}"
                           class="group w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-cyan-500/10 hover:text-cyan-700 dark:hover:text-cyan-300 hover:translate-x-1 transition-all duration-150">
                            <span class="w-7 h-7 rounded-lg bg-cyan-500/15 text-cyan-600 dark:text-cyan-400 group-hover:bg-cyan-500 group-hover:text-white flex items-center justify-center shrink-0 transition-colors">
                                <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            </span>
                            <div>
                                <div class="font-semibold">Export CSV</div>
                                <div class="text-[10px] text-slate-400">Unduh arsip pengamatan AWS</div>
                            </div>
                        </a>

                        <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>

                        <button type="button"
                                @click="toolsOpen = false; modalRestart = true"
                                class="group w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-xs font-medium text-amber-600 dark:text-amber-400 hover:bg-amber-500/15 hover:translate-x-1 transition-all duration-150 cursor-pointer">
                            <span class="w-7 h-7 rounded-lg bg-amber-500/15 text-amber-600 dark:text-amber-400 group-hover:bg-amber-500 group-hover:text-white flex items-center justify-center shrink-0 transition-colors">
                                <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            </span>
                            <div>
                                <div class="font-semibold">Restart Server AWS</div>
                                <div class="text-[10px] opacity-80">Mulai ulang layanan logger AWS</div>
                            </div>
                        </button>
                    </div>
                </div>

                <a href="{{ route('app.weather.aws.create') }}"
                   class="group inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-sky-500 via-blue-600 to-indigo-600 hover:from-sky-400 hover:via-blue-500 hover:to-indigo-500 px-4 py-2.5 text-xs font-semibold text-white shadow-md shadow-sky-500/30 hover:shadow-lg hover:shadow-indigo-500/35 hover:-translate-y-0.5 active:scale-95 transition-all duration-200">
                    <span class="text-sm font-bold leading-none transition-transform duration-200 group-hover:rotate-90">+</span>
                    <span>Input AWS</span>
                </a>
            </div>
        </div>
    </div>

    {{-- 4 Harmonized Colorful Telemetry KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- KPI 1: Observasi Terakhir (Sky/Blue Theme) --}}
        <div class="group relative overflow-hidden rounded-2xl border border-sky-200/80 dark:border-sky-900/50 bg-gradient-to-br from-white via-white to-sky-50/70 dark:from-slate-900 dark:via-slate-900 dark:to-sky-950/30 p-4 flex flex-col justify-between shadow-2xs hover:border-sky-400 dark:hover:border-sky-500/70 hover:-translate-y-1 hover:shadow-lg hover:shadow-sky-500/15 transition-all duration-200">
            <div class="h-1 w-full bg-gradient-to-r from-sky-400 to-blue-600 absolute top-0 left-0 opacity-80 group-hover:opacity-100 transition-opacity"></div>
            <div class="flex items-center justify-between gap-2 pt-0.5">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-sky-500/15 text-sky-600 dark:text-sky-400 group-hover:bg-sky-500 group-hover:text-white flex items-center justify-center transition-colors">
                        <svg width="13" height="13" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">Observasi Terakhir</span>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-500/20">
                    {{ $primaryDevice['age_minutes'] !== null ? $primaryDevice['age_minutes'] . 'm lalu' : 'NO DATA' }}
                </span>
            </div>
            <div class="my-2.5 flex items-baseline gap-1.5">
                <span class="text-2xl font-extrabold font-mono tracking-tight tabular-nums text-sky-600 dark:text-sky-400 group-hover:scale-105 origin-left transition-transform">
                    {{ $latestRecord?->data_timestamp?->copy()->timezone('UTC')->format('H:i') ?? '--:--' }}
                </span>
                <span class="text-xs font-mono text-slate-500 dark:text-slate-400">
                    UTC {{ $latestRecord ? '· ' . $latestRecord->data_timestamp->copy()->timezone('UTC')->format('d M') : '' }}
                </span>
            </div>
            <div class="pt-2 border-t border-sky-100 dark:border-slate-800/80 flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
                <span>Hari ini: <strong class="font-mono text-sky-700 dark:text-sky-300">{{ $counts['today'] }}</strong> rec</span>
                <span>Anomali 24j: <strong class="font-mono {{ $qcIssueCount > 0 ? 'text-amber-500' : 'text-emerald-500' }}">{{ $qcIssueCount }}</strong></span>
            </div>
        </div>

        {{-- KPI 2: Angin Permukaan (Teal/Emerald Theme) --}}
        <div class="group relative overflow-hidden rounded-2xl border border-teal-200/80 dark:border-teal-900/50 bg-gradient-to-br from-white via-white to-teal-50/70 dark:from-slate-900 dark:via-slate-900 dark:to-teal-950/30 p-4 flex flex-col justify-between shadow-2xs hover:border-teal-400 dark:hover:border-teal-500/70 hover:-translate-y-1 hover:shadow-lg hover:shadow-teal-500/15 transition-all duration-200">
            <div class="h-1 w-full bg-gradient-to-r from-teal-400 to-emerald-600 absolute top-0 left-0 opacity-80 group-hover:opacity-100 transition-opacity"></div>
            <div class="flex items-center justify-between gap-2 pt-0.5">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-teal-500/15 text-teal-600 dark:text-teal-400 group-hover:bg-teal-500 group-hover:text-white flex items-center justify-center transition-colors">
                        <svg width="13" height="13" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </span>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">Angin Permukaan</span>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-teal-500/15 text-teal-700 dark:text-teal-300 border border-teal-500/20">
                    {{ $latestRecord?->wind_dir_deg_dd !== null ? str_pad((string)$latestRecord->wind_dir_deg_dd, 3, '0', STR_PAD_LEFT) . '°' : '---°' }}
                </span>
            </div>
            <div class="my-2.5 flex items-baseline gap-2">
                <span class="text-2xl font-extrabold font-mono tracking-tight tabular-nums text-teal-600 dark:text-teal-400 group-hover:scale-105 origin-left transition-transform">
                    {{ $latestRecord?->wind_speed_ff !== null ? number_format($latestRecord->wind_speed_ff, 1) : '--.-' }}
                </span>
                <span class="text-xs font-mono text-slate-500 dark:text-slate-400">m/s</span>
                @if ($latestRecord?->wind_speed_kt !== null)
                    <span class="text-xs font-mono text-teal-700/80 dark:text-teal-300/80">({{ $latestRecord->wind_speed_kt }} kt)</span>
                @endif
            </div>
            <div class="pt-2 border-t border-teal-100 dark:border-slate-800/80 flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
                <span>Gust Maks</span>
                <span class="font-mono font-semibold text-rose-600 dark:text-rose-400">
                    {{ $latestRecord?->wind_speed_ff_maks !== null ? number_format($latestRecord->wind_speed_ff_maks, 1) . ' m/s' : '--.- m/s' }}
                </span>
            </div>
        </div>

        {{-- KPI 3: Suhu & Kelembapan (Amber/Orange Theme) --}}
        <div class="group relative overflow-hidden rounded-2xl border border-amber-200/80 dark:border-amber-900/50 bg-gradient-to-br from-white via-white to-amber-50/70 dark:from-slate-900 dark:via-slate-900 dark:to-amber-950/30 p-4 flex flex-col justify-between shadow-2xs hover:border-amber-400 dark:hover:border-amber-500/70 hover:-translate-y-1 hover:shadow-lg hover:shadow-amber-500/15 transition-all duration-200">
            <div class="h-1 w-full bg-gradient-to-r from-amber-400 to-orange-500 absolute top-0 left-0 opacity-80 group-hover:opacity-100 transition-opacity"></div>
            <div class="flex items-center justify-between gap-2 pt-0.5">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-amber-500/15 text-amber-600 dark:text-amber-400 group-hover:bg-amber-500 group-hover:text-white flex items-center justify-center transition-colors">
                        <svg width="13" height="13" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    </span>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">Suhu &amp; Kelembapan</span>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/20">
                    RH {{ $latestRecord?->relative_humidity_pc !== null ? $latestRecord->relative_humidity_pc . '%' : '--%' }}
                </span>
            </div>
            <div class="my-2.5 flex items-baseline gap-1.5">
                <span class="text-2xl font-extrabold font-mono tracking-tight tabular-nums text-amber-600 dark:text-amber-400 group-hover:scale-105 origin-left transition-transform">
                    {{ $latestRecord?->temp_drybulb_c_tttttt !== null ? number_format($latestRecord->temp_drybulb_c_tttttt, 1) : '--.-' }}
                </span>
                <span class="text-xs font-mono text-slate-500 dark:text-slate-400">°C</span>
            </div>
            <div class="pt-2 border-t border-amber-100 dark:border-slate-800/80 flex items-center justify-between text-[11px] font-mono text-slate-500 dark:text-slate-400">
                <span>Tw <strong class="text-sky-600 dark:text-sky-400">{{ $latestRecord?->temp_wetbulb_c !== null ? number_format($latestRecord->temp_wetbulb_c, 1) . '°C' : '--.-°C' }}</strong></span>
                <span>Td <strong class="text-emerald-600 dark:text-emerald-400">{{ $latestRecord?->temp_dewpoint_c_tdtdtd !== null ? number_format($latestRecord->temp_dewpoint_c_tdtdtd, 1) . '°C' : '--.-°C' }}</strong></span>
            </div>
        </div>

        {{-- KPI 4: Tekanan & Curah Hujan (Indigo/Cyan Theme) --}}
        <div class="group relative overflow-hidden rounded-2xl border border-indigo-200/80 dark:border-indigo-900/50 bg-gradient-to-br from-white via-white to-indigo-50/70 dark:from-slate-900 dark:via-slate-900 dark:to-indigo-950/30 p-4 flex flex-col justify-between shadow-2xs hover:border-indigo-400 dark:hover:border-indigo-500/70 hover:-translate-y-1 hover:shadow-lg hover:shadow-indigo-500/15 transition-all duration-200">
            <div class="h-1 w-full bg-gradient-to-r from-indigo-500 to-cyan-500 absolute top-0 left-0 opacity-80 group-hover:opacity-100 transition-opacity"></div>
            <div class="flex items-center justify-between gap-2 pt-0.5">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-indigo-500/15 text-indigo-600 dark:text-indigo-400 group-hover:bg-indigo-500 group-hover:text-white flex items-center justify-center transition-colors">
                        <svg width="13" height="13" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z"/></svg>
                    </span>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">Tekanan &amp; Hujan</span>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-cyan-500/15 text-cyan-700 dark:text-cyan-300 border border-cyan-500/20">
                    RR {{ number_format($todayRainTotal, 1) }} mm
                </span>
            </div>
            <div class="my-2.5 flex items-baseline gap-1.5">
                <span class="text-2xl font-extrabold font-mono tracking-tight tabular-nums text-indigo-600 dark:text-indigo-400 group-hover:scale-105 origin-left transition-transform">
                    {{ $latestRecord?->pressure_qff_mb_derived !== null ? number_format($latestRecord->pressure_qff_mb_derived, 1) : '----.-' }}
                </span>
                <span class="text-xs font-mono text-slate-500 dark:text-slate-400">mb QFF</span>
            </div>
            <div class="pt-2 border-t border-indigo-100 dark:border-slate-800/80 flex items-center justify-between text-[11px] font-mono text-slate-500 dark:text-slate-400">
                <span>QFE Stasiun</span>
                <span class="font-semibold text-purple-600 dark:text-purple-400">
                    {{ $latestRecord?->pressure_qfe_mb_derived !== null ? number_format($latestRecord->pressure_qfe_mb_derived, 1) . ' mb' : '----.- mb' }}
                </span>
            </div>
        </div>
    </div>

    {{-- Panel Grafik Tren Chart.js --}}
    @if ($hasChartData)
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 overflow-hidden shadow-2xs hover:border-sky-300/80 dark:hover:border-slate-700 transition-colors">
            <div class="px-4 sm:px-5 py-3 border-b border-slate-200/80 dark:border-slate-800/80 bg-gradient-to-r from-slate-50 via-sky-50/40 to-indigo-50/40 dark:from-slate-900 dark:via-sky-950/20 dark:to-indigo-950/20 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-gradient-to-tr from-sky-500 to-indigo-500 animate-pulse"></span>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-100">
                        Tren Parameter Sensor
                    </h2>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-sky-500/10 text-sky-600 dark:text-sky-400">
                        {{ count($chartPayload) }} titik
                    </span>
                </div>

                <div class="flex items-center gap-2">
                    <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-slate-100 dark:bg-slate-950 border border-slate-200/80 dark:border-slate-800">
                        @foreach (['1h' => '1J', '6h' => '6J', '24h' => '24J', '7d' => '7H'] as $rKey => $rLabel)
                            <a href="{{ route('app.weather.aws', array_merge(request()->except('page'), ['chart_range' => $rKey])) }}"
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
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
                    <div class="rounded-xl border border-amber-200/70 dark:border-amber-900/40 bg-gradient-to-b from-amber-50/40 to-white dark:from-amber-950/20 dark:to-slate-950/40 p-3 hover:border-amber-400 hover:shadow-md hover:shadow-amber-500/10 transition-all duration-200">
                        <div class="flex items-center gap-1.5 text-[11px] font-bold text-amber-700 dark:text-amber-300 mb-1.5">
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                            <span>Suhu Udara (TT / Tw / Td)</span>
                        </div>
                        <div class="h-40"><canvas id="chartAwsTemp"></canvas></div>
                    </div>

                    <div class="rounded-xl border border-indigo-200/70 dark:border-indigo-900/40 bg-gradient-to-b from-indigo-50/40 to-white dark:from-indigo-950/20 dark:to-slate-950/40 p-3 hover:border-indigo-400 hover:shadow-md hover:shadow-indigo-500/10 transition-all duration-200">
                        <div class="flex items-center gap-1.5 text-[11px] font-bold text-indigo-700 dark:text-indigo-300 mb-1.5">
                            <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                            <span>Tekanan Udara (QFF / QFE)</span>
                        </div>
                        <div class="h-40"><canvas id="chartAwsPress"></canvas></div>
                    </div>

                    <div class="rounded-xl border border-teal-200/70 dark:border-teal-900/40 bg-gradient-to-b from-teal-50/40 to-white dark:from-teal-950/20 dark:to-slate-950/40 p-3 hover:border-teal-400 hover:shadow-md hover:shadow-teal-500/10 transition-all duration-200">
                        <div class="flex items-center gap-1.5 text-[11px] font-bold text-teal-700 dark:text-teal-300 mb-1.5">
                            <span class="w-2 h-2 rounded-full bg-teal-500"></span>
                            <span>Kecepatan &amp; Gust Angin (m/s)</span>
                        </div>
                        <div class="h-40"><canvas id="chartAwsWind"></canvas></div>
                    </div>

                    <div class="rounded-xl border border-cyan-200/70 dark:border-cyan-900/40 bg-gradient-to-b from-cyan-50/40 to-white dark:from-cyan-950/20 dark:to-slate-950/40 p-3 hover:border-cyan-400 hover:shadow-md hover:shadow-cyan-500/10 transition-all duration-200">
                        <div class="flex items-center gap-1.5 text-[11px] font-bold text-cyan-700 dark:text-cyan-300 mb-1.5">
                            <span class="w-2 h-2 rounded-full bg-cyan-500"></span>
                            <span>Curah Hujan Interval (mm)</span>
                        </div>
                        <div class="h-40"><canvas id="chartAwsRain"></canvas></div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Unified Data Workbench Card --}}
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 overflow-hidden shadow-2xs">

        {{-- Single-Row Toolbar --}}
        <div class="px-4 py-3 border-b border-slate-200/80 dark:border-slate-800/80 bg-gradient-to-r from-slate-50/80 via-white to-sky-50/40 dark:from-slate-900 dark:via-slate-900 dark:to-sky-950/20 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2.5">
            {{-- Left: Period Tabs --}}
            @php
                $tabs = [
                    'all' => 'Semua',
                    'today' => 'Hari Ini',
                    'yesterday' => 'Kemarin',
                    '7days' => '7 Hari',
                    'month' => 'Bulan Ini',
                ];
            @endphp
            <div class="inline-flex flex-wrap items-center gap-1 p-1 rounded-xl bg-slate-100/90 dark:bg-slate-950/80 border border-slate-200/80 dark:border-slate-800 self-start">
                @foreach ($tabs as $tabKey => $tabLabel)
                    <a href="{{ route('app.weather.aws', array_merge(request()->except('page'), ['tab' => $tabKey])) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium whitespace-nowrap transition-all duration-150 {{ $filters['tab'] === $tabKey
                           ? 'bg-gradient-to-r from-sky-500 to-indigo-500 text-white font-semibold shadow-sm'
                           : 'text-slate-600 dark:text-slate-400 hover:bg-white dark:hover:bg-slate-800 hover:text-sky-600 dark:hover:text-sky-300 hover:shadow-2xs' }}">
                        <span>{{ $tabLabel }}</span>
                        <span class="px-1.5 py-0.2 rounded-md text-[10px] font-mono {{ $filters['tab'] === $tabKey ? 'bg-white/20 text-white font-bold' : 'bg-slate-200/70 dark:bg-slate-800 text-slate-600 dark:text-slate-400' }}">
                            {{ $counts[$tabKey] }}
                        </span>
                    </a>
                @endforeach
            </div>

            {{-- Right: Search + Interval Select + Filter + Kolom --}}
            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ route('app.weather.aws') }}" class="relative flex-1 sm:w-48">
                    <input type="hidden" name="tab" value="{{ $filters['tab'] }}">
                    <input type="hidden" name="interval" value="{{ $filters['interval'] }}">
                    <svg width="14" height="14" class="w-3.5 h-3.5 text-sky-500 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari waktu / device..."
                           class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950/60 pl-8 pr-3 py-1.5 text-xs text-slate-900 dark:text-white placeholder:text-slate-400 hover:border-sky-400 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 transition-all">
                </form>

                {{-- Compact Interval Dropdown --}}
                <select onchange="window.location.href = this.value"
                        aria-label="Filter Interval Waktu"
                        class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:border-sky-400 hover:bg-sky-50/50 dark:hover:bg-slate-700/80 focus:outline-none focus:border-sky-500 transition-all cursor-pointer">
                    @foreach (['all' => 'Interval: Semua', '10min' => 'Interval: 10 Menit', 'hourly' => 'Interval: Per Jam (:00)', 'main' => 'Interval: Jam Utama'] as $iKey => $iLabel)
                        <option value="{{ route('app.weather.aws', array_merge(request()->except('page'), ['interval' => $iKey])) }}"
                                @selected($filters['interval'] === $iKey)>
                            {{ $iLabel }}
                        </option>
                    @endforeach
                </select>

                <button type="button" @click="filterOpen = !filterOpen"
                        :class="filterOpen ? 'border-sky-500 bg-sky-500 text-white shadow-sm shadow-sky-500/25' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:border-sky-400 hover:bg-sky-50 dark:hover:bg-sky-950/40 hover:text-sky-600 dark:hover:text-sky-300'"
                        class="inline-flex items-center gap-1.5 rounded-xl border px-3 py-1.5 text-xs font-semibold transition-all duration-150 cursor-pointer">
                    <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    <span>Filter</span>
                    @if ($hasAdvancedFilter)
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-ping"></span>
                    @endif
                </button>

                <div class="relative" @click.outside="colsOpen = false">
                    <button type="button" @click="colsOpen = !colsOpen"
                            :class="colsOpen ? 'border-indigo-500 bg-indigo-500 text-white shadow-sm' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:border-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 hover:text-indigo-600 dark:hover:text-indigo-300'"
                            class="inline-flex items-center gap-1.5 rounded-xl border px-3 py-1.5 text-xs font-semibold transition-all duration-150 cursor-pointer">
                        <span>Kolom</span>
                    </button>

                    <div x-show="colsOpen" x-transition.origin.top.right x-cloak
                         class="absolute right-0 mt-2 w-52 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-2 shadow-xl z-30 space-y-1">
                        @foreach (['wind' => 'Angin (dd / FF / Gust)', 'temp' => 'Suhu & RH (TT/Tw/Td)', 'pressure' => 'Tekanan (QFE / QFF)', 'rain' => 'Curah Hujan', 'qc' => 'Status QC'] as $cKey => $cLabel)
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
             class="px-4 sm:px-5 py-3.5 bg-gradient-to-r from-sky-50/70 via-slate-50/80 to-indigo-50/70 dark:from-slate-950/70 dark:via-sky-950/20 dark:to-indigo-950/20 border-b border-slate-200/80 dark:border-slate-800/80">
            <form method="GET" action="{{ route('app.weather.aws') }}"
                  class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 items-end">
                <input type="hidden" name="tab" value="{{ $filters['tab'] }}">
                <input type="hidden" name="interval" value="{{ $filters['interval'] }}">

                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">Dari Tanggal (UTC)</label>
                    <input type="date" name="start_date" value="{{ $filters['start_date'] }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-1.5 text-xs text-slate-900 dark:text-white hover:border-sky-400 focus:border-sky-500 focus:outline-none transition-colors">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">Sampai Tanggal (UTC)</label>
                    <input type="date" name="end_date" value="{{ $filters['end_date'] }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-1.5 text-xs text-slate-900 dark:text-white hover:border-sky-400 focus:border-sky-500 focus:outline-none transition-colors">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">Perangkat (Device ID)</label>
                    <select name="device" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-1.5 text-xs text-slate-900 dark:text-white hover:border-sky-400 focus:border-sky-500 focus:outline-none transition-colors">
                        <option value="all">Semua Perangkat</option>
                        @foreach ($deviceStatuses as $dev)
                            <option value="{{ $dev['device_id'] }}" @selected($filters['device'] === $dev['device_id'])>{{ $dev['device_id'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">Evaluasi QC</label>
                    <select name="qc" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-1.5 text-xs text-slate-900 dark:text-white hover:border-sky-400 focus:border-sky-500 focus:outline-none transition-colors">
                        <option value="all" @selected($filters['qc'] === 'all')>Semua Data</option>
                        <option value="PASS" @selected($filters['qc'] === 'PASS')>Lolos QC (PASS)</option>
                        <option value="ANOMALY" @selected($filters['qc'] === 'ANOMALY')>Perlu Cek (Anomali)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">Baris / Halaman</label>
                    <select name="per_page" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-1.5 text-xs text-slate-900 dark:text-white hover:border-sky-400 focus:border-sky-500 focus:outline-none transition-colors">
                        @foreach ([12, 24, 48, 96] as $pp)
                            <option value="{{ $pp }}" @selected($filters['per_page'] === $pp)>{{ $pp }} baris</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit"
                            class="flex-1 rounded-xl bg-gradient-to-r from-sky-500 to-indigo-500 hover:from-sky-400 hover:to-indigo-400 px-4 py-1.5 text-xs font-semibold text-white shadow-sm hover:shadow-md hover:shadow-sky-500/25 hover:-translate-y-0.5 active:scale-95 transition-all cursor-pointer">
                        Terapkan
                    </button>
                    <a href="{{ route('app.weather.aws') }}"
                       class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:border-slate-400 transition-all">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        {{-- Bulk Action Bar --}}
        <div x-show="selectedIds.length > 0" x-transition x-cloak
             class="px-5 py-2.5 bg-gradient-to-r from-rose-500/15 to-orange-500/10 border-b border-rose-500/25 flex items-center justify-between gap-4">
            <span class="text-xs font-semibold text-rose-700 dark:text-rose-300">
                <strong x-text="selectedIds.length"></strong> rekaman AWS dipilih
            </span>
            <form method="POST" action="{{ route('app.weather.aws.bulk-destroy') }}"
                  onsubmit="return confirm('Hapus seluruh rekaman AWS yang dipilih?')">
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

        {{-- Table or Refined Empty State --}}
        @if ($records->isEmpty())
            <div class="px-6 py-16 text-center">
                <div class="max-w-md mx-auto space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-sky-500/20 to-indigo-500/20 text-sky-600 dark:text-sky-400 flex items-center justify-center mx-auto shadow-xs">
                        <svg width="22" height="22" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Belum Ada Rekaman Data AWS</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">
                            Belum ada data pada rentang filter ini. Anda dapat menarik data terbaru dari jembatan AWOS, mengunggah file CSV logger, atau melakukan input manual.
                        </p>
                    </div>
                    <div class="pt-1 flex flex-wrap items-center justify-center gap-2">
                        <button type="button"
                                @click="postAction('{{ route('app.weather.aws.sync-bridge') }}').then(r => { if (r) setTimeout(() => location.reload(), 900); })"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-sky-500 to-indigo-500 hover:from-sky-400 hover:to-indigo-400 px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all cursor-pointer">
                            <span>Sync dari AWOS</span>
                        </button>
                        <button type="button" @click="modalCsv = true"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-300 dark:border-emerald-800 bg-emerald-50/70 dark:bg-emerald-950/30 hover:bg-emerald-500 hover:text-white hover:border-emerald-500 px-3.5 py-2 text-xs font-semibold text-emerald-700 dark:text-emerald-300 transition-all cursor-pointer">
                            <span>Import CSV</span>
                        </button>
                        <a href="{{ route('app.weather.aws.create') }}"
                           class="inline-flex items-center gap-1.5 rounded-xl border border-sky-300 dark:border-sky-800 bg-sky-50/70 dark:bg-sky-950/30 hover:bg-sky-500 hover:text-white hover:border-sky-500 px-3.5 py-2 text-xs font-semibold text-sky-700 dark:text-sky-300 transition-all">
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
                            <th x-show="cols.wind" class="px-3 py-3 text-center whitespace-nowrap text-teal-700 dark:text-teal-300">Angin (dd / FF / Gust)</th>
                            <th x-show="cols.temp" class="px-3 py-3 text-center whitespace-nowrap text-amber-700 dark:text-amber-300">Suhu (TT / Tw / Td)</th>
                            <th x-show="cols.temp" class="px-3 py-3 text-center whitespace-nowrap text-emerald-700 dark:text-emerald-300">RH</th>
                            <th x-show="cols.pressure" class="px-3 py-3 text-center whitespace-nowrap text-indigo-700 dark:text-indigo-300">Tekanan (QFE / QFF)</th>
                            <th x-show="cols.rain" class="px-3 py-3 text-center whitespace-nowrap text-cyan-700 dark:text-cyan-300">Hujan</th>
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
                            @endphp
                            <tr class="group hover:bg-gradient-to-r hover:from-sky-500/10 hover:via-indigo-500/5 hover:to-transparent dark:hover:from-sky-500/15 dark:hover:via-indigo-500/10 dark:hover:to-transparent transition-all duration-150">
                                <td class="px-4 py-2.5 border-l-2 border-transparent group-hover:border-sky-500 transition-colors">
                                    <input type="checkbox" value="{{ $row->id }}" x-model="selectedIds"
                                           class="rounded border-slate-300 dark:border-slate-700 text-sky-500 cursor-pointer">
                                </td>

                                <td class="px-3 py-2.5 whitespace-nowrap">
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

                                <td class="px-3 py-2.5 whitespace-nowrap font-mono text-[11px]">
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800/90 text-slate-600 dark:text-slate-300 group-hover:bg-sky-500/10 group-hover:text-sky-700 dark:group-hover:text-sky-300 transition-colors">
                                        {{ $row->device_id ?: 'AWS-96001' }}
                                    </span>
                                </td>

                                <td x-show="cols.wind" class="px-3 py-2.5 text-center font-mono whitespace-nowrap">
                                    <div>
                                        <span class="text-slate-600 dark:text-slate-300">{{ $row->wind_dir_deg_dd !== null ? str_pad((string)$row->wind_dir_deg_dd, 3, '0', STR_PAD_LEFT) . '°' : '-' }}</span>
                                        <span class="text-slate-300 dark:text-slate-600">/</span>
                                        <span class="font-bold text-teal-600 dark:text-teal-400">{{ $row->wind_speed_ff !== null ? number_format($row->wind_speed_ff, 1) . ' m/s' : '-' }}</span>
                                        @if ($row->wind_speed_ff_maks !== null)
                                            <span class="text-rose-500/80 dark:text-rose-400/80 text-[11px]">(G {{ number_format($row->wind_speed_ff_maks, 1) }})</span>
                                        @endif
                                    </div>
                                    @if ($row->wind_speed_kt !== null)
                                        <div class="text-[10px] text-slate-400">{{ $row->wind_speed_kt }} kt</div>
                                    @endif
                                </td>

                                <td x-show="cols.temp" class="px-3 py-2.5 text-center font-mono whitespace-nowrap">
                                    <span class="font-bold text-amber-600 dark:text-amber-400">{{ $row->temp_drybulb_c_tttttt !== null ? number_format($row->temp_drybulb_c_tttttt, 1) : '-' }}</span>
                                    <span class="text-slate-300 dark:text-slate-600">/</span>
                                    <span class="text-sky-600 dark:text-sky-400">{{ $row->temp_wetbulb_c !== null ? number_format($row->temp_wetbulb_c, 1) : '-' }}</span>
                                    <span class="text-slate-300 dark:text-slate-600">/</span>
                                    <span class="font-semibold text-emerald-600 dark:text-emerald-400">{{ $row->temp_dewpoint_c_tdtdtd !== null ? number_format($row->temp_dewpoint_c_tdtdtd, 1) : '-' }}</span>
                                </td>

                                <td x-show="cols.temp" class="px-3 py-2.5 text-center font-mono whitespace-nowrap">
                                    @if ($row->relative_humidity_pc !== null)
                                        <span class="px-2 py-0.5 rounded-md bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 font-semibold">
                                            {{ $row->relative_humidity_pc }}%
                                        </span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>

                                <td x-show="cols.pressure" class="px-3 py-2.5 text-center font-mono whitespace-nowrap">
                                    <div class="text-purple-600/90 dark:text-purple-300/90 text-[11px]">{{ $row->pressure_qfe_mb_derived !== null ? number_format($row->pressure_qfe_mb_derived, 1) : '-' }}</div>
                                    <div class="text-[11px] font-bold text-indigo-600 dark:text-indigo-400">
                                        {{ $row->pressure_qff_mb_derived !== null ? number_format($row->pressure_qff_mb_derived, 1) : '-' }}
                                    </div>
                                </td>

                                <td x-show="cols.rain" class="px-3 py-2.5 text-center font-mono whitespace-nowrap">
                                    @if ($row->rainfall_last_mm !== null)
                                        <span class="{{ $row->rainfall_last_mm > 0 ? 'px-2 py-0.5 rounded-md bg-cyan-500/15 font-bold text-cyan-700 dark:text-cyan-300' : 'text-slate-500' }}">
                                            {{ number_format($row->rainfall_last_mm, 2) }} mm
                                        </span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>

                                <td x-show="cols.qc" class="px-3 py-2.5 text-center whitespace-nowrap">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold {{ $qcBadge }}">
                                        {{ $qcData['status'] }}
                                    </span>
                                </td>

                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <button type="button" @click="toggleDetail({{ $row->id }})"
                                                :class="expandedRowId === {{ $row->id }} ? 'bg-indigo-500 text-white border-indigo-500 shadow-sm' : 'bg-indigo-500/10 text-indigo-600 dark:text-indigo-300 border-indigo-500/20 hover:bg-indigo-500 hover:text-white hover:border-indigo-500 hover:shadow-md hover:shadow-indigo-500/25 hover:-translate-y-0.5'"
                                                class="px-2.5 py-1 rounded-lg border text-[11px] font-semibold active:scale-95 transition-all duration-150 cursor-pointer">
                                            Detail
                                        </button>

                                        <a href="{{ route('app.weather.aws.edit', $row) }}"
                                           class="px-2.5 py-1 rounded-lg border border-amber-500/20 bg-amber-500/10 text-amber-700 dark:text-amber-300 hover:bg-amber-500 hover:text-white hover:border-amber-500 hover:shadow-md hover:shadow-amber-500/25 hover:-translate-y-0.5 active:scale-95 text-[11px] font-semibold transition-all duration-150">
                                            Edit
                                        </a>

                                        <form method="POST" action="{{ route('app.weather.aws.destroy', $row) }}"
                                              onsubmit="return confirm('Hapus rekaman AWS ini?')" class="inline">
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
                                        <div class="rounded-xl border border-sky-200/70 dark:border-sky-900/40 bg-white/80 dark:bg-slate-900/80 p-3">
                                            <div class="text-[10px] font-bold uppercase tracking-wider text-sky-600 dark:text-sky-400 mb-1.5">Audit Waktu &amp; Ingest</div>
                                            <div class="font-mono text-[11px] text-slate-600 dark:text-slate-300 space-y-0.5">
                                                <div>Device ID: <strong class="text-slate-900 dark:text-white">{{ $row->device_id ?? 'AWS-96001' }}</strong></div>
                                                <div>Tersimpan: {{ $row->created_at?->format('Y-m-d H:i:s') ?? '-' }} UTC</div>
                                                <div>Latensi Ingest: <strong class="text-sky-600 dark:text-sky-400">{{ $row->ingestion_lag_seconds !== null ? $row->ingestion_lag_seconds . ' detik' : '-' }}</strong></div>
                                            </div>
                                        </div>

                                        <div class="rounded-xl border border-teal-200/70 dark:border-teal-900/40 bg-white/80 dark:bg-slate-900/80 p-3">
                                            <div class="text-[10px] font-bold uppercase tracking-wider text-teal-600 dark:text-teal-400 mb-1.5">Ekstrem Suhu &amp; Konversi Angin</div>
                                            <div class="font-mono text-[11px] text-slate-600 dark:text-slate-300 space-y-0.5">
                                                <div>TX / TN: <strong class="text-amber-600 dark:text-amber-400">{{ $row->temp_min_c_txtxtx !== null ? $row->temp_min_c_txtxtx . '°C' : '-' }}</strong> / <strong class="text-sky-600 dark:text-sky-400">{{ $row->temp_max_c_tntntn !== null ? $row->temp_max_c_tntntn . '°C' : '-' }}</strong></div>
                                                <div>Angin (Knot): <strong class="text-teal-600 dark:text-teal-400">{{ $row->wind_speed_kt !== null ? $row->wind_speed_kt . ' kt' : '-' }}</strong></div>
                                                <div>Gust (Knot): <strong class="text-rose-600 dark:text-rose-400">{{ $row->wind_gust_kt !== null ? $row->wind_gust_kt . ' kt' : '-' }}</strong></div>
                                            </div>
                                        </div>

                                        <div class="rounded-xl border border-emerald-200/70 dark:border-emerald-900/40 bg-white/80 dark:bg-slate-900/80 p-3">
                                            <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400 mb-1.5">Evaluasi Quality Control</div>
                                            @if (!empty($qcData['flags']))
                                                <ul class="space-y-1 text-[11px] text-amber-600 dark:text-amber-300">
                                                    @foreach ($qcData['flags'] as $flag)
                                                        <li>• [{{ $flag['level'] }}] {{ $flag['message'] }}</li>
                                                    @endforeach
                                                </ul>
                                            @else
                                                <div class="text-[11px] text-emerald-600 dark:text-emerald-400 font-semibold">
                                                    ✓ Seluruh parameter lolos pemeriksaan kewajaran.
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

    {{-- Modal Isi Excel Sinoptik dari AWS --}}
    <div x-show="modalExcel.open" x-transition.opacity x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-xs">
        <div @click.outside="modalExcel.open = false"
             class="relative overflow-hidden w-full max-w-md rounded-2xl border border-indigo-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 shadow-2xl space-y-4">
            <div class="h-1 w-full bg-gradient-to-r from-sky-500 to-indigo-600 absolute top-0 left-0"></div>
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Isi Excel Sinoptik dari Data AWS</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Sistem mengambil rekaman AWS pada jam <strong>H-1</strong> menit ke-<strong>50</strong> (default) dan menjumlahkan curah hujan 3 jam otomatis bila jam sinoptik kelipatan 3 UTC.
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                <div class="sm:col-span-7">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Jam Sinoptik UTC (YYYYMMDDHH)</label>
                    <input type="text" x-model="modalExcel.timestamp" maxlength="10" placeholder="2026111706"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 font-mono text-sm text-slate-900 dark:text-white hover:border-indigo-400 focus:border-indigo-500 focus:outline-none transition-colors">
                </div>
                <div class="sm:col-span-5">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Menit AWS</label>
                    <div class="flex items-center rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 p-1 hover:border-indigo-400 transition-colors">
                        <button type="button" @click="stepExcelMinute(-1)"
                                class="w-7 h-7 rounded-lg bg-indigo-500/15 hover:bg-indigo-500 hover:text-white text-indigo-600 dark:text-indigo-300 font-bold text-sm flex items-center justify-center hover:scale-105 active:scale-95 transition-all cursor-pointer shrink-0">−</button>
                        <input type="number" x-model="modalExcel.minute" min="0" max="59"
                               class="w-full min-w-0 bg-transparent px-1.5 py-0.5 text-center font-mono text-sm text-slate-900 dark:text-white focus:outline-none">
                        <button type="button" @click="stepExcelMinute(1)"
                                class="w-7 h-7 rounded-lg bg-indigo-500/15 hover:bg-indigo-500 hover:text-white text-indigo-600 dark:text-indigo-300 font-bold text-sm flex items-center justify-center hover:scale-105 active:scale-95 transition-all cursor-pointer shrink-0">+</button>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="modalExcel.open = false"
                        class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700 transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="button" :disabled="busy"
                        @click="postAction('{{ route('app.weather.aws.send-excel') }}', { timestamp: modalExcel.timestamp, minute: modalExcel.minute }).then(r => { if (r) modalExcel.open = false; })"
                        class="px-4 py-2 rounded-xl text-xs font-semibold bg-gradient-to-r from-sky-500 to-indigo-600 hover:from-sky-400 hover:to-indigo-500 text-white shadow-sm hover:shadow-md hover:shadow-indigo-500/25 disabled:opacity-50 transition-all cursor-pointer">
                    <span x-text="busy ? 'Mengirim...' : 'Kirim ke Excel'"></span>
                </button>
            </div>
        </div>
    </div>

    {{-- Modal Import CSV Logger --}}
    <div x-show="modalCsv" x-transition.opacity x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-xs">
        <form @click.outside="modalCsv = false" method="POST" action="{{ route('app.weather.aws.import-csv') }}" enctype="multipart/form-data"
              class="relative overflow-hidden w-full max-w-md rounded-2xl border border-emerald-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 shadow-2xl space-y-4">
            @csrf
            <div class="h-1 w-full bg-gradient-to-r from-teal-400 to-emerald-600 absolute top-0 left-0"></div>
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Import Data Logger AWS (CSV)</h3>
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

    {{-- Modal Konfirmasi Restart Server AWS --}}
    <div x-show="modalRestart" x-transition.opacity x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-xs">
        <div @click.outside="modalRestart = false"
             class="relative overflow-hidden w-full max-w-md rounded-2xl border border-amber-500/30 bg-white dark:bg-slate-900 p-6 shadow-2xl space-y-4">
            <div class="h-1 w-full bg-gradient-to-r from-amber-500 to-orange-600 absolute top-0 left-0"></div>
            <h3 class="text-base font-bold text-amber-600 dark:text-amber-400">Konfirmasi Restart Server AWS</h3>
            <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                Layanan akuisisi data AWS pada server stasiun akan dimulai ulang. Proses ingest data dapat terhenti sementara selama beberapa detik.
            </p>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="modalRestart = false"
                        class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700 transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="button" :disabled="busy"
                        @click="postAction('{{ route('app.weather.aws.restart-server') }}').then(() => modalRestart = false)"
                        class="px-4 py-2 rounded-xl text-xs font-semibold bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-400 hover:to-orange-500 text-white shadow-sm hover:shadow-md hover:shadow-amber-500/25 disabled:opacity-50 transition-all cursor-pointer">
                    Ya, Restart Server
                </button>
            </div>
        </div>
    </div>
</div>
@endsection