@extends('layouts.app')

@section('title', 'Monitoring Sinoptik')

@section('content')
@php
    $progressVal = min(100, max(0, (float) ($matrix['progress'] ?? 0)));
    $mainSynopHours = ['00', '03', '06', '09', '12', '15', '18', '21'];
@endphp

<style>
    @keyframes synopFadeInUp {
        from { opacity: 0; transform: translateY(12px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes synopRunShimmer {
        0% { transform: translateX(-100%); }
        100% { transform: translateX(300%); }
    }
    .anim-fade-in {
        opacity: 0;
        animation: synopFadeInUp 0.45s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
    .anim-shimmer::after {
        content: "";
        position: absolute;
        inset: 0;
        width: 40%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.5), transparent);
        animation: synopRunShimmer 2.6s infinite linear;
    }
</style>

<script>
    window.monSinoptikPage = function () {
        return {
            showAlert: true,
            activeKpi: 0,
            kpiPaused: false,
            kpiTimer: null,

            init() {
                this.kpiTimer = setInterval(() => {
                    if (!this.kpiPaused) {
                        this.activeKpi = (this.activeKpi + 1) % 4;
                    }
                }, 1200);
            }
        };
    };
</script>

<div x-data="monSinoptikPage()" class="space-y-6 pb-10">

    {{-- Page Header Banner --}}
    <div style="animation-delay: 0ms"
         class="anim-fade-in relative overflow-hidden rounded-2xl border border-sky-200/80 dark:border-slate-800 bg-gradient-to-br from-white via-sky-50/50 to-indigo-50/60 dark:from-slate-900 dark:via-sky-950/25 dark:to-indigo-950/30 p-5 sm:p-6 shadow-xs">
        <div class="relative overflow-hidden h-1 w-full bg-gradient-to-r from-sky-500 via-cyan-400 via-emerald-400 to-indigo-500 absolute top-0 left-0 anim-shimmer"></div>
        <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-sky-500/15 blur-3xl"></div>
        <div class="pointer-events-none absolute -left-16 -bottom-16 h-48 w-48 rounded-full bg-indigo-500/15 blur-3xl"></div>

        <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="min-w-0 space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full font-mono text-[11px] font-semibold bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-500/25">
                        {{ $matrix['periode'] }} UTC
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full font-mono text-[11px] font-semibold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                        FM-12 SYNOP
                    </span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-mono font-semibold bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 border border-indigo-500/25">
                        SIKLUS 00–23 UTC
                    </span>
                </div>

                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight bg-gradient-to-r from-slate-900 via-sky-900 to-indigo-900 dark:from-white dark:via-sky-200 dark:to-indigo-200 bg-clip-text text-transparent">
                        Monitoring Sinoptik
                    </h1>
                    <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">
                        Pemantauan kelengkapan pengamatan sinoptik per jam (<span class="font-mono font-semibold text-sky-600 dark:text-sky-400">00–23 UTC</span>).
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <form method="POST" action="{{ route('app.mon.sinoptik.sync') }}">
                    @csrf
                    <input type="hidden" name="date" value="{{ $selectedDate }}">
                    <button type="submit"
                            class="group inline-flex items-center gap-2 whitespace-nowrap rounded-xl bg-gradient-to-r from-sky-500 via-cyan-600 to-indigo-600 hover:from-sky-400 hover:via-cyan-500 hover:to-indigo-500 px-4 py-2.5 text-xs font-semibold text-white shadow-md shadow-sky-500/25 hover:shadow-lg hover:-translate-y-0.5 active:scale-95 transition-all duration-200 cursor-pointer">
                        <svg width="14" height="14" class="w-3.5 h-3.5 shrink-0 transition-transform duration-500 group-hover:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>Sinkronkan ({{ $selectedDate }})</span>
                    </button>
                </form>

                <a href="{{ route('app.weather.sinoptik') }}"
                   class="inline-flex items-center gap-2 whitespace-nowrap rounded-xl border border-sky-200 dark:border-slate-700 bg-white/95 dark:bg-slate-800/90 hover:border-sky-400 hover:bg-sky-50 dark:hover:bg-sky-950/60 hover:text-sky-700 dark:hover:text-sky-300 hover:shadow-md hover:-translate-y-0.5 active:scale-95 px-3.5 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200 shadow-2xs transition-all duration-200">
                    <span>Kelola Data Sinoptik</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Alert with Fade In / Out --}}
    @if (session('success'))
        <div x-show="showAlert"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 -translate-y-2"
             class="flex items-center justify-between gap-3 rounded-2xl border border-emerald-500/40 bg-emerald-500/10 px-4 py-3 text-xs font-medium text-emerald-800 dark:text-emerald-200 shadow-xs">
            <div class="flex items-center gap-2.5">
                <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-500 text-white text-[11px] font-bold">✓</span>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" @click="showAlert = false" class="text-emerald-600 dark:text-emerald-300 hover:opacity-75 font-bold cursor-pointer">&times;</button>
        </div>
    @endif

    {{-- 4 Summary KPI Cards (Auto-Hover Cycle + Shimmer Progress) --}}
    <div @mouseenter="kpiPaused = true" @mouseleave="kpiPaused = false"
         style="animation-delay: 80ms"
         class="anim-fade-in grid grid-cols-2 lg:grid-cols-4 gap-4 items-stretch">

        {{-- Kelengkapan --}}
        <div @mouseenter="activeKpi = 0"
             :class="activeKpi === 0 ? '-translate-y-1 shadow-lg shadow-sky-500/15 border-sky-400 dark:border-sky-500/70' : 'border-sky-200/80 dark:border-sky-900/50 shadow-2xs'"
             class="relative overflow-hidden rounded-2xl border bg-gradient-to-br from-white via-white to-sky-50/70 dark:from-slate-900 dark:via-slate-900 dark:to-sky-950/30 p-4 transition-all duration-300 flex flex-col justify-between">
            <div class="h-1 w-full bg-gradient-to-r from-sky-400 to-cyan-600 absolute top-0 left-0"></div>
            <div class="flex items-center justify-between gap-2 pt-0.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-sky-700 dark:text-sky-400">Kelengkapan</span>
                <span class="px-2 py-0.5 rounded-full font-mono text-[10px] font-semibold bg-sky-500/15 text-sky-700 dark:text-sky-300">CAPAIAN</span>
            </div>
            <div class="my-2.5 flex items-baseline justify-between tabular-nums">
                <span :class="activeKpi === 0 ? 'scale-105' : ''" class="text-2xl font-extrabold font-mono text-sky-600 dark:text-sky-400 origin-left transition-transform duration-300">{{ number_format($matrix['progress'], 1) }}%</span>
                <span class="text-[11px] font-mono text-slate-400">harian</span>
            </div>
            <div class="relative w-full h-1.5 rounded-full bg-sky-100 dark:bg-slate-800 overflow-hidden">
                <div class="relative h-full rounded-full bg-gradient-to-r from-sky-400 to-cyan-500 overflow-hidden anim-shimmer transition-all duration-500" style="width: {{ $progressVal }}%"></div>
            </div>
        </div>

        {{-- Data Masuk --}}
        <div @mouseenter="activeKpi = 1"
             :class="activeKpi === 1 ? '-translate-y-1 shadow-lg shadow-emerald-500/15 border-emerald-400 dark:border-emerald-500/70' : 'border-emerald-200/80 dark:border-emerald-900/50 shadow-2xs'"
             class="relative overflow-hidden rounded-2xl border bg-gradient-to-br from-white via-white to-emerald-50/70 dark:from-slate-900 dark:via-slate-900 dark:to-emerald-950/30 p-4 transition-all duration-300 flex flex-col justify-between">
            <div class="h-1 w-full bg-gradient-to-r from-emerald-400 to-teal-600 absolute top-0 left-0"></div>
            <div class="flex items-center justify-between gap-2 pt-0.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Data Masuk</span>
                <span class="px-2 py-0.5 rounded-full font-mono text-[10px] font-semibold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300">ADA</span>
            </div>
            <div class="my-2.5 flex items-baseline justify-between tabular-nums">
                <span :class="activeKpi === 1 ? 'scale-105' : ''" class="text-2xl font-extrabold font-mono text-emerald-600 dark:text-emerald-400 origin-left transition-transform duration-300">{{ $matrix['received'] }} <span class="text-sm font-semibold text-slate-400">/ 24</span></span>
                <span class="text-[11px] font-mono text-slate-400">jam</span>
            </div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 border-t border-emerald-100 dark:border-slate-800/80 pt-2">
                Sandi sinoptik tercatat
            </div>
        </div>

        {{-- Kosong / Missing --}}
        <div @mouseenter="activeKpi = 2"
             :class="activeKpi === 2 ? '-translate-y-1 shadow-lg shadow-rose-500/15 border-rose-400 dark:border-rose-500/70' : 'border-rose-200/80 dark:border-rose-900/50 shadow-2xs'"
             class="relative overflow-hidden rounded-2xl border bg-gradient-to-br from-white via-white to-rose-50/70 dark:from-slate-900 dark:via-slate-900 dark:to-rose-950/30 p-4 transition-all duration-300 flex flex-col justify-between">
            <div class="h-1 w-full bg-gradient-to-r from-rose-500 to-red-600 absolute top-0 left-0"></div>
            <div class="flex items-center justify-between gap-2 pt-0.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-rose-700 dark:text-rose-400">Kosong / Missing</span>
                <span class="px-2 py-0.5 rounded-full font-mono text-[10px] font-semibold bg-rose-500/15 text-rose-700 dark:text-rose-300">MISSING</span>
            </div>
            <div class="my-2.5 flex items-baseline justify-between tabular-nums">
                <span :class="activeKpi === 2 ? 'scale-105' : ''" class="text-2xl font-extrabold font-mono text-rose-600 dark:text-rose-400 origin-left transition-transform duration-300">{{ $matrix['missing'] }}</span>
                <span class="text-[11px] font-mono text-slate-400">jam</span>
            </div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 border-t border-rose-100 dark:border-slate-800/80 pt-2">
                Jam observasi terlewat
            </div>
        </div>

        {{-- Belum Jatuh Tempo --}}
        <div @mouseenter="activeKpi = 3"
             :class="activeKpi === 3 ? '-translate-y-1 shadow-lg shadow-indigo-500/15 border-indigo-400 dark:border-indigo-500/70' : 'border-indigo-200/80 dark:border-slate-800 shadow-2xs'"
             class="relative overflow-hidden rounded-2xl border bg-gradient-to-br from-white via-white to-indigo-50/60 dark:from-slate-900 dark:via-slate-900 dark:to-indigo-950/25 p-4 transition-all duration-300 flex flex-col justify-between">
            <div class="h-1 w-full bg-gradient-to-r from-indigo-400 to-purple-500 absolute top-0 left-0"></div>
            <div class="flex items-center justify-between gap-2 pt-0.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">Belum Jatuh Tempo</span>
                <span class="px-2 py-0.5 rounded-full font-mono text-[10px] font-semibold bg-indigo-500/15 text-indigo-700 dark:text-indigo-300">NANTI</span>
            </div>
            <div class="my-2.5 flex items-baseline justify-between tabular-nums">
                <span :class="activeKpi === 3 ? 'scale-105' : ''" class="text-2xl font-extrabold font-mono text-slate-700 dark:text-slate-200 origin-left transition-transform duration-300">{{ $matrix['upcoming'] }}</span>
                <span class="text-[11px] font-mono text-slate-400">jam</span>
            </div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 border-t border-slate-100 dark:border-slate-800/80 pt-2">
                Menunggu jadwal pengamatan
            </div>
        </div>
    </div>

    {{-- Unified Filter & 24-Hour Status Grid Card --}}
    <div style="animation-delay: 160ms"
         class="anim-fade-in rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/95 shadow-2xs overflow-hidden">

        {{-- Filter Toolbar --}}
        <div class="p-4 sm:px-5 border-b border-slate-200/80 dark:border-slate-800/80 bg-gradient-to-r from-slate-50/80 via-white to-sky-50/40 dark:from-slate-900 dark:via-slate-900 dark:to-sky-950/20">
            <form method="GET" action="{{ route('app.mon.sinoptik') }}" class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-3">
                <div class="flex flex-wrap items-end gap-3">
                    <div>
                        <label for="date" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                            Tanggal Matriks (UTC)
                        </label>
                        <input type="date" id="date" name="date" value="{{ $selectedDate }}"
                               class="h-9.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 text-xs font-mono font-semibold text-slate-900 dark:text-white [color-scheme:light] dark:[color-scheme:dark] hover:border-sky-400 focus:bg-white dark:focus:bg-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-hidden transition-all">
                    </div>

                    <div>
                        <label for="month" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                            Bulan Rekap
                        </label>
                        <input type="month" id="month" name="month" value="{{ $selectedMonth }}"
                               class="h-9.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 text-xs font-mono font-semibold text-slate-900 dark:text-white [color-scheme:light] dark:[color-scheme:dark] hover:border-sky-400 focus:bg-white dark:focus:bg-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-hidden transition-all">
                    </div>

                    <button type="submit"
                            class="h-9.5 inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-sky-500 to-cyan-500 hover:from-sky-400 hover:to-cyan-400 px-4 text-xs font-semibold text-white shadow-sm hover:shadow-md hover:-translate-y-0.5 active:scale-95 transition-all cursor-pointer">
                        <span>Tampilkan</span>
                    </button>
                </div>

                {{-- Legend --}}
                <div class="flex flex-wrap items-center gap-2 text-[10.5px] font-mono">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/25 font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Ada
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-500/25 font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Kosong
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border border-slate-200/70 dark:border-slate-700/70">
                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Nanti
                    </span>
                </div>
            </form>
        </div>

        {{-- 24-Hour Slots Section --}}
        <div class="p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-800 dark:text-slate-100">
                        Status Pengamatan Per Jam — {{ $matrix['periode'] }} (UTC)
                    </h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        Jam sinoptik utama (00, 03, 06, 09, 12, 15, 18, 21 UTC) ditandai garis aksen biru di bagian atas.
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-4 sm:grid-cols-6 md:grid-cols-8 lg:grid-cols-12 gap-2.5">
                @foreach ($matrix['slots'] as $slot)
                    @php
                        $isMainSynop = in_array((string) $slot['hour'], $mainSynopHours, true);
                        $box = match ($slot['status']) {
                            'present' => 'border-emerald-500/35 bg-emerald-500/10 text-emerald-800 dark:text-emerald-200 hover:border-emerald-400 hover:bg-emerald-500/20 hover:shadow-emerald-500/10',
                            'missing' => 'border-rose-500/35 bg-rose-500/10 text-rose-800 dark:text-rose-200 hover:border-rose-400 hover:bg-rose-500/20 hover:shadow-rose-500/10',
                            default   => 'border-slate-200 dark:border-slate-800 bg-slate-50/80 dark:bg-slate-950/60 text-slate-500 dark:text-slate-400 hover:border-sky-400/60',
                        };
                        $dot = match ($slot['status']) {
                            'present' => 'bg-emerald-500',
                            'missing' => 'bg-rose-500 animate-pulse',
                            default   => 'bg-slate-400 dark:bg-slate-600',
                        };
                        $label = match ($slot['status']) {
                            'present' => 'Ada',
                            'missing' => 'Kosong',
                            default   => 'Nanti',
                        };
                    @endphp
                    <div class="group relative overflow-hidden rounded-xl border p-2.5 text-center transition-all duration-200 hover:-translate-y-1 hover:shadow-md {{ $box }}">
                        @if ($isMainSynop)
                            <div class="h-0.5 w-full bg-gradient-to-r from-sky-400 to-indigo-500 absolute top-0 left-0"></div>
                        @endif
                        <div class="font-mono text-xs font-extrabold">{{ $slot['hour'] }}:00</div>
                        <div class="mt-1 inline-flex items-center justify-center gap-1 font-mono text-[10.5px] font-semibold">
                            <span class="w-1.5 h-1.5 rounded-full {{ $dot }}"></span>
                            <span>{{ $label }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Clean & Scannable Rekap Bulanan Table --}}
    <div style="animation-delay: 240ms"
         class="anim-fade-in rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/95 shadow-2xs overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200/80 dark:border-slate-800/80 bg-gradient-to-r from-slate-50/80 via-white to-sky-50/40 dark:from-slate-900 dark:via-slate-900 dark:to-sky-950/20 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-800 dark:text-slate-100">
                    Riwayat Kelengkapan Bulanan ({{ $selectedMonth }})
                </h2>
            </div>
            <span class="font-mono text-[11px] text-slate-400">{{ count($history) }} hari tercatat</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-xs text-left border-collapse tabular-nums">
                <thead>
                    <tr class="bg-slate-100/90 dark:bg-slate-950/90 text-slate-600 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800 text-[11px] uppercase tracking-wider font-bold">
                        <th class="w-40 px-5 py-3.5 whitespace-nowrap text-sky-700 dark:text-sky-300">Periode (UTC)</th>
                        <th class="w-32 px-4 py-3.5 whitespace-nowrap">Terisi</th>
                        <th class="w-48 px-4 py-3.5 whitespace-nowrap">Persentase</th>
                        <th class="px-5 py-3.5">Jam Belum Terisi (UTC)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800/70">
                    @forelse ($history as $item)
                        @php
                            $rowPct = min(100, max(0, (float) ($item['progress'] ?? 0)));
                        @endphp
                        <tr class="group hover:bg-gradient-to-r hover:from-sky-500/10 hover:via-cyan-500/5 hover:to-transparent dark:hover:from-sky-500/15 dark:hover:via-cyan-500/10 dark:hover:to-transparent transition-all duration-150">
                            <td class="px-5 py-3.5 align-top whitespace-nowrap font-mono font-bold border-l-2 border-transparent group-hover:border-sky-500 transition-colors">
                                <a href="{{ route('app.mon.sinoptik', ['date' => $item['periode'], 'month' => $selectedMonth]) }}"
                                   class="inline-flex items-center gap-1.5 text-sky-600 dark:text-sky-400 group-hover:translate-x-0.5 hover:underline transition-transform">
                                    <span>{{ $item['periode'] }}</span>
                                    <span class="opacity-0 group-hover:opacity-100 transition-opacity text-[10px]">&rarr;</span>
                                </a>
                            </td>

                            <td class="px-4 py-3.5 align-top whitespace-nowrap font-mono font-semibold text-slate-700 dark:text-slate-300">
                                {{ $item['received'] }} <span class="text-slate-400">/ 24 jam</span>
                            </td>

                            <td class="px-4 py-3.5 align-top whitespace-nowrap">
                                <div class="flex items-center gap-2.5">
                                    <div class="relative w-24 h-1.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                        <div class="h-full rounded-full {{ $rowPct >= 100 ? 'bg-gradient-to-r from-emerald-400 to-teal-500' : 'bg-gradient-to-r from-sky-400 to-cyan-500' }} transition-all duration-300" style="width: {{ $rowPct }}%"></div>
                                    </div>
                                    <span class="font-mono font-bold {{ $rowPct >= 100 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-800 dark:text-slate-100' }}">
                                        {{ number_format($item['progress'], 1) }}%
                                    </span>
                                </div>
                            </td>

                            <td class="px-5 py-3.5 align-top">
                                @if (empty($item['missing_hours']))
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full font-mono text-[10.5px] font-bold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/25">
                                        ✓ Lengkap 24 jam
                                    </span>
                                @else
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($item['missing_hours'] as $mh)
                                            <span class="px-2 py-0.5 rounded-md font-mono text-[10.5px] font-bold bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-500/25">
                                                {{ $mh }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center text-xs text-slate-500 dark:text-slate-400">
                                Belum ada catatan monitoring sinoptik untuk bulan {{ $selectedMonth }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection