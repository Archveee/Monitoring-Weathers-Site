@extends('layouts.app')
@section('title', 'Data Sinoptik')

@section('content')
@php
    $hasAdvancedFilter = !empty($filters['start_date'])
        || !empty($filters['end_date'])
        || ($filters['hour_type'] ?? 'all') !== 'all'
        || (int) ($filters['per_page'] ?? 24) !== 24;
@endphp

<style>
    @keyframes fadeSlideUp {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .animate-fade-slide {
        animation: fadeSlideUp 0.4s cubic-bezier(0.16, 1, 0.3, 1) both;
    }
</style>

<script>
    window.sinoptikIndexPage = function (allIds, defaultTimestamp, initialFilterOpen) {
        return {
            selectedIds: [],
            allIds: allIds,
            toolsOpen: false,
            colsOpen: false,
            filterOpen: initialFilterOpen,
            modalSynop: { open: false, id: null, timestamp: '', raw: '', gts: '' },
            modalExcel: { open: false, mode: 'fetch', timestamp: defaultTimestamp },
            modalRestart: false,
            busy: false,
            toast: { show: false, text: '', error: false },
            cols: JSON.parse(localStorage.getItem('sinoptik_cols') || '{"wind":true,"weather":true,"temp":true,"pressure":true,"rain":true,"cloud":true}'),
            toggleCol(key) {
                this.cols[key] = !this.cols[key];
                localStorage.setItem('sinoptik_cols', JSON.stringify(this.cols));
            },
            showToast(text, error = false) {
                this.toast = { show: true, text, error };
                setTimeout(() => this.toast.show = false, 4500);
            },
            toggleAll(checked) {
                this.selectedIds = checked ? [...this.allIds] : [];
            },
            openSynop(item) {
                this.modalSynop = {
                    open: true,
                    id: item.id,
                    timestamp: item.timestamp,
                    raw: item.raw || 'Belum ada sandi SYNOP',
                    gts: item.gts
                };
            },
            async copyText(text) {
                try {
                    await navigator.clipboard.writeText(text);
                    this.showToast('Sandi berhasil disalin ke clipboard.', false);
                } catch (e) {
                    this.showToast('Gagal menyalin teks.', true);
                }
            },
            async postAction(url, body = {}) {
                if (this.busy) return;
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
            }
        };
    };
</script>

<div x-data="sinoptikIndexPage(@js($records->pluck('id')->values()->all()), '{{ now('UTC')->format('YmdH') }}', {{ $hasAdvancedFilter ? 'true' : 'false' }})"
     class="space-y-6">

    {{-- Notifikasi Session --}}
    @if (session('success'))
        <div class="flex items-center gap-2.5 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-xs font-medium text-emerald-700 dark:text-emerald-300 animate-fade-slide">
            <svg width="16" height="16" class="w-4 h-4 shrink-0 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if (session('error'))
        <div class="flex items-center gap-2.5 rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-xs font-medium text-rose-700 dark:text-rose-300 animate-fade-slide">
            <svg width="16" height="16" class="w-4 h-4 shrink-0 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- Toast AJAX --}}
    <div x-show="toast.show"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-y-4 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-4 scale-95"
         style="display: none;"
         :class="toast.error ? 'bg-rose-600' : 'bg-emerald-600'"
         class="fixed bottom-5 right-5 z-50 rounded-xl px-4 py-3 text-xs font-semibold text-white shadow-xl">
        <span x-text="toast.text"></span>
    </div>

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 animate-fade-slide">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                    Data Pengamatan Sinoptik
                </h1>
                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-mono font-semibold bg-sky-500/10 text-sky-600 dark:text-sky-400 border border-sky-500/20">
                    {{ $station['wmo_id'] }} · {{ $station['elevation'] }}m
                </span>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                Observasi permukaan per jam UTC, encoding sandi WMO FM-12 AAXX, dan sinkronisasi BMKGSatu
            </p>
        </div>

        <div class="flex items-center gap-2.5 self-start sm:self-auto">
            {{-- Dropdown Alat & Sinkronisasi --}}
            <div class="relative" @click.outside="toolsOpen = false">
                <button type="button" @click="toolsOpen = !toolsOpen"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 hover:-translate-y-0.5 active:scale-95 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 shadow-2xs transition-all duration-200 cursor-pointer">
                    <svg width="15" height="15" class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>Sinkronisasi &amp; Alat</span>
                    <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" :class="toolsOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>

                <div x-show="toolsOpen"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                     x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                     x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                     style="display: none;"
                     class="absolute right-0 mt-2 w-60 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-1.5 shadow-xl z-30">
                    <button type="button"
                            @click="toolsOpen = false; modalExcel = { open: true, mode: 'fetch', timestamp: '{{ now('UTC')->format('YmdH') }}' }"
                            class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 hover:translate-x-0.5 transition-all cursor-pointer">
                        <svg width="15" height="15" class="w-4 h-4 text-sky-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <div>
                            <div class="font-semibold">Tarik Data dari Excel</div>
                            <div class="text-[10px] text-slate-400">Ambil rekaman dari server Excel</div>
                        </div>
                    </button>

                    <button type="button"
                            @click="toolsOpen = false; modalExcel = { open: true, mode: 'aws', timestamp: '{{ now('UTC')->format('YmdH') }}' }"
                            class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 hover:translate-x-0.5 transition-all cursor-pointer">
                        <svg width="15" height="15" class="w-4 h-4 text-indigo-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        <div>
                            <div class="font-semibold">Isi Excel dari Sensor AWS</div>
                            <div class="text-[10px] text-slate-400">Kirim data AWS ke workbook</div>
                        </div>
                    </button>

                    <a href="{{ route('app.weather.sinoptik.export', request()->only(['start_date', 'end_date'])) }}"
                       class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 hover:translate-x-0.5 transition-all">
                        <svg width="15" height="15" class="w-4 h-4 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <div>
                            <div class="font-semibold">Export CSV</div>
                            <div class="text-[10px] text-slate-400">Unduh arsip tabel pengamatan</div>
                        </div>
                    </a>

                    <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>

                    <button type="button"
                            @click="toolsOpen = false; modalRestart = true"
                            class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-xs font-medium text-amber-600 dark:text-amber-400 hover:bg-amber-500/10 hover:translate-x-0.5 transition-all cursor-pointer">
                        <svg width="15" height="15" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <div>
                            <div class="font-semibold">Restart Excel Server</div>
                            <div class="text-[10px] opacity-80">Mulai ulang service Excel</div>
                        </div>
                    </button>
                </div>
            </div>

            {{-- Primary CTA --}}
            <a href="{{ route('app.weather.sinoptik.create') }}"
               class="group inline-flex items-center gap-1.5 rounded-xl bg-sky-500 hover:bg-sky-400 hover:-translate-y-0.5 hover:shadow-md hover:shadow-sky-500/30 active:scale-95 px-4 py-2 text-xs font-semibold text-white shadow-sm shadow-sky-500/25 transition-all duration-200">
                <svg width="15" height="15" class="w-4 h-4 shrink-0 transition-transform duration-200 group-hover:rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Input Pengamatan</span>
            </a>
        </div>
    </div>

    {{-- KPI Strip 4 Kolom Ringkas --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900/80 p-4 transition-all duration-300 hover:-translate-y-1 hover:shadow-lg hover:border-sky-500/30 animate-fade-slide" style="animation-delay: 0.05s">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Jam Utama (UTC)</span>
                <span class="text-[11px] font-mono text-slate-400">00–21</span>
            </div>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-bold font-mono text-slate-900 dark:text-white">{{ $todayMainCount }}<span class="text-sm font-normal text-slate-400">/8</span></span>
                <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ round(($todayMainCount / 8) * 100) }}% lengkap</span>
            </div>
            <div class="mt-2.5 h-1.5 w-full rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                <div class="h-full rounded-full bg-sky-500 transition-all duration-700 ease-out" style="width: {{ min(100, ($todayMainCount / 8) * 100) }}%"></div>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900/80 p-4 transition-all duration-300 hover:-translate-y-1 hover:shadow-lg hover:border-indigo-500/30 animate-fade-slide" style="animation-delay: 0.1s">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Total Hari Ini</span>
                <span class="text-[11px] font-mono text-slate-400">24 Jam</span>
            </div>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-bold font-mono text-sky-600 dark:text-sky-400">{{ $counts['today'] }}<span class="text-sm font-normal text-slate-400">/24</span></span>
                <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400">slot jam</span>
            </div>
            <div class="mt-2.5 h-1.5 w-full rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                <div class="h-full rounded-full bg-indigo-500 transition-all duration-700 ease-out" style="width: {{ min(100, ($counts['today'] / 24) * 100) }}%"></div>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900/80 p-4 transition-all duration-300 hover:-translate-y-1 hover:shadow-lg hover:border-emerald-500/30 animate-fade-slide" style="animation-delay: 0.15s">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Observasi Terakhir</span>
                <span class="relative flex h-2.5 w-2.5">
                    @if($latestRecord)
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                    @else
                        <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-slate-400"></span>
                    @endif
                </span>
            </div>
            <div class="mt-2 text-sm font-bold font-mono text-slate-900 dark:text-white truncate">
                {{ $latestRecord?->data_timestamp?->copy()->timezone('UTC')->format('d M Y · H:i') ?? 'Belum ada data' }} {{ $latestRecord ? 'UTC' : '' }}
            </div>
            <div class="mt-1.5 text-[11px] font-mono text-slate-500 dark:text-slate-400">
                TT {{ $latestRecord?->temp_drybulb_c_tttttt ?? '-' }}°C · QFF {{ $latestRecord?->pressure_qff_mb_derived ?? '-' }} mb
            </div>
        </div>

        <div class="group rounded-2xl border border-sky-500/25 bg-sky-500/5 dark:bg-sky-500/10 p-4 transition-all duration-300 hover:-translate-y-1 hover:shadow-lg hover:border-sky-500/50 animate-fade-slide" style="animation-delay: 0.2s">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-sky-600 dark:text-sky-400">Slot Pengamatan Aktif</span>
                <span class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-sky-500/15 text-sky-600 dark:text-sky-300 animate-pulse">READY</span>
            </div>
            <div class="mt-2 text-sm font-bold font-mono text-slate-900 dark:text-white">
                {{ $nearestHourUtc }} UTC
            </div>
            <div class="mt-1.5">
                <a href="{{ route('app.weather.sinoptik.create', ['timestamp' => $nearestHourUtc . ':00']) }}"
                   class="inline-flex items-center gap-1 text-[11px] font-semibold text-sky-600 dark:text-sky-400 hover:text-sky-500">
                    <span>Isi pengamatan jam ini</span>
                    <span class="transition-transform duration-200 group-hover:translate-x-1">&rarr;</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Unified Data Workbench Card --}}
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 shadow-xs overflow-hidden animate-fade-slide" style="animation-delay: 0.25s">

        {{-- Single-Row Clean Toolbar --}}
        <div class="p-3.5 sm:px-5 border-b border-slate-200/80 dark:border-slate-800/80 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            @php
                $tabs = [
                    'all' => 'Semua',
                    'today' => 'Hari Ini',
                    'yesterday' => 'Kemarin',
                    '7days' => '7 Hari',
                    'month' => 'Bulan Ini',
                ];
            @endphp
            <div class="inline-flex flex-wrap items-center gap-1 p-1 rounded-xl bg-slate-100 dark:bg-slate-950/80 border border-slate-200/70 dark:border-slate-800 self-start">
                @foreach ($tabs as $tabKey => $tabLabel)
                    <a href="{{ route('app.weather.sinoptik', array_merge(request()->except('page'), ['tab' => $tabKey])) }}"
                       class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-medium transition-all duration-200 {{ $filters['tab'] === $tabKey
                           ? 'bg-white dark:bg-slate-800 text-slate-900 dark:text-white font-semibold shadow-2xs scale-[1.02]'
                           : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200 hover:bg-white/50 dark:hover:bg-slate-800/50' }}">
                        <span>{{ $tabLabel }}</span>
                        <span class="text-[10px] font-mono {{ $filters['tab'] === $tabKey ? 'text-sky-600 dark:text-sky-400 font-bold' : 'text-slate-400' }}">
                            {{ $counts[$tabKey] }}
                        </span>
                    </a>
                @endforeach
            </div>

            {{-- Search + Filter Toggle + Column Popover --}}
            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ route('app.weather.sinoptik') }}" class="relative flex-1 sm:w-56">
                    <input type="hidden" name="tab" value="{{ $filters['tab'] }}">
                    @if ($filters['start_date']) <input type="hidden" name="start_date" value="{{ $filters['start_date'] }}"> @endif
                    @if ($filters['end_date']) <input type="hidden" name="end_date" value="{{ $filters['end_date'] }}"> @endif
                    @if ($filters['hour_type'] !== 'all') <input type="hidden" name="hour_type" value="{{ $filters['hour_type'] }}"> @endif
                    <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari tanggal / sandi..."
                           class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950/60 pl-8 pr-3 py-1.5 text-xs text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 transition-all">
                </form>

                <button type="button" @click="filterOpen = !filterOpen"
                        :class="filterOpen ? 'border-sky-500/40 bg-sky-500/10 text-sky-600 dark:text-sky-400' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700'"
                        class="inline-flex items-center gap-1.5 rounded-xl border px-3 py-1.5 text-xs font-semibold active:scale-95 transition-all cursor-pointer">
                    <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    <span>Filter</span>
                    @if ($hasAdvancedFilter)
                        <span class="w-1.5 h-1.5 rounded-full bg-sky-500 animate-pulse"></span>
                    @endif
                </button>

                {{-- Column Visibility Popover --}}
                <div class="relative" @click.outside="colsOpen = false">
                    <button type="button" @click="colsOpen = !colsOpen"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 active:scale-95 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 transition-all cursor-pointer">
                        <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"/></svg>
                        <span>Kolom</span>
                    </button>

                    <div x-show="colsOpen"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                         x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                         style="display: none;"
                         class="absolute right-0 mt-2 w-48 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-2 shadow-xl z-30 space-y-1">
                        <div class="px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Kelompok Parameter</div>
                        @foreach (['wind' => 'Angin (dd / ff)', 'weather' => 'Cuaca & Visibilitas', 'temp' => 'Suhu & RH', 'pressure' => 'Tekanan QFE/QFF', 'rain' => 'Curah Hujan', 'cloud' => 'Perawanan'] as $cKey => $cLabel)
                            <label class="flex items-center gap-2 px-2 py-1.5 rounded-lg text-xs text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer">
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
        <div x-show="filterOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 -translate-y-2"
             style="display: none;"
             class="px-4 sm:px-5 py-4 bg-slate-50/70 dark:bg-slate-950/50 border-b border-slate-200/80 dark:border-slate-800/80">
            <form method="GET" action="{{ route('app.weather.sinoptik') }}"
                  class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <input type="hidden" name="tab" value="{{ $filters['tab'] }}">
                @if ($filters['q']) <input type="hidden" name="q" value="{{ $filters['q'] }}"> @endif

                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Dari Tanggal (UTC)</label>
                    <input type="date" name="start_date" value="{{ $filters['start_date'] }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-white focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Sampai Tanggal (UTC)</label>
                    <input type="date" name="end_date" value="{{ $filters['end_date'] }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-white focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Kategori Jam</label>
                    <select name="hour_type" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-white focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        <option value="all" @selected($filters['hour_type'] === 'all')>Semua Jam (24 Jam)</option>
                        <option value="main" @selected($filters['hour_type'] === 'main')>Jam Utama (00–21 UTC)</option>
                        <option value="intermediate" @selected($filters['hour_type'] === 'intermediate')>Jam Antara</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Tampilkan</label>
                    <select name="per_page" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-white focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition">
                        @foreach ([12, 24, 48, 72] as $pp)
                            <option value="{{ $pp }}" @selected($filters['per_page'] === $pp)>{{ $pp }} baris / hal</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit"
                            class="flex-1 rounded-xl bg-sky-500 hover:bg-sky-400 active:scale-95 px-4 py-2 text-xs font-semibold text-white transition-all cursor-pointer">
                        Terapkan
                    </button>
                    <a href="{{ route('app.weather.sinoptik') }}"
                       class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-100 dark:hover:bg-slate-800 active:scale-95 px-3.5 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 transition-all">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        {{-- Bulk Action Bar --}}
        <div x-show="selectedIds.length > 0"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             style="display: none;"
             class="px-5 py-2.5 bg-rose-500/10 border-b border-rose-500/20 flex items-center justify-between gap-4">
            <span class="text-xs font-semibold text-rose-600 dark:text-rose-300">
                <strong x-text="selectedIds.length"></strong> data dipilih
            </span>
            <form method="POST" action="{{ route('app.weather.sinoptik.bulk-destroy') }}"
                  onsubmit="return confirm('Hapus seluruh data sinoptik yang dipilih?')">
                @csrf
                <template x-for="id in selectedIds" :key="id">
                    <input type="hidden" name="ids[]" :value="id">
                </template>
                <button type="submit"
                        class="rounded-lg bg-rose-600 hover:bg-rose-500 active:scale-95 px-3 py-1 text-xs font-semibold text-white transition-all cursor-pointer">
                    Hapus Terpilih
                </button>
            </form>
        </div>

        {{-- Data Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/90 dark:bg-slate-950/60 text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800 text-[11px] uppercase tracking-wider font-semibold">
                        <th class="px-4 py-3 w-10">
                            <input type="checkbox" @change="toggleAll($event.target.checked)"
                                   class="rounded border-slate-300 dark:border-slate-700 cursor-pointer">
                        </th>
                        <th class="px-3 py-3 whitespace-nowrap">Waktu (UTC)</th>
                        <th x-show="cols.wind" class="px-3 py-3 text-center whitespace-nowrap">dd / ff</th>
                        <th x-show="cols.weather" class="px-3 py-3 text-center whitespace-nowrap">VV · ww · W1W2</th>
                        <th x-show="cols.temp" class="px-3 py-3 text-center whitespace-nowrap">TT / Tw / Td</th>
                        <th x-show="cols.temp" class="px-3 py-3 text-center whitespace-nowrap">RH</th>
                        <th x-show="cols.pressure" class="px-3 py-3 text-center whitespace-nowrap">QFE / QFF</th>
                        <th x-show="cols.rain" class="px-3 py-3 text-center whitespace-nowrap">Hujan</th>
                        <th x-show="cols.cloud" class="px-3 py-3 text-center whitespace-nowrap">N · Awan</th>
                        <th class="px-3 py-3 whitespace-nowrap">Observer</th>
                        <th class="px-4 py-3 text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800/70">
                    @forelse ($records as $row)
                        @php
                            $utc = $row->data_timestamp?->copy()->timezone('UTC');
                            $isMain = $row->isMainSynopHour();
                            $isWithin24h = $utc && $utc->gte(now('UTC')->subHours(24));
                            $gtsPreview = app(\App\Services\Sinoptik\SinoptikService::class)->buildGtsMessage($row);
                        @endphp
                        <tr class="group hover:bg-sky-50/60 dark:hover:bg-sky-900/15 transition-colors duration-150">
                            <td class="px-4 py-3">
                                <input type="checkbox" value="{{ $row->id }}" x-model="selectedIds"
                                       class="rounded border-slate-300 dark:border-slate-700 cursor-pointer transition-transform group-hover:scale-110">
                            </td>

                            <td class="px-3 py-3 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono font-bold text-slate-900 dark:text-white group-hover:text-sky-600 dark:group-hover:text-sky-400 transition-colors">
                                        {{ $utc?->format('Y-m-d H:i') }}
                                    </span>
                                    @if ($isMain)
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-sky-500/15 text-sky-600 dark:text-sky-400">
                                            UTAMA
                                        </span>
                                    @endif
                                </div>
                                <div class="text-[10px] text-slate-400 font-mono mt-0.5">
                                    {{ $utc?->addHours($station['utc_diff'])->format('H:i') }} WIB
                                </div>
                            </td>

                            <td x-show="cols.wind" class="px-3 py-3 text-center font-mono whitespace-nowrap">
                                <span class="text-slate-700 dark:text-slate-200">{{ $row->wind_dir_deg_dd !== null ? str_pad((string)$row->wind_dir_deg_dd, 3, '0', STR_PAD_LEFT) . '°' : '-' }}</span>
                                <span class="text-slate-400">/</span>
                                <span class="font-semibold text-sky-600 dark:text-sky-400">{{ $row->wind_speed_ff !== null ? number_format($row->wind_speed_ff, 1) . ' kt' : '-' }}</span>
                            </td>

                            <td x-show="cols.weather" class="px-3 py-3 text-center font-mono whitespace-nowrap">
                                <span>{{ $row->visibility_vv ?? '-' }}</span>
                                <span class="mx-1 text-slate-400">·</span>
                                <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $row->present_weather_ww !== null ? str_pad((string)$row->present_weather_ww, 2, '0', STR_PAD_LEFT) : '-' }}</span>
                                <span class="text-slate-400">({{ $row->past_weather_w1 ?? '-' }}{{ $row->past_weather_w2 ?? '-' }})</span>
                            </td>

                            <td x-show="cols.temp" class="px-3 py-3 text-center font-mono whitespace-nowrap">
                                <span class="font-semibold text-amber-600 dark:text-amber-400">{{ $row->temp_drybulb_c_tttttt !== null ? number_format($row->temp_drybulb_c_tttttt, 1) : '-' }}</span>
                                <span class="text-slate-400">/</span>
                                <span>{{ $row->temp_wetbulb_c !== null ? number_format($row->temp_wetbulb_c, 1) : '-' }}</span>
                                {{-- Lanjutkan kolom Td, RH, QFE/QFF, Hujan, Awan, Observer, dan Aksi sesuai file asli Anda --}}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="px-4 py-10 text-center text-slate-400">
                                Belum ada data pengamatan sinoptik.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection