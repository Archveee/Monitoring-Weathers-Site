@extends('layouts.app')

@section('title', 'Monitoring Peralatan')

@section('content')
@php
    $totalEq = max(1, (int) ($summary['total'] ?? 0));
    $hasEq = ($summary['total'] ?? 0) > 0;
    $onlinePct = $hasEq ? (int) round((($summary['online'] ?? 0) / $totalEq) * 100) : 0;
    $warningPct = $hasEq ? (int) round((($summary['warning'] ?? 0) / $totalEq) * 100) : 0;
    $offlinePct = $hasEq ? (int) round((($summary['offline'] ?? 0) / $totalEq) * 100) : 0;
    $nodataPct = $hasEq ? (int) round((($summary['nodata'] ?? 0) / $totalEq) * 100) : 0;
@endphp

<style>
    @keyframes monFadeInUp {
        from { opacity: 0; transform: translateY(12px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes monRunShimmer {
        0% { transform: translateX(-100%); }
        100% { transform: translateX(250%); }
    }
    .anim-fade-in {
        opacity: 0;
        animation: monFadeInUp 0.45s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
    .anim-shimmer::after {
        content: "";
        position: absolute;
        inset: 0;
        width: 45%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.45), transparent);
        animation: monRunShimmer 2.6s infinite linear;
    }
</style>

<script>
    window.monPeralatanPage = function () {
        return {
            search: '',
            showAlert: true,
            activeKpi: 0,
            kpiPaused: false,
            kpiTimer: null,

            init() {
                this.kpiTimer = setInterval(() => {
                    if (!this.kpiPaused) {
                        this.activeKpi = (this.activeKpi + 1) % 5;
                    }
                }, 1200);
            }
        };
    };
</script>

<div x-data="monPeralatanPage()" class="space-y-6 pb-10">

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
                        TELEMETRI &amp; SENSOR
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full font-mono text-[11px] font-semibold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                        LIVE STATUS
                    </span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-mono font-semibold bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 border border-indigo-500/25">
                        {{ $summary['total'] }} UNIT TERDAFTAR
                    </span>
                </div>

                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight bg-gradient-to-r from-slate-900 via-sky-900 to-indigo-900 dark:from-white dark:via-sky-200 dark:to-indigo-200 bg-clip-text text-transparent">
                        Monitoring Peralatan
                    </h1>
                    <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">
                        Status real-time konektivitas sensor &amp; peralatan operasional stasiun.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ route('app.mon.peralatan') }}"
                   class="group inline-flex items-center gap-2 whitespace-nowrap rounded-xl border border-sky-200 dark:border-slate-700 bg-white/95 dark:bg-slate-800/90 hover:border-sky-400 dark:hover:border-sky-500 hover:bg-sky-50 dark:hover:bg-sky-950/60 hover:text-sky-700 dark:hover:text-sky-300 hover:shadow-md hover:-translate-y-0.5 active:scale-95 px-3.5 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200 shadow-2xs transition-all duration-200">
                    <svg width="14" height="14" class="w-3.5 h-3.5 text-sky-500 shrink-0 transition-transform duration-500 group-hover:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>Refresh</span>
                </a>

                <a href="{{ route('app.sys.peralatan') }}"
                   class="inline-flex items-center gap-2 whitespace-nowrap rounded-xl bg-gradient-to-r from-sky-500 via-cyan-600 to-indigo-600 hover:from-sky-400 hover:via-cyan-500 hover:to-indigo-500 px-4 py-2.5 text-xs font-semibold text-white shadow-md shadow-sky-500/25 hover:shadow-lg hover:-translate-y-0.5 active:scale-95 transition-all duration-200">
                    <svg width="14" height="14" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>Kelola Master Alat</span>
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

    {{-- 5 Interactive Filter Status Cards (Auto-Hover Cycle + Running Shimmer) --}}
    <div @mouseenter="kpiPaused = true" @mouseleave="kpiPaused = false"
         style="animation-delay: 80ms"
         class="anim-fade-in grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5 items-stretch">

        {{-- Total --}}
        <a href="{{ route('app.mon.peralatan') }}"
           @mouseenter="activeKpi = 0"
           :class="activeKpi === 0 ? '-translate-y-1 shadow-lg shadow-sky-500/15 border-sky-400 dark:border-sky-500/70' : ''"
           class="group relative overflow-hidden rounded-2xl border p-4 transition-all duration-300 flex flex-col justify-between {{ $toneFilter === '' ? 'border-sky-500 ring-2 ring-sky-500/20 bg-gradient-to-br from-sky-50/90 via-white to-cyan-50/70 dark:from-sky-950/40 dark:via-slate-900 dark:to-cyan-950/30 shadow-md shadow-sky-500/10' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 shadow-2xs' }}">
            <div class="h-1 w-full bg-gradient-to-r from-sky-400 to-cyan-500 absolute top-0 left-0"></div>
            <div class="flex items-center justify-between gap-2 pt-0.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">Total Dimonitor</span>
                <span class="px-2 py-0.5 rounded-full font-mono text-[10px] font-semibold bg-sky-500/15 text-sky-700 dark:text-sky-300">ALL</span>
            </div>
            <div class="my-2.5 flex items-baseline justify-between tabular-nums">
                <span :class="activeKpi === 0 ? 'scale-105' : ''" class="text-2xl font-extrabold font-mono text-slate-900 dark:text-white origin-left transition-transform duration-300">{{ $summary['total'] }}</span>
                <span class="text-[11px] font-mono text-slate-400">unit</span>
            </div>
            <div class="relative w-full h-1.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                <div class="relative h-full rounded-full bg-gradient-to-r from-sky-400 to-cyan-500 overflow-hidden anim-shimmer" style="width: 100%"></div>
            </div>
        </a>

        {{-- Online --}}
        <a href="{{ route('app.mon.peralatan', ['status' => 'emerald']) }}"
           @mouseenter="activeKpi = 1"
           :class="activeKpi === 1 ? '-translate-y-1 shadow-lg shadow-emerald-500/15 border-emerald-400 dark:border-emerald-500/70' : ''"
           class="group relative overflow-hidden rounded-2xl border p-4 transition-all duration-300 flex flex-col justify-between {{ $toneFilter === 'emerald' ? 'border-emerald-500 ring-2 ring-emerald-500/20 bg-gradient-to-br from-emerald-50/90 via-white to-teal-50/70 dark:from-emerald-950/40 dark:via-slate-900 dark:to-teal-950/30 shadow-md shadow-emerald-500/10' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 shadow-2xs' }}">
            <div class="h-1 w-full bg-gradient-to-r from-emerald-400 to-teal-500 absolute top-0 left-0"></div>
            <div class="flex items-center justify-between gap-2 pt-0.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Online (&le; 15m)</span>
                <span class="px-2 py-0.5 rounded-full font-mono text-[10px] font-semibold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300">{{ $onlinePct }}%</span>
            </div>
            <div class="my-2.5 flex items-baseline justify-between tabular-nums">
                <span :class="activeKpi === 1 ? 'scale-105' : ''" class="text-2xl font-extrabold font-mono text-emerald-600 dark:text-emerald-400 origin-left transition-transform duration-300">{{ $summary['online'] }}</span>
                <span class="text-[11px] font-mono text-emerald-600/70 dark:text-emerald-400/70">aktif</span>
            </div>
            <div class="relative w-full h-1.5 rounded-full bg-emerald-100 dark:bg-slate-800 overflow-hidden">
                <div class="relative h-full rounded-full bg-gradient-to-r from-emerald-400 to-teal-500 overflow-hidden anim-shimmer" style="width: {{ $onlinePct }}%"></div>
            </div>
        </a>

        {{-- Warning --}}
        <a href="{{ route('app.mon.peralatan', ['status' => 'amber']) }}"
           @mouseenter="activeKpi = 2"
           :class="activeKpi === 2 ? '-translate-y-1 shadow-lg shadow-amber-500/15 border-amber-400 dark:border-amber-500/70' : ''"
           class="group relative overflow-hidden rounded-2xl border p-4 transition-all duration-300 flex flex-col justify-between {{ $toneFilter === 'amber' ? 'border-amber-500 ring-2 ring-amber-500/20 bg-gradient-to-br from-amber-50/90 via-white to-orange-50/70 dark:from-amber-950/40 dark:via-slate-900 dark:to-orange-950/30 shadow-md shadow-amber-500/10' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 shadow-2xs' }}">
            <div class="h-1 w-full bg-gradient-to-r from-amber-400 to-orange-500 absolute top-0 left-0"></div>
            <div class="flex items-center justify-between gap-2 pt-0.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-400">Warning (16–60m)</span>
                <span class="px-2 py-0.5 rounded-full font-mono text-[10px] font-semibold bg-amber-500/15 text-amber-700 dark:text-amber-300">{{ $warningPct }}%</span>
            </div>
            <div class="my-2.5 flex items-baseline justify-between tabular-nums">
                <span :class="activeKpi === 2 ? 'scale-105' : ''" class="text-2xl font-extrabold font-mono text-amber-600 dark:text-amber-400 origin-left transition-transform duration-300">{{ $summary['warning'] }}</span>
                <span class="text-[11px] font-mono text-amber-600/70 dark:text-amber-400/70">jeda</span>
            </div>
            <div class="relative w-full h-1.5 rounded-full bg-amber-100 dark:bg-slate-800 overflow-hidden">
                <div class="h-full rounded-full bg-gradient-to-r from-amber-400 to-orange-500 transition-all duration-500" style="width: {{ $warningPct }}%"></div>
            </div>
        </a>

        {{-- Offline --}}
        <a href="{{ route('app.mon.peralatan', ['status' => 'rose']) }}"
           @mouseenter="activeKpi = 3"
           :class="activeKpi === 3 ? '-translate-y-1 shadow-lg shadow-rose-500/15 border-rose-400 dark:border-rose-500/70' : ''"
           class="group relative overflow-hidden rounded-2xl border p-4 transition-all duration-300 flex flex-col justify-between {{ $toneFilter === 'rose' ? 'border-rose-500 ring-2 ring-rose-500/20 bg-gradient-to-br from-rose-50/90 via-white to-red-50/70 dark:from-rose-950/40 dark:via-slate-900 dark:to-red-950/30 shadow-md shadow-rose-500/10' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 shadow-2xs' }}">
            <div class="h-1 w-full bg-gradient-to-r from-rose-500 to-red-600 absolute top-0 left-0"></div>
            <div class="flex items-center justify-between gap-2 pt-0.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-rose-700 dark:text-rose-400">Offline (&gt; 60m)</span>
                <span class="px-2 py-0.5 rounded-full font-mono text-[10px] font-semibold bg-rose-500/15 text-rose-700 dark:text-rose-300">{{ $offlinePct }}%</span>
            </div>
            <div class="my-2.5 flex items-baseline justify-between tabular-nums">
                <span :class="activeKpi === 3 ? 'scale-105' : ''" class="text-2xl font-extrabold font-mono text-rose-600 dark:text-rose-400 origin-left transition-transform duration-300">{{ $summary['offline'] }}</span>
                <span class="text-[11px] font-mono text-rose-600/70 dark:text-rose-400/70">terputus</span>
            </div>
            <div class="relative w-full h-1.5 rounded-full bg-rose-100 dark:bg-slate-800 overflow-hidden">
                <div class="h-full rounded-full bg-gradient-to-r from-rose-500 to-red-600 transition-all duration-500" style="width: {{ $offlinePct }}%"></div>
            </div>
        </a>

        {{-- Belum Ada Data --}}
        <a href="{{ route('app.mon.peralatan', ['status' => 'slate']) }}"
           @mouseenter="activeKpi = 4"
           :class="activeKpi === 4 ? '-translate-y-1 shadow-lg shadow-slate-500/15 border-slate-400 dark:border-slate-500/70' : ''"
           class="col-span-2 sm:col-span-1 group relative overflow-hidden rounded-2xl border p-4 transition-all duration-300 flex flex-col justify-between {{ $toneFilter === 'slate' ? 'border-slate-500 ring-2 ring-slate-500/20 bg-slate-100/90 dark:bg-slate-800/80 shadow-md' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 shadow-2xs' }}">
            <div class="h-1 w-full bg-gradient-to-r from-slate-400 to-slate-600 absolute top-0 left-0"></div>
            <div class="flex items-center justify-between gap-2 pt-0.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400">Belum Ada Data</span>
                <span class="px-2 py-0.5 rounded-full font-mono text-[10px] font-semibold bg-slate-500/15 text-slate-600 dark:text-slate-300">{{ $nodataPct }}%</span>
            </div>
            <div class="my-2.5 flex items-baseline justify-between tabular-nums">
                <span :class="activeKpi === 4 ? 'scale-105' : ''" class="text-2xl font-extrabold font-mono text-slate-700 dark:text-slate-300 origin-left transition-transform duration-300">{{ $summary['nodata'] }}</span>
                <span class="text-[11px] font-mono text-slate-400">kosong</span>
            </div>
            <div class="relative w-full h-1.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                <div class="h-full rounded-full bg-slate-400 dark:bg-slate-500 transition-all duration-500" style="width: {{ $nodataPct }}%"></div>
            </div>
        </a>
    </div>

    {{-- Quick Search Bar --}}
    <div style="animation-delay: 160ms"
         class="anim-fade-in flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 px-4 py-3 shadow-2xs">
        <div class="flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-300">
            <span class="w-2 h-2 rounded-full bg-sky-500 animate-pulse"></span>
            <span>Daftar Peralatan Operasional ({{ count($equipments) }} ditampilkan)</span>
        </div>

        <div class="relative w-full sm:w-72">
            <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input type="text" x-model="search" placeholder="Cari nama alat atau merk/tipe..."
                   class="w-full h-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 pl-9 pr-3 text-xs text-slate-800 dark:text-slate-200 placeholder:text-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-hidden transition-all">
        </div>
    </div>

    {{-- Grid Kartu Peralatan (Smooth Fade In/Out on Search + Hover Lift) --}}
    <div style="animation-delay: 220ms" class="anim-fade-in grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        @forelse ($equipments as $eq)
            @php
                $toneConfig = match ($eq['tone']) {
                    'emerald' => [
                        'bar'   => 'from-emerald-400 to-teal-500',
                        'badge' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/30',
                        'dot'   => 'bg-emerald-500 animate-ping',
                        'hover' => 'hover:border-emerald-400/80 hover:shadow-emerald-500/10',
                    ],
                    'amber' => [
                        'bar'   => 'from-amber-400 to-orange-500',
                        'badge' => 'bg-amber-500/15 text-amber-700 dark:text-amber-300 border-amber-500/30',
                        'dot'   => 'bg-amber-500 animate-pulse',
                        'hover' => 'hover:border-amber-400/80 hover:shadow-amber-500/10',
                    ],
                    'rose' => [
                        'bar'   => 'from-rose-500 to-red-600',
                        'badge' => 'bg-rose-500/15 text-rose-700 dark:text-rose-300 border-rose-500/30',
                        'dot'   => 'bg-rose-500',
                        'hover' => 'hover:border-rose-400/80 hover:shadow-rose-500/10',
                    ],
                    default => [
                        'bar'   => 'from-slate-400 to-slate-500',
                        'badge' => 'bg-slate-500/15 text-slate-600 dark:text-slate-300 border-slate-500/25',
                        'dot'   => 'bg-slate-400',
                        'hover' => 'hover:border-sky-400/80 hover:shadow-sky-500/10',
                    ],
                };
                $searchHaystack = mb_strtolower(($eq['nama_alat'] ?? '') . ' ' . ($eq['merk_tipe'] ?? ''));
            @endphp
            <div x-show="!search || @js($searchHaystack).includes(search.toLowerCase())"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 class="group relative overflow-hidden flex flex-col justify-between rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/95 p-4.5 shadow-2xs {{ $toneConfig['hover'] }} hover:shadow-lg hover:-translate-y-1 transition-all duration-200">
                <div class="h-1 w-full bg-gradient-to-r {{ $toneConfig['bar'] }} absolute top-0 left-0 opacity-85 group-hover:opacity-100 transition-opacity"></div>

                <div class="flex items-start gap-3.5 pt-1">
                    <div class="relative shrink-0 overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50 dark:bg-slate-950">
                        <img src="{{ $eq['image_url'] }}" onerror="this.src='{{ $eq['fallback_url'] }}'" alt="{{ $eq['nama_alat'] }}"
                             class="h-14 w-14 object-cover transition-transform duration-300 group-hover:scale-105">
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="truncate text-sm font-extrabold text-slate-900 dark:text-white group-hover:text-sky-600 dark:group-hover:text-sky-300 transition-colors">
                                {{ $eq['nama_alat'] }}
                            </h3>
                            <span class="shrink-0 inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 font-mono text-[10.5px] font-bold {{ $toneConfig['badge'] }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $toneConfig['dot'] }}"></span>
                                <span>{{ $eq['status_label'] }}</span>
                            </span>
                        </div>

                        <p class="mt-0.5 truncate text-xs text-slate-500 dark:text-slate-400">
                            {{ $eq['merk_tipe'] ?? '—' }}
                        </p>

                        <div class="mt-3 rounded-xl bg-slate-50/90 dark:bg-slate-950/70 border border-slate-200/70 dark:border-slate-800/80 px-3 py-2 text-xs space-y-0.5 group-hover:border-sky-500/25 transition-colors">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-500 dark:text-slate-400">Update:</span>
                                <strong class="font-mono text-[11px] font-semibold text-slate-800 dark:text-slate-200">{{ $eq['last_update_wib'] }}</strong>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-400 text-[11px]">Selisih:</span>
                                <span class="font-mono text-[11px] text-slate-500 dark:text-slate-400">{{ $eq['relative_time'] }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-4 flex items-center justify-between border-t border-slate-100 dark:border-slate-800/80 pt-3">
                    <span class="font-mono text-[10.5px] text-slate-400">ID #{{ $eq['id'] }}</span>
                    <form method="POST" action="{{ route('app.mon.peralatan.touch', $eq['id']) }}">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-sky-500/25 bg-sky-500/10 hover:bg-sky-500 text-sky-700 dark:text-sky-300 hover:text-white hover:shadow-sm px-3 py-1.5 text-[11px] font-semibold transition-all duration-200 cursor-pointer">
                            <svg width="12" height="12" class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span>Catat Update Sekarang</span>
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="col-span-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 px-6 py-16 text-center">
                <div class="max-w-md mx-auto space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-sky-500/15 text-sky-600 dark:text-sky-400 flex items-center justify-center mx-auto">
                        <svg width="20" height="20" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Tidak Ada Peralatan Ditemukan</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Tidak ada sensor atau peralatan yang masuk dalam kategori filter saat ini.
                    </p>
                    @if ($toneFilter !== '')
                        <div class="pt-1">
                            <a href="{{ route('app.mon.peralatan') }}"
                               class="inline-flex items-center rounded-xl bg-sky-500 hover:bg-sky-600 px-4 py-2 text-xs font-semibold text-white transition">
                                Tampilkan Semua Peralatan
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        @endforelse
    </div>
</div>
@endsection