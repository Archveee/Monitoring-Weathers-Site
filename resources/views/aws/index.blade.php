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
            'pill' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/25',
        ],
        'DELAYED' => [
            'dot' => 'bg-amber-500',
            'pill' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/25',
        ],
        default => [
            'dot' => 'bg-rose-500',
            'pill' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/25',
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
                                { label: 'TT', data: config.chartData.map(d => d.tt), borderColor: '#f59e0b', backgroundColor: 'rgba(245,158,11,0.08)', tension: 0.3, pointRadius: 1.5, borderWidth: 2 },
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
                                { label: 'QFF', data: config.chartData.map(d => d.qff), borderColor: '#0ea5e9', backgroundColor: 'rgba(14,165,233,0.08)', tension: 0.3, pointRadius: 1.5, borderWidth: 2 },
                                { label: 'QFE', data: config.chartData.map(d => d.qfe), borderColor: '#818cf8', tension: 0.3, pointRadius: 0, borderWidth: 1.5 }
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
                                { label: 'FF', data: config.chartData.map(d => d.ff_ms), borderColor: '#06b6d4', backgroundColor: 'rgba(6,182,212,0.12)', fill: true, tension: 0.3, pointRadius: 1.5, borderWidth: 2 },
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
                                { label: 'Hujan (mm)', data: config.chartData.map(d => d.rain), backgroundColor: 'rgba(56, 189, 248, 0.75)', borderRadius: 4 }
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

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                    Data Pengamatan AWS
                </h1>
                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-mono font-semibold bg-sky-500/10 text-sky-600 dark:text-sky-400 border border-sky-500/20">
                    WMO {{ $station['wmo_id'] }} · {{ $station['elevation'] }}m
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-mono font-semibold border {{ $statusBadge['pill'] }}">
                    <span class="w-1.5 h-1.5 rounded-full {{ $statusBadge['dot'] }}"></span>
                    <span>{{ $primaryDevice['device_id'] }} · {{ $primaryDevice['status'] }}</span>
                </span>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                Telemetri Automatic Weather Station, evaluasi Quality Control, dan sinkronisasi Excel Sinoptik
            </p>
        </div>

        <div class="flex items-center gap-2 self-start sm:self-auto">
            {{-- Dropdown Operasional & Alat --}}
            <div class="relative" @click.outside="toolsOpen = false">
                <button type="button" @click="toolsOpen = !toolsOpen"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:bg-slate-800/60 dark:hover:bg-slate-800 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 transition cursor-pointer">
                    <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>Alat &amp; Sinkronisasi</span>
                    <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-400 transition-transform" :class="toolsOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>

                <div x-show="toolsOpen" x-transition.origin.top.right style="display: none;"
                     class="absolute right-0 mt-2 w-64 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-1.5 shadow-xl z-30">
                    <button type="button"
                            @click="toolsOpen = false; postAction('{{ route('app.weather.aws.sync-bridge') }}').then(r => { if (r) setTimeout(() => location.reload(), 900); })"
                            class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                        <svg width="15" height="15" class="w-4 h-4 text-sky-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                        <div>
                            <div class="font-semibold">Sync Bridge AWOS &rarr; AWS</div>
                            <div class="text-[10px] text-slate-400">Tarik 60 rekaman terbaru dari AWOS</div>
                        </div>
                    </button>

                    <button type="button"
                            @click="toolsOpen = false; modalExcel.open = true"
                            class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                        <svg width="15" height="15" class="w-4 h-4 text-indigo-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <div>
                            <div class="font-semibold">Isi Excel Sinoptik dari AWS</div>
                            <div class="text-[10px] text-slate-400">Kirim jam H-1 menit 50 + hujan 3j</div>
                        </div>
                    </button>

                    <button type="button"
                            @click="toolsOpen = false; modalCsv = true"
                            class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                        <svg width="15" height="15" class="w-4 h-4 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        <div>
                            <div class="font-semibold">Import CSV Logger</div>
                            <div class="text-[10px] text-slate-400">Unggah file log sensor (.csv/.txt)</div>
                        </div>
                    </button>

                    <a href="{{ route('app.weather.aws.export', request()->only(['start_date', 'end_date'])) }}"
                       class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                        <svg width="15" height="15" class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <div>
                            <div class="font-semibold">Export CSV</div>
                            <div class="text-[10px] text-slate-400">Unduh arsip pengamatan AWS</div>
                        </div>
                    </a>

                    <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>

                    <button type="button"
                            @click="toolsOpen = false; modalRestart = true"
                            class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-xs font-medium text-amber-600 dark:text-amber-400 hover:bg-amber-500/10 transition cursor-pointer">
                        <svg width="15" height="15" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <div>
                            <div class="font-semibold">Restart Server AWS</div>
                            <div class="text-[10px] opacity-80">Mulai ulang layanan logger AWS</div>
                        </div>
                    </button>
                </div>
            </div>

            <a href="{{ route('app.weather.aws.create') }}"
               class="inline-flex items-center gap-1.5 rounded-xl bg-sky-500 hover:bg-sky-400 px-4 py-2 text-xs font-semibold text-white shadow-sm shadow-sky-500/20 transition">
                <svg width="14" height="14" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.25" d="M12 4v16m8-8H4"/></svg>
                <span>Input AWS</span>
            </a>
        </div>
    </div>

    {{-- 4 Harmonized Telemetry KPI Cards --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.875rem;">
        {{-- KPI 1: Observasi Terakhir --}}
        <div class="rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900/75 p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Observasi Terakhir</span>
                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400">
                    {{ $primaryDevice['age_minutes'] !== null ? $primaryDevice['age_minutes'] . 'm lalu' : 'NO DATA' }}
                </span>
            </div>
            <div class="my-2.5 flex items-baseline gap-1.5">
                <span class="text-2xl font-bold font-mono tracking-tight tabular-nums text-slate-900 dark:text-white">
                    {{ $latestRecord?->data_timestamp?->copy()->timezone('UTC')->format('H:i') ?? '--:--' }}
                </span>
                <span class="text-xs font-mono text-slate-400">
                    UTC {{ $latestRecord ? '· ' . $latestRecord->data_timestamp->copy()->timezone('UTC')->format('d M') : '' }}
                </span>
            </div>
            <div class="pt-2 border-t border-slate-100 dark:border-slate-800/80 flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
                <span>Hari ini: <strong class="font-mono text-slate-700 dark:text-slate-200">{{ $counts['today'] }}</strong> rec</span>
                <span>Anomali 24j: <strong class="font-mono {{ $qcIssueCount > 0 ? 'text-amber-500' : 'text-emerald-500' }}">{{ $qcIssueCount }}</strong></span>
            </div>
        </div>

        {{-- KPI 2: Angin Permukaan --}}
        <div class="rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900/75 p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Angin Permukaan</span>
                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono bg-sky-500/10 text-sky-600 dark:text-sky-400">
                    {{ $latestRecord?->wind_dir_deg_dd !== null ? str_pad((string)$latestRecord->wind_dir_deg_dd, 3, '0', STR_PAD_LEFT) . '°' : '---°' }}
                </span>
            </div>
            <div class="my-2.5 flex items-baseline gap-2">
                <span class="text-2xl font-bold font-mono tracking-tight tabular-nums text-sky-600 dark:text-sky-400">
                    {{ $latestRecord?->wind_speed_ff !== null ? number_format($latestRecord->wind_speed_ff, 1) : '--.-' }}
                </span>
                <span class="text-xs font-mono text-slate-400">m/s</span>
                @if ($latestRecord?->wind_speed_kt !== null)
                    <span class="text-xs font-mono text-slate-500 dark:text-slate-400">({{ $latestRecord->wind_speed_kt }} kt)</span>
                @endif
            </div>
            <div class="pt-2 border-t border-slate-100 dark:border-slate-800/80 flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
                <span>Gust Maks</span>
                <span class="font-mono text-slate-700 dark:text-slate-300">
                    {{ $latestRecord?->wind_speed_ff_maks !== null ? number_format($latestRecord->wind_speed_ff_maks, 1) . ' m/s' : '--.- m/s' }}
                </span>
            </div>
        </div>

        {{-- KPI 3: Suhu & Kelembapan --}}
        <div class="rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900/75 p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Suhu &amp; Kelembapan</span>
                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                    RH {{ $latestRecord?->relative_humidity_pc !== null ? $latestRecord->relative_humidity_pc . '%' : '--%' }}
                </span>
            </div>
            <div class="my-2.5 flex items-baseline gap-1.5">
                <span class="text-2xl font-bold font-mono tracking-tight tabular-nums text-amber-600 dark:text-amber-400">
                    {{ $latestRecord?->temp_drybulb_c_tttttt !== null ? number_format($latestRecord->temp_drybulb_c_tttttt, 1) : '--.-' }}
                </span>
                <span class="text-xs font-mono text-slate-400">°C</span>
            </div>
            <div class="pt-2 border-t border-slate-100 dark:border-slate-800/80 flex items-center justify-between text-[11px] font-mono text-slate-500 dark:text-slate-400">
                <span>Tw {{ $latestRecord?->temp_wetbulb_c !== null ? number_format($latestRecord->temp_wetbulb_c, 1) . '°C' : '--.-°C' }}</span>
                <span>Td {{ $latestRecord?->temp_dewpoint_c_tdtdtd !== null ? number_format($latestRecord->temp_dewpoint_c_tdtdtd, 1) . '°C' : '--.-°C' }}</span>
            </div>
        </div>

        {{-- KPI 4: Tekanan & Curah Hujan --}}
        <div class="rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900/75 p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Tekanan &amp; Hujan</span>
                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono bg-sky-500/10 text-sky-600 dark:text-sky-400">
                    RR {{ number_format($todayRainTotal, 1) }} mm
                </span>
            </div>
            <div class="my-2.5 flex items-baseline gap-1.5">
                <span class="text-2xl font-bold font-mono tracking-tight tabular-nums text-slate-900 dark:text-white">
                    {{ $latestRecord?->pressure_qff_mb_derived !== null ? number_format($latestRecord->pressure_qff_mb_derived, 1) : '----.-' }}
                </span>
                <span class="text-xs font-mono text-slate-400">mb QFF</span>
            </div>
            <div class="pt-2 border-t border-slate-100 dark:border-slate-800/80 flex items-center justify-between text-[11px] font-mono text-slate-500 dark:text-slate-400">
                <span>QFE Stasiun</span>
                <span class="text-slate-700 dark:text-slate-300">
                    {{ $latestRecord?->pressure_qfe_mb_derived !== null ? number_format($latestRecord->pressure_qfe_mb_derived, 1) . ' mb' : '----.- mb' }}
                </span>
            </div>
        </div>
    </div>

    {{-- Panel Grafik Tren Chart.js (Hanya ditampilkan saat data tersedia agar halaman tetap bersih) --}}
    @if ($hasChartData)
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/85 overflow-hidden">
            <div class="px-4 sm:px-5 py-2.5 border-b border-slate-200/80 dark:border-slate-800/80 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                        Tren Parameter Sensor
                    </h2>
                    <span class="text-[11px] font-mono text-slate-400">({{ count($chartPayload) }} titik)</span>
                </div>

                <div class="flex items-center gap-2">
                    <div class="inline-flex items-center gap-0.5 p-0.5 rounded-lg bg-slate-100 dark:bg-slate-950 border border-slate-200/70 dark:border-slate-800">
                        @foreach (['1h' => '1J', '6h' => '6J', '24h' => '24J', '7d' => '7H'] as $rKey => $rLabel)
                            <a href="{{ route('app.weather.aws', array_merge(request()->except('page'), ['chart_range' => $rKey])) }}"
                               class="px-2 py-1 rounded-md text-[11px] font-mono font-semibold transition {{ $filters['chart_range'] === $rKey
                                   ? 'bg-white dark:bg-slate-800 text-sky-600 dark:text-sky-400 shadow-2xs'
                                   : 'text-slate-500 hover:text-slate-800 dark:text-slate-400' }}">
                                {{ $rLabel }}
                            </a>
                        @endforeach
                    </div>

                    <button type="button" @click="toggleCharts()"
                            class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 text-[11px] font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:bg-slate-800/60 dark:hover:bg-slate-800 transition cursor-pointer"
                            x-text="chartsOpen ? 'Tutup Grafik' : 'Buka Grafik'"></button>
                </div>
            </div>

            <div x-show="chartsOpen" x-transition class="p-4 sm:p-5">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem;">
                    <div class="rounded-xl border border-slate-100 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-950/40 p-3">
                        <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Suhu Udara (TT / Tw / Td)</div>
                        <div class="h-40"><canvas id="chartAwsTemp"></canvas></div>
                    </div>

                    <div class="rounded-xl border border-slate-100 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-950/40 p-3">
                        <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Tekanan Udara (QFF / QFE)</div>
                        <div class="h-40"><canvas id="chartAwsPress"></canvas></div>
                    </div>

                    <div class="rounded-xl border border-slate-100 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-950/40 p-3">
                        <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Kecepatan &amp; Gust Angin (m/s)</div>
                        <div class="h-40"><canvas id="chartAwsWind"></canvas></div>
                    </div>

                    <div class="rounded-xl border border-slate-100 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-950/40 p-3">
                        <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Curah Hujan Interval (mm)</div>
                        <div class="h-40"><canvas id="chartAwsRain"></canvas></div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Unified Data Workbench Card --}}
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 overflow-hidden">

        {{-- Single-Row Toolbar --}}
        <div class="px-4 py-3 border-b border-slate-200/80 dark:border-slate-800/80 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2.5">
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
            <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-slate-100 dark:bg-slate-950/80 border border-slate-200/70 dark:border-slate-800 self-start">
                @foreach ($tabs as $tabKey => $tabLabel)
                    <a href="{{ route('app.weather.aws', array_merge(request()->except('page'), ['tab' => $tabKey])) }}"
                       class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium whitespace-nowrap transition {{ $filters['tab'] === $tabKey
                           ? 'bg-white dark:bg-slate-800 text-slate-900 dark:text-white font-semibold shadow-2xs'
                           : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200' }}">
                        <span>{{ $tabLabel }}</span>
                        <span class="text-[10px] font-mono {{ $filters['tab'] === $tabKey ? 'text-sky-600 dark:text-sky-400 font-bold' : 'text-slate-400' }}">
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
                    <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari waktu / device..."
                           class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950/60 pl-8 pr-3 py-1.5 text-xs text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-hidden focus:border-sky-500">
                </form>

                {{-- Compact Interval Dropdown --}}
                <select onchange="window.location.href = this.value"
                        aria-label="Filter Interval Waktu"
                        class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200 focus:outline-hidden focus:border-sky-500 cursor-pointer">
                    @foreach (['all' => 'Interval: Semua', '10min' => 'Interval: 10 Menit', 'hourly' => 'Interval: Per Jam (:00)', 'main' => 'Interval: Jam Utama'] as $iKey => $iLabel)
                        <option value="{{ route('app.weather.aws', array_merge(request()->except('page'), ['interval' => $iKey])) }}"
                                @selected($filters['interval'] === $iKey)>
                            {{ $iLabel }}
                        </option>
                    @endforeach
                </select>

                <button type="button" @click="filterOpen = !filterOpen"
                        :class="filterOpen ? 'border-sky-500/40 bg-sky-500/10 text-sky-600 dark:text-sky-400' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300'"
                        class="inline-flex items-center gap-1.5 rounded-xl border px-3 py-1.5 text-xs font-semibold transition cursor-pointer">
                    <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    <span>Filter</span>
                    @if ($hasAdvancedFilter)
                        <span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span>
                    @endif
                </button>

                <div class="relative" @click.outside="colsOpen = false">
                    <button type="button" @click="colsOpen = !colsOpen"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 transition cursor-pointer">
                        <span>Kolom</span>
                    </button>

                    <div x-show="colsOpen" x-transition.origin.top.right style="display: none;"
                         class="absolute right-0 mt-2 w-48 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-2 shadow-xl z-30 space-y-1">
                        @foreach (['wind' => 'Angin (dd / FF / Gust)', 'temp' => 'Suhu & RH (TT/Tw/Td)', 'pressure' => 'Tekanan (QFE / QFF)', 'rain' => 'Curah Hujan', 'qc' => 'Status QC'] as $cKey => $cLabel)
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
             class="px-4 sm:px-5 py-3.5 bg-slate-50/70 dark:bg-slate-950/50 border-b border-slate-200/80 dark:border-slate-800/80">
            <form method="GET" action="{{ route('app.weather.aws') }}"
                  style="display: grid; grid-template-columns: repeat(auto-fit, minmax(155px, 1fr)); gap: 0.75rem; align-items: end;">
                <input type="hidden" name="tab" value="{{ $filters['tab'] }}">
                <input type="hidden" name="interval" value="{{ $filters['interval'] }}">

                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Dari Tanggal (UTC)</label>
                    <input type="date" name="start_date" value="{{ $filters['start_date'] }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-1.5 text-xs text-slate-900 dark:text-white">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Sampai Tanggal (UTC)</label>
                    <input type="date" name="end_date" value="{{ $filters['end_date'] }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-1.5 text-xs text-slate-900 dark:text-white">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Perangkat (Device ID)</label>
                    <select name="device" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-1.5 text-xs text-slate-900 dark:text-white">
                        <option value="all">Semua Perangkat</option>
                        @foreach ($deviceStatuses as $dev)
                            <option value="{{ $dev['device_id'] }}" @selected($filters['device'] === $dev['device_id'])>{{ $dev['device_id'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Evaluasi QC</label>
                    <select name="qc" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-1.5 text-xs text-slate-900 dark:text-white">
                        <option value="all" @selected($filters['qc'] === 'all')>Semua Data</option>
                        <option value="PASS" @selected($filters['qc'] === 'PASS')>Lolos QC (PASS)</option>
                        <option value="ANOMALY" @selected($filters['qc'] === 'ANOMALY')>Perlu Cek (Anomali)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Baris / Halaman</label>
                    <select name="per_page" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-1.5 text-xs text-slate-900 dark:text-white">
                        @foreach ([12, 24, 48, 96] as $pp)
                            <option value="{{ $pp }}" @selected($filters['per_page'] === $pp)>{{ $pp }} baris</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit"
                            class="flex-1 rounded-xl bg-sky-500 hover:bg-sky-400 px-4 py-1.5 text-xs font-semibold text-white transition cursor-pointer">
                        Terapkan
                    </button>
                    <a href="{{ route('app.weather.aws') }}"
                       class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        {{-- Bulk Action Bar --}}
        <div x-show="selectedIds.length > 0" x-transition style="display: none;"
             class="px-5 py-2.5 bg-rose-500/10 border-b border-rose-500/20 flex items-center justify-between gap-4">
            <span class="text-xs font-semibold text-rose-600 dark:text-rose-300">
                <strong x-text="selectedIds.length"></strong> rekaman AWS dipilih
            </span>
            <form method="POST" action="{{ route('app.weather.aws.bulk-destroy') }}"
                  onsubmit="return confirm('Hapus seluruh rekaman AWS yang dipilih?')">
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

        {{-- Table or Refined Empty State --}}
        @if ($records->isEmpty())
            <div class="px-6 py-16 text-center">
                <div class="max-w-md mx-auto space-y-3">
                    <div class="w-11 h-11 rounded-2xl bg-slate-100 dark:bg-slate-800/80 text-slate-400 flex items-center justify-center mx-auto">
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
                                class="inline-flex items-center gap-1.5 rounded-xl bg-sky-500 hover:bg-sky-400 px-3.5 py-2 text-xs font-semibold text-white transition cursor-pointer">
                            <span>Sync dari AWOS</span>
                        </button>
                        <button type="button" @click="modalCsv = true"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:bg-slate-800/60 dark:hover:bg-slate-700 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 transition cursor-pointer">
                            <span>Import CSV</span>
                        </button>
                        <a href="{{ route('app.weather.aws.create') }}"
                           class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:bg-slate-800/60 dark:hover:bg-slate-700 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 transition">
                            <span>+ Input Manual</span>
                        </a>
                    </div>
                </div>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left border-collapse tabular-nums">
                    <thead>
                        <tr class="bg-slate-50/90 dark:bg-slate-950/60 text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800 text-[11px] uppercase tracking-wider font-semibold">
                            <th class="px-4 py-2.5 w-10">
                                <input type="checkbox" @change="toggleAll($event.target.checked)"
                                       class="rounded border-slate-300 dark:border-slate-700">
                            </th>
                            <th class="px-3 py-2.5 whitespace-nowrap">Waktu (UTC)</th>
                            <th class="px-3 py-2.5 whitespace-nowrap">Device</th>
                            <th x-show="cols.wind" class="px-3 py-2.5 text-center whitespace-nowrap">Angin (dd / FF / Gust)</th>
                            <th x-show="cols.temp" class="px-3 py-2.5 text-center whitespace-nowrap">Suhu (TT / Tw / Td)</th>
                            <th x-show="cols.temp" class="px-3 py-2.5 text-center whitespace-nowrap">RH</th>
                            <th x-show="cols.pressure" class="px-3 py-2.5 text-center whitespace-nowrap">Tekanan (QFE / QFF)</th>
                            <th x-show="cols.rain" class="px-3 py-2.5 text-center whitespace-nowrap">Hujan</th>
                            <th x-show="cols.qc" class="px-3 py-2.5 text-center whitespace-nowrap">QC</th>
                            <th class="px-4 py-2.5 text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800/70">
                        @foreach ($records as $row)
                            @php
                                $utc = $row->data_timestamp?->copy()->timezone('UTC');
                                $qcData = $row->qc_result;
                                $qcBadge = match ($qcData['status']) {
                                    'FAIL' => 'bg-rose-500/15 text-rose-600 dark:text-rose-400',
                                    'WARNING' => 'bg-amber-500/15 text-amber-600 dark:text-amber-300',
                                    default => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50 dark:bg-slate-800/60 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="px-4 py-2.5">
                                    <input type="checkbox" value="{{ $row->id }}" x-model="selectedIds"
                                           class="rounded border-slate-300 dark:border-slate-700">
                                </td>

                                <td class="px-3 py-2.5 whitespace-nowrap">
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

                                <td class="px-3 py-2.5 whitespace-nowrap font-mono text-[11px] text-slate-600 dark:text-slate-300">
                                    {{ $row->device_id ?: 'AWS-96001' }}
                                </td>

                                <td x-show="cols.wind" class="px-3 py-2.5 text-center font-mono whitespace-nowrap">
                                    <div>
                                        <span>{{ $row->wind_dir_deg_dd !== null ? str_pad((string)$row->wind_dir_deg_dd, 3, '0', STR_PAD_LEFT) . '°' : '-' }}</span>
                                        <span class="text-slate-400">/</span>
                                        <span class="font-bold text-sky-600 dark:text-sky-400">{{ $row->wind_speed_ff !== null ? number_format($row->wind_speed_ff, 1) . ' m/s' : '-' }}</span>
                                        @if ($row->wind_speed_ff_maks !== null)
                                            <span class="text-slate-400">(G {{ number_format($row->wind_speed_ff_maks, 1) }})</span>
                                        @endif
                                    </div>
                                    @if ($row->wind_speed_kt !== null)
                                        <div class="text-[10px] text-slate-400">{{ $row->wind_speed_kt }} kt</div>
                                    @endif
                                </td>

                                <td x-show="cols.temp" class="px-3 py-2.5 text-center font-mono whitespace-nowrap">
                                    <span class="font-semibold text-amber-600 dark:text-amber-400">{{ $row->temp_drybulb_c_tttttt !== null ? number_format($row->temp_drybulb_c_tttttt, 1) : '-' }}</span>
                                    <span class="text-slate-400">/</span>
                                    <span>{{ $row->temp_wetbulb_c !== null ? number_format($row->temp_wetbulb_c, 1) : '-' }}</span>
                                    <span class="text-slate-400">/</span>
                                    <span class="text-emerald-600 dark:text-emerald-400">{{ $row->temp_dewpoint_c_tdtdtd !== null ? number_format($row->temp_dewpoint_c_tdtdtd, 1) : '-' }}</span>
                                </td>

                                <td x-show="cols.temp" class="px-3 py-2.5 text-center font-mono whitespace-nowrap">
                                    {{ $row->relative_humidity_pc !== null ? $row->relative_humidity_pc . '%' : '-' }}
                                </td>

                                <td x-show="cols.pressure" class="px-3 py-2.5 text-center font-mono whitespace-nowrap">
                                    <div class="text-slate-700 dark:text-slate-300">{{ $row->pressure_qfe_mb_derived !== null ? number_format($row->pressure_qfe_mb_derived, 1) : '-' }}</div>
                                    <div class="text-[11px] font-semibold text-sky-600 dark:text-sky-400">
                                        {{ $row->pressure_qff_mb_derived !== null ? number_format($row->pressure_qff_mb_derived, 1) : '-' }}
                                    </div>
                                </td>

                                <td x-show="cols.rain" class="px-3 py-2.5 text-center font-mono whitespace-nowrap">
                                    @if ($row->rainfall_last_mm !== null)
                                        <span class="{{ $row->rainfall_last_mm > 0 ? 'font-bold text-sky-600 dark:text-sky-400' : 'text-slate-500' }}">
                                            {{ number_format($row->rainfall_last_mm, 2) }} mm
                                        </span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>

                                <td x-show="cols.qc" class="px-3 py-2.5 text-center whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold {{ $qcBadge }}">
                                        {{ $qcData['status'] }}
                                    </span>
                                </td>

                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1">
                                        <button type="button" @click="toggleDetail({{ $row->id }})"
                                                class="px-2 py-1 rounded-lg text-[11px] font-semibold bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 transition cursor-pointer">
                                            Detail
                                        </button>

                                        <a href="{{ route('app.weather.aws.edit', $row) }}"
                                           class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-sky-500/10 hover:bg-sky-500/20 text-sky-600 dark:text-sky-400 transition">
                                            Edit
                                        </a>

                                        <form method="POST" action="{{ route('app.weather.aws.destroy', $row) }}"
                                              onsubmit="return confirm('Hapus rekaman AWS ini?')" class="inline">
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
                                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
                                        <div>
                                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Audit Waktu &amp; Ingest</div>
                                            <div class="font-mono text-[11px] text-slate-600 dark:text-slate-300 space-y-0.5">
                                                <div>Device ID: <strong>{{ $row->device_id ?? 'AWS-96001' }}</strong></div>
                                                <div>Tersimpan: {{ $row->created_at?->format('Y-m-d H:i:s') ?? '-' }} UTC</div>
                                                <div>Latensi Ingest: {{ $row->ingestion_lag_seconds !== null ? $row->ingestion_lag_seconds . ' detik' : '-' }}</div>
                                            </div>
                                        </div>

                                        <div>
                                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Ekstrem Suhu &amp; Konversi Angin</div>
                                            <div class="font-mono text-[11px] text-slate-600 dark:text-slate-300 space-y-0.5">
                                                <div>TX / TN: {{ $row->temp_min_c_txtxtx !== null ? $row->temp_min_c_txtxtx . '°C' : '-' }} / {{ $row->temp_max_c_tntntn !== null ? $row->temp_max_c_tntntn . '°C' : '-' }}</div>
                                                <div>Angin (Knot): {{ $row->wind_speed_kt !== null ? $row->wind_speed_kt . ' kt' : '-' }}</div>
                                                <div>Gust (Knot): {{ $row->wind_gust_kt !== null ? $row->wind_gust_kt . ' kt' : '-' }}</div>
                                            </div>
                                        </div>

                                        <div>
                                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Evaluasi Quality Control</div>
                                            @if (!empty($qcData['flags']))
                                                <ul class="space-y-1 text-[11px] text-amber-600 dark:text-amber-300">
                                                    @foreach ($qcData['flags'] as $flag)
                                                        <li>• [{{ $flag['level'] }}] {{ $flag['message'] }}</li>
                                                    @endforeach
                                                </ul>
                                            @else
                                                <div class="text-[11px] text-emerald-600 dark:text-emerald-400 font-medium">
                                                    Seluruh parameter lolos pemeriksaan kewajaran.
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
    <div x-show="modalExcel.open" x-transition.opacity style="display: none;"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-xs">
        <div @click.outside="modalExcel.open = false"
             class="w-full max-w-md rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 shadow-2xl space-y-4">
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Isi Excel Sinoptik dari Data AWS</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Sistem mengambil rekaman AWS pada jam <strong>H-1</strong> menit ke-<strong>50</strong> (default) dan menjumlahkan curah hujan 3 jam otomatis bila jam sinoptik kelipatan 3 UTC.
            </p>

            <div style="display: grid; grid-template-columns: 1fr 110px; gap: 0.75rem;">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Jam Sinoptik UTC (YYYYMMDDHH)</label>
                    <input type="text" x-model="modalExcel.timestamp" maxlength="10" placeholder="2026111706"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 font-mono text-sm text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Menit AWS</label>
                    <input type="number" x-model="modalExcel.minute" min="0" max="59"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 font-mono text-sm text-slate-900 dark:text-white">
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="modalExcel.open = false"
                        class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 cursor-pointer">
                    Batal
                </button>
                <button type="button" :disabled="busy"
                        @click="postAction('{{ route('app.weather.aws.send-excel') }}', { timestamp: modalExcel.timestamp, minute: modalExcel.minute }).then(r => { if (r) modalExcel.open = false; })"
                        class="px-4 py-2 rounded-xl text-xs font-semibold bg-sky-500 hover:bg-sky-400 text-white disabled:opacity-50 cursor-pointer">
                    <span x-text="busy ? 'Mengirim...' : 'Kirim ke Excel'"></span>
                </button>
            </div>
        </div>
    </div>

    {{-- Modal Import CSV Logger --}}
    <div x-show="modalCsv" x-transition.opacity style="display: none;"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-xs">
        <form @click.outside="modalCsv = false" method="POST" action="{{ route('app.weather.aws.import-csv') }}" enctype="multipart/form-data"
              class="w-full max-w-md rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 shadow-2xl space-y-4">
            @csrf
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Import Data Logger AWS (CSV)</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Mendukung pemisah koma (<code>,</code>) maupun titik koma (<code>;</code>) dengan kolom waktu UTC (<code>data_timestamp</code> / <code>timestamp</code>).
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

    {{-- Modal Konfirmasi Restart Server AWS --}}
    <div x-show="modalRestart" x-transition.opacity style="display: none;"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-xs">
        <div @click.outside="modalRestart = false"
             class="w-full max-w-md rounded-2xl border border-amber-500/30 bg-white dark:bg-slate-900 p-6 shadow-2xl space-y-4">
            <h3 class="text-base font-bold text-amber-600 dark:text-amber-400">Konfirmasi Restart Server AWS</h3>
            <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                Layanan akuisisi data AWS pada server stasiun akan dimulai ulang. Proses ingest data dapat terhenti sementara selama beberapa detik.
            </p>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="modalRestart = false"
                        class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 cursor-pointer">
                    Batal
                </button>
                <button type="button" :disabled="busy"
                        @click="postAction('{{ route('app.weather.aws.restart-server') }}').then(() => modalRestart = false)"
                        class="px-4 py-2 rounded-xl text-xs font-semibold bg-amber-600 hover:bg-amber-500 text-white disabled:opacity-50 cursor-pointer">
                    Ya, Restart Server
                </button>
            </div>
        </div>
    </div>
</div>
@endsection