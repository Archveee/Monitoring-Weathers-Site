@extends('layouts.app')

@section('title', 'Observer on Duty')

@section('content')
@php
    $completePct = ($stats['total_days'] ?? 0) > 0
        ? min(100, (int) round((($stats['complete_days'] ?? 0) / $stats['total_days']) * 100))
        : 0;

    $totalShiftSlots = max(1, ($stats['total_days'] ?? 0) * 2);
    $filledShiftSlots = ($stats['shift1_filled'] ?? 0) + ($stats['shift2_filled'] ?? 0);
    $shiftFillPct = ($stats['total_days'] ?? 0) > 0
        ? min(100, (int) round(($filledShiftSlots / $totalShiftSlots) * 100))
        : 0;

    $isShift1Active = str_contains((string) ($state['period_label'] ?? ''), '1')
        || str_contains((string) ($state['period_label'] ?? ''), '00');
@endphp

<script>
    window.observerDutyPage = function () {
        return {
            activeKpi: 0,
            kpiPaused: false,
            kpiTimer: null,

            init() {
                this.startKpiCycle();
            },
            startKpiCycle() {
                if (this.kpiTimer) clearInterval(this.kpiTimer);
                this.kpiTimer = setInterval(() => {
                    if (!this.kpiPaused) {
                        this.activeKpi = (this.activeKpi + 1) % 4;
                    }
                }, 1000);
            }
        };
    };
</script>

<div x-data="observerDutyPage()" class="space-y-6 pb-10">

    {{-- Page Header Banner --}}
    <div class="relative z-20 rounded-2xl border border-sky-200/80 dark:border-slate-800 bg-gradient-to-br from-white via-sky-50/50 to-indigo-50/60 dark:from-slate-900 dark:via-sky-950/25 dark:to-indigo-950/30 p-5 sm:p-6 shadow-xs">
        {{-- Decorative Background Layer --}}
        <div class="pointer-events-none absolute inset-0 overflow-hidden rounded-2xl">
            <div class="h-1 w-full bg-gradient-to-r from-sky-500 via-cyan-400 via-emerald-400 to-indigo-500 absolute top-0 left-0"></div>
            <div class="absolute -right-16 -top-16 h-56 w-56 rounded-full bg-sky-500/15 blur-3xl"></div>
            <div class="absolute -left-16 -bottom-16 h-48 w-48 rounded-full bg-indigo-500/15 blur-3xl"></div>
        </div>

        <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="min-w-0 space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full font-mono text-[11px] font-semibold bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-500/25">
                        {{ $state['date'] }} UTC
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full font-mono text-[11px] font-semibold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        {{ $state['period_label'] }}
                    </span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-mono font-semibold bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 border border-indigo-500/25">
                        2 SHIFT · 12 JAM UTC
                    </span>
                </div>

                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight bg-gradient-to-r from-slate-900 via-sky-900 to-indigo-900 dark:from-white dark:via-sky-200 dark:to-indigo-200 bg-clip-text text-transparent">
                        Observer on Duty
                    </h1>
                    <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">
                        Pencatatan jadwal dan riwayat petugas jaga observasi meteorologi harian <span class="font-mono font-semibold text-sky-600 dark:text-sky-400 whitespace-nowrap">(UTC)</span>
                    </p>
                </div>
            </div>

            {{-- Action Buttons --}}
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ route('app.ops.observer.export-csv', ['month' => $month]) }}"
                   class="group inline-flex items-center gap-2 whitespace-nowrap rounded-xl border border-sky-200 dark:border-slate-700 bg-white/95 dark:bg-slate-800/90 hover:border-sky-400 dark:hover:border-sky-500 hover:bg-sky-50 dark:hover:bg-sky-950/60 hover:text-sky-700 dark:hover:text-sky-300 hover:shadow-md hover:shadow-sky-500/15 hover:-translate-y-0.5 active:scale-95 px-3.5 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200 shadow-2xs transition-all duration-200">
                    <svg width="14" height="14" class="w-3.5 h-3.5 text-sky-500 shrink-0 transition-transform duration-200 group-hover:translate-y-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Export CSV</span>
                </a>

                <button type="button" onclick="openDutyModal()"
                        class="group inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl bg-gradient-to-r from-sky-500 via-cyan-600 to-indigo-600 hover:from-sky-400 hover:via-cyan-500 hover:to-indigo-500 px-4 py-2.5 text-xs font-semibold text-white shadow-md shadow-sky-500/30 hover:shadow-lg hover:shadow-indigo-500/35 hover:-translate-y-0.5 active:scale-95 transition-all duration-200 cursor-pointer">
                    <span class="text-sm font-bold leading-none transition-transform duration-200 group-hover:rotate-90">+</span>
                    <span>Catat Jadwal</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Alerts --}}
    @if (session('success'))
        <div class="flex items-center gap-2.5 rounded-2xl border border-emerald-500/40 bg-gradient-to-r from-emerald-500/15 to-teal-500/10 px-4 py-3 text-xs font-medium text-emerald-800 dark:text-emerald-200 shadow-xs transition-all">
            <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-500 text-white text-[11px] font-bold shadow-xs">✓</span>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="flex items-start gap-2.5 rounded-2xl border border-rose-500/40 bg-gradient-to-r from-rose-500/15 to-orange-500/10 px-4 py-3 text-xs text-rose-800 dark:text-rose-200 shadow-xs">
            <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-rose-500 text-white text-[11px] font-bold mt-0.5">!</span>
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- 4 Harmonized Colorful KPI Cards (Presisi Sejajar + Auto-Hover Cycle 1 Detik) --}}
    <div @mouseenter="kpiPaused = true" @mouseleave="kpiPaused = false"
         class="relative z-10 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 items-stretch">

        {{-- KPI 1 (Index 0): Periode 1 Hari Ini — Sky / Cyan Theme --}}
        <div @mouseenter="activeKpi = 0"
             :class="activeKpi === 0
                ? 'border-sky-400 dark:border-sky-500/70 -translate-y-1 shadow-lg shadow-sky-500/15'
                : 'border-sky-200/80 dark:border-sky-900/50 shadow-2xs'"
             class="group relative overflow-hidden rounded-2xl border bg-gradient-to-br from-white via-white to-sky-50/70 dark:from-slate-900 dark:via-slate-900 dark:to-sky-950/30 p-4 transition-all duration-300 flex flex-col justify-between">
            <div :class="activeKpi === 0 ? 'opacity-100' : 'opacity-75'"
                 class="h-1 w-full bg-gradient-to-r from-sky-400 to-cyan-600 absolute top-0 left-0 transition-opacity duration-300"></div>

            <div class="flex items-center justify-between gap-2 pt-0.5 min-w-0">
                <div class="flex items-center gap-2 min-w-0">
                    <span :class="activeKpi === 0 ? 'bg-sky-500 text-white scale-105' : 'bg-sky-500/15 text-sky-600 dark:text-sky-400'"
                          class="w-6 h-6 rounded-lg shrink-0 flex items-center justify-center transition-all duration-300">
                        <svg width="13" height="13" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    </span>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 truncate">
                        Periode 1 · Hari Ini
                    </span>
                </div>
                <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-500/20 whitespace-nowrap">
                    00–12 UTC
                </span>
            </div>

            <div class="my-3 min-h-8 flex items-center justify-between gap-2 overflow-hidden">
                <div :class="activeKpi === 0 ? 'scale-[1.02]' : ''"
                     class="text-base sm:text-lg font-extrabold tracking-tight {{ !empty($state['observer_1_name']) ? 'text-sky-700 dark:text-sky-300' : 'text-slate-400 dark:text-slate-500 italic' }} origin-left transition-transform duration-300 truncate">
                    {{ $state['observer_1_name'] ?? 'Belum diisi' }}
                </div>
            </div>

            <div class="pt-2.5 border-t border-sky-100 dark:border-slate-800/80 flex items-center justify-between gap-2 text-[11px] tabular-nums whitespace-nowrap">
                <span class="text-slate-500 dark:text-slate-400 shrink-0">07:00–19:00 WIB</span>
                <span class="font-mono font-semibold {{ !empty($state['observer_1_name']) ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-500' }} shrink-0">
                    {{ !empty($state['observer_1_name']) ? ($isShift1Active ? '● Bertugas' : 'Terjadwal') : 'Menunggu' }}
                </span>
            </div>
        </div>

        {{-- KPI 2 (Index 1): Periode 2 Hari Ini — Indigo / Purple Theme --}}
        <div @mouseenter="activeKpi = 1"
             :class="activeKpi === 1
                ? 'border-indigo-400 dark:border-indigo-500/70 -translate-y-1 shadow-lg shadow-indigo-500/15'
                : 'border-indigo-200/80 dark:border-indigo-900/50 shadow-2xs'"
             class="group relative overflow-hidden rounded-2xl border bg-gradient-to-br from-white via-white to-indigo-50/70 dark:from-slate-900 dark:via-slate-900 dark:to-indigo-950/30 p-4 transition-all duration-300 flex flex-col justify-between">
            <div :class="activeKpi === 1 ? 'opacity-100' : 'opacity-75'"
                 class="h-1 w-full bg-gradient-to-r from-indigo-500 to-purple-600 absolute top-0 left-0 transition-opacity duration-300"></div>

            <div class="flex items-center justify-between gap-2 pt-0.5 min-w-0">
                <div class="flex items-center gap-2 min-w-0">
                    <span :class="activeKpi === 1 ? 'bg-indigo-500 text-white scale-105' : 'bg-indigo-500/15 text-indigo-600 dark:text-indigo-400'"
                          class="w-6 h-6 rounded-lg shrink-0 flex items-center justify-center transition-all duration-300">
                        <svg width="13" height="13" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                    </span>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 truncate">
                        Periode 2 · Hari Ini
                    </span>
                </div>
                <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 border border-indigo-500/20 whitespace-nowrap">
                    12–24 UTC
                </span>
            </div>

            <div class="my-3 min-h-8 flex items-center justify-between gap-2 overflow-hidden">
                <div :class="activeKpi === 1 ? 'scale-[1.02]' : ''"
                     class="text-base sm:text-lg font-extrabold tracking-tight {{ !empty($state['observer_2_name']) ? 'text-indigo-700 dark:text-indigo-300' : 'text-slate-400 dark:text-slate-500 italic' }} origin-left transition-transform duration-300 truncate">
                    {{ $state['observer_2_name'] ?? 'Belum diisi' }}
                </div>
            </div>

            <div class="pt-2.5 border-t border-indigo-100 dark:border-slate-800/80 flex items-center justify-between gap-2 text-[11px] tabular-nums whitespace-nowrap">
                <span class="text-slate-500 dark:text-slate-400 shrink-0">19:00–07:00 WIB</span>
                <span class="font-mono font-semibold {{ !empty($state['observer_2_name']) ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-500' }} shrink-0">
                    {{ !empty($state['observer_2_name']) ? (!$isShift1Active ? '● Bertugas' : 'Terjadwal') : 'Menunggu' }}
                </span>
            </div>
        </div>

        {{-- KPI 3 (Index 2): Tercatat Bulan Ini — Emerald / Teal Theme --}}
        <div @mouseenter="activeKpi = 2"
             :class="activeKpi === 2
                ? 'border-emerald-400 dark:border-emerald-500/70 -translate-y-1 shadow-lg shadow-emerald-500/15'
                : 'border-emerald-200/80 dark:border-emerald-900/50 shadow-2xs'"
             class="group relative overflow-hidden rounded-2xl border bg-gradient-to-br from-white via-white to-emerald-50/70 dark:from-slate-900 dark:via-slate-900 dark:to-emerald-950/30 p-4 transition-all duration-300 flex flex-col justify-between">
            <div :class="activeKpi === 2 ? 'opacity-100' : 'opacity-75'"
                 class="h-1 w-full bg-gradient-to-r from-emerald-400 to-teal-600 absolute top-0 left-0 transition-opacity duration-300"></div>

            <div class="flex items-center justify-between gap-2 pt-0.5 min-w-0">
                <div class="flex items-center gap-2 min-w-0">
                    <span :class="activeKpi === 2 ? 'bg-emerald-500 text-white scale-105' : 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'"
                          class="w-6 h-6 rounded-lg shrink-0 flex items-center justify-center transition-all duration-300">
                        <svg width="13" height="13" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </span>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 truncate">
                        Tercatat
                    </span>
                </div>
                <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/20 whitespace-nowrap">
                    {{ $month }}
                </span>
            </div>

            <div class="my-3 min-h-8 flex items-baseline justify-between gap-2 tabular-nums whitespace-nowrap overflow-hidden">
                <div class="flex items-baseline gap-1.5">
                    <span :class="activeKpi === 2 ? 'scale-105' : ''"
                          class="text-2xl font-extrabold font-mono tracking-tight text-emerald-600 dark:text-emerald-400 origin-left transition-transform duration-300">
                        {{ $stats['total_days'] }}
                    </span>
                    <span class="text-xs font-mono font-medium text-slate-500 dark:text-slate-400">hari</span>
                </div>
                <span class="text-[11px] font-mono text-emerald-700/80 dark:text-emerald-300/80 truncate">{{ $completePct }}% lengkap</span>
            </div>

            <div class="space-y-2">
                <div class="w-full h-1.5 rounded-full bg-emerald-100 dark:bg-slate-800 overflow-hidden">
                    <div class="h-full rounded-full bg-gradient-to-r from-emerald-400 to-teal-500 transition-all duration-300" style="width: {{ $completePct }}%"></div>
                </div>
                <div class="flex items-center justify-between gap-2 text-[11px] text-slate-500 dark:text-slate-400 tabular-nums whitespace-nowrap">
                    <span class="shrink-0">Lengkap 2 Shift</span>
                    <strong class="font-mono font-semibold text-emerald-700 dark:text-emerald-300 shrink-0">{{ $stats['complete_days'] }} hari</strong>
                </div>
            </div>
        </div>

        {{-- KPI 4 (Index 3): Keterisian Shift — Amber / Orange Theme --}}
        <div @mouseenter="activeKpi = 3"
             :class="activeKpi === 3
                ? 'border-amber-400 dark:border-amber-500/70 -translate-y-1 shadow-lg shadow-amber-500/15'
                : 'border-amber-200/80 dark:border-amber-900/50 shadow-2xs'"
             class="group relative overflow-hidden rounded-2xl border bg-gradient-to-br from-white via-white to-amber-50/70 dark:from-slate-900 dark:via-slate-900 dark:to-amber-950/30 p-4 transition-all duration-300 flex flex-col justify-between">
            <div :class="activeKpi === 3 ? 'opacity-100' : 'opacity-75'"
                 class="h-1 w-full bg-gradient-to-r from-amber-400 to-orange-500 absolute top-0 left-0 transition-opacity duration-300"></div>

            <div class="flex items-center justify-between gap-2 pt-0.5 min-w-0">
                <div class="flex items-center gap-2 min-w-0">
                    <span :class="activeKpi === 3 ? 'bg-amber-500 text-white scale-105' : 'bg-amber-500/15 text-amber-600 dark:text-amber-400'"
                          class="w-6 h-6 rounded-lg shrink-0 flex items-center justify-center transition-all duration-300">
                        <svg width="13" height="13" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </span>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 truncate">
                        Keterisian Shift
                    </span>
                </div>
                <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/20 whitespace-nowrap">
                    {{ $shiftFillPct }}%
                </span>
            </div>

            <div class="my-3 min-h-8 flex items-baseline justify-between gap-2 tabular-nums whitespace-nowrap overflow-hidden">
                <div class="flex items-baseline gap-1.5">
                    <span :class="activeKpi === 3 ? 'scale-105' : ''"
                          class="text-2xl font-extrabold font-mono tracking-tight text-amber-600 dark:text-amber-400 origin-left transition-transform duration-300">
                        {{ $filledShiftSlots }}
                    </span>
                    <span class="text-xs font-mono font-medium text-slate-500 dark:text-slate-400">slot terisi</span>
                </div>
                <span class="text-[11px] font-mono text-amber-700/80 dark:text-amber-300/80 truncate">{{ count($observers) }} personil</span>
            </div>

            <div class="space-y-2">
                <div class="w-full h-1.5 rounded-full bg-amber-100 dark:bg-slate-800 overflow-hidden">
                    <div class="h-full rounded-full bg-gradient-to-r from-amber-400 to-orange-500 transition-all duration-300" style="width: {{ $shiftFillPct }}%"></div>
                </div>
                <div class="flex items-center justify-between gap-2 text-[11px] font-mono text-slate-500 dark:text-slate-400 tabular-nums whitespace-nowrap">
                    <span>Periode 1: <strong class="text-sky-600 dark:text-sky-400">{{ $stats['shift1_filled'] }}</strong></span>
                    <span>Periode 2: <strong class="text-indigo-600 dark:text-indigo-400">{{ $stats['shift2_filled'] }}</strong></span>
                </div>
            </div>
        </div>
    </div>

    {{-- Unified Data Workbench Card --}}
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 shadow-2xs">

        {{-- Toolbar & Filter Form --}}
        <div class="rounded-t-2xl p-4 sm:px-5 border-b border-slate-200/80 dark:border-slate-800/80 bg-gradient-to-r from-slate-50/80 via-white to-sky-50/40 dark:from-slate-900 dark:via-slate-900 dark:to-sky-950/20">
            <form method="GET" action="{{ route('app.ops.observer') }}"
                  class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-3">
                <div class="flex flex-wrap items-end gap-3">
                    <div>
                        <label for="month" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                            Periode Bulan (UTC)
                        </label>
                        <input type="month" id="month" name="month" value="{{ $month }}"
                               class="h-9.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 text-xs font-mono font-semibold text-slate-900 dark:text-white [color-scheme:light] dark:[color-scheme:dark] hover:border-sky-400 focus:bg-white dark:focus:bg-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-hidden transition-all">
                    </div>

                    <div class="min-w-[200px]">
                        <label for="observer_id" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                            Filter Observer
                        </label>
                        <select id="observer_id" name="observer_id"
                                class="h-9.5 w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 text-xs font-semibold text-slate-800 dark:text-slate-200 hover:border-sky-400 focus:bg-white dark:focus:bg-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-hidden transition-all cursor-pointer">
                            <option value="">Semua Observer</option>
                            @foreach ($observers as $id => $name)
                                <option value="{{ $id }}" @selected((string) $observerFilter === (string) $id)>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="submit"
                                class="h-9.5 inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-sky-500 to-cyan-500 hover:from-sky-400 hover:to-cyan-400 px-4 text-xs font-semibold text-white shadow-sm hover:shadow-md hover:shadow-sky-500/25 hover:-translate-y-0.5 active:scale-95 transition-all cursor-pointer">
                            <svg width="13" height="13" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                            <span>Terapkan</span>
                        </button>

                        @if (!empty($observerFilter))
                            <a href="{{ route('app.ops.observer', ['month' => $month]) }}"
                               class="h-9.5 inline-flex items-center rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 transition-all">
                                Reset
                            </a>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-2 text-[11px] font-mono text-slate-500 dark:text-slate-400">
                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800/80 border border-slate-200/70 dark:border-slate-700/70">
                        Total: <strong class="text-slate-800 dark:text-slate-200">{{ $duties->total() }}</strong> jadwal
                    </span>
                </div>
            </form>
        </div>

        {{-- Tabel Riwayat --}}
        <div class="overflow-x-auto {{ $duties->hasPages() ? '' : 'rounded-b-2xl' }}">
            <table class="min-w-full text-xs text-left border-collapse tabular-nums">
                <thead>
                    <tr class="bg-gradient-to-r from-slate-100/90 via-sky-50/70 to-indigo-50/70 dark:from-slate-950/80 dark:via-sky-950/30 dark:to-indigo-950/30 text-slate-600 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800 text-[11px] uppercase tracking-wider font-bold">
                        <th class="px-4 py-3 whitespace-nowrap text-sky-700 dark:text-sky-300">Tanggal (UTC)</th>
                        <th class="px-4 py-3 whitespace-nowrap">Periode 1 (00:00–11:59 UTC)</th>
                        <th class="px-4 py-3 whitespace-nowrap text-indigo-700 dark:text-indigo-300">Periode 2 (12:00–23:59 UTC)</th>
                        <th class="px-4 py-3 text-center whitespace-nowrap">Status</th>
                        <th class="px-4 py-3 text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800/70">
                    @forelse ($duties as $duty)
                        @php
                            $obs1 = $duty->observer_1 ? ($observers[(string) $duty->observer_1] ?? "Observer #{$duty->observer_1}") : null;
                            $obs2 = $duty->observer_2 ? ($observers[(string) $duty->observer_2] ?? "Observer #{$duty->observer_2}") : null;
                            $isComplete = $duty->observer_1 && $duty->observer_2;
                            $isToday = $duty->date === $state['date'];

                            $init1 = $obs1 ? mb_strtoupper(mb_substr(trim($obs1), 0, 2)) : null;
                            $init2 = $obs2 ? mb_strtoupper(mb_substr(trim($obs2), 0, 2)) : null;
                        @endphp
                        <tr class="group {{ $isToday ? 'bg-sky-50/40 dark:bg-sky-950/20' : '' }} hover:bg-gradient-to-r hover:from-sky-500/10 hover:via-cyan-500/5 hover:to-transparent dark:hover:from-sky-500/15 dark:hover:via-cyan-500/10 dark:hover:to-transparent transition-all duration-150">
                            <td class="whitespace-nowrap px-4 py-3 border-l-2 {{ $isToday ? 'border-sky-500' : 'border-transparent group-hover:border-sky-500' }} transition-colors">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono font-bold text-slate-900 dark:text-white group-hover:text-sky-600 dark:group-hover:text-sky-300 transition-colors">
                                        {{ $duty->date }}
                                    </span>
                                    @if ($isToday)
                                        <span class="px-1.5 py-0.5 rounded-md font-mono text-[9.5px] font-bold bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-500/25">
                                            HARI INI
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <td class="px-4 py-3">
                                @if ($obs1)
                                    <div class="inline-flex items-center gap-2">
                                        <span class="w-6 h-6 rounded-lg bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-500/20 font-mono text-[10px] font-bold flex items-center justify-center shrink-0">
                                            {{ $init1 }}
                                        </span>
                                        <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $obs1 }}</span>
                                    </div>
                                @else
                                    <span class="text-slate-400 italic">Belum diisi</span>
                                @endif
                            </td>

                            <td class="px-4 py-3">
                                @if ($obs2)
                                    <div class="inline-flex items-center gap-2">
                                        <span class="w-6 h-6 rounded-lg bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 border border-indigo-500/20 font-mono text-[10px] font-bold flex items-center justify-center shrink-0">
                                            {{ $init2 }}
                                        </span>
                                        <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $obs2 }}</span>
                                    </div>
                                @else
                                    <span class="text-slate-400 italic">Belum diisi</span>
                                @endif
                            </td>

                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                @if ($isComplete)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30 px-2.5 py-0.5 font-mono text-[10px] font-bold">
                                        <span>✓</span>
                                        <span>LENGKAP</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/30 px-2.5 py-0.5 font-mono text-[10px] font-bold">
                                        <span>•</span>
                                        <span>BELUM LENGKAP</span>
                                    </span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <button type="button"
                                            onclick='openDutyModal(@json($duty))'
                                            class="px-2.5 py-1 rounded-lg border border-amber-500/20 bg-amber-500/10 text-amber-700 dark:text-amber-300 hover:bg-amber-500 hover:text-white hover:border-amber-500 hover:shadow-md hover:shadow-amber-500/25 hover:-translate-y-0.5 active:scale-95 text-[11px] font-semibold transition-all duration-150 cursor-pointer">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('app.ops.observer.destroy', $duty) }}"
                                          class="inline" onsubmit="return confirm('Hapus data observer tanggal {{ $duty->date }}?')">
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
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-16 text-center">
                                <div class="max-w-md mx-auto space-y-3">
                                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-sky-500/20 to-indigo-500/20 text-sky-600 dark:text-sky-400 flex items-center justify-center mx-auto shadow-xs">
                                        <svg width="20" height="20" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    </div>
                                    <div class="space-y-1">
                                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Belum Ada Jadwal Observer</h3>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                                            Belum ada data petugas jaga observasi yang tercatat untuk bulan {{ $month }}. Klik tombol di bawah untuk mulai mencatat shift harian.
                                        </p>
                                    </div>
                                    <div class="pt-1">
                                        <button type="button" onclick="openDutyModal()"
                                                class="h-9 inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl bg-gradient-to-r from-sky-500 to-cyan-500 hover:from-sky-400 hover:to-cyan-400 px-4 text-xs font-semibold text-white shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all cursor-pointer">
                                            <span>+ Catat Jadwal Sekarang</span>
                                        </button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($duties->hasPages())
            <div class="rounded-b-2xl border-t border-slate-200 dark:border-slate-800 px-4 py-3">
                {{ $duties->links() }}
            </div>
        @endif
    </div>
</div>

{{-- Modal Tambah / Edit --}}
<div id="dutyModal" onclick="if (event.target === this) closeDutyModal()"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4">
    <div class="relative overflow-hidden w-full max-w-md rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-2xl">
        <div class="h-1 w-full bg-gradient-to-r from-sky-500 via-cyan-400 to-indigo-500"></div>

        <div class="p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h2 id="dutyModalTitle" class="text-base font-extrabold text-slate-900 dark:text-white">Catat Observer on Duty</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Tentukan petugas jaga Periode 1 &amp; Periode 2 (UTC)</p>
                </div>
                <button type="button" onclick="closeDutyModal()"
                        class="w-8 h-8 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-400 hover:text-rose-500 hover:border-rose-300 flex items-center justify-center text-base font-bold transition cursor-pointer">
                    &times;
                </button>
            </div>

            <form id="dutyForm" method="POST" action="{{ route('app.ops.observer.store') }}" class="mt-5 space-y-4">
                @csrf
                <input type="hidden" name="_method" id="dutyFormMethod" value="POST">

                <div>
                    <label for="modal_date" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                        Tanggal Observasi (UTC)
                    </label>
                    <input type="date" id="modal_date" name="date" required value="{{ $state['date'] }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2 text-xs font-mono font-semibold text-slate-900 dark:text-white [color-scheme:light] dark:[color-scheme:dark] focus:bg-white dark:focus:bg-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-hidden transition-all">
                </div>

                <div>
                    <label for="modal_observer_1" class="flex items-center justify-between text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                        <span>Periode 1 (00:00–11:59 UTC)</span>
                        <span class="font-mono text-[10px] font-semibold text-sky-600 dark:text-sky-400">07:00–19:00 WIB</span>
                    </label>
                    <select id="modal_observer_1" name="observer_1"
                            class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2 text-xs font-medium text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-hidden transition-all cursor-pointer">
                        <option value="">-- Belum dipilih --</option>
                        @foreach ($observers as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="modal_observer_2" class="flex items-center justify-between text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                        <span>Periode 2 (12:00–23:59 UTC)</span>
                        <span class="font-mono text-[10px] font-semibold text-indigo-600 dark:text-indigo-400">19:00–07:00 WIB</span>
                    </label>
                    <select id="modal_observer_2" name="observer_2"
                            class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2 text-xs font-medium text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-hidden transition-all cursor-pointer">
                        <option value="">-- Belum dipilih --</option>
                        @foreach ($observers as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                    <button type="button" onclick="closeDutyModal()"
                            class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-4 py-2 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 transition-all cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="rounded-xl bg-gradient-to-r from-sky-500 via-cyan-600 to-indigo-600 hover:from-sky-400 hover:via-cyan-500 hover:to-indigo-500 px-5 py-2 text-xs font-semibold text-white shadow-md shadow-sky-500/25 hover:shadow-lg hover:-translate-y-0.5 active:scale-95 transition-all cursor-pointer">
                        Simpan Jadwal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    const storeUrl = @json(route('app.ops.observer.store'));
    const updateUrlTemplate = @json(route('app.ops.observer.update', ['observerDuty' => '__ID__']));
    const defaultDate = @json($state['date']);

    function openDutyModal(duty = null) {
        const modal = document.getElementById('dutyModal');
        const form = document.getElementById('dutyForm');
        const methodInput = document.getElementById('dutyFormMethod');
        const title = document.getElementById('dutyModalTitle');

        if (duty) {
            title.textContent = 'Edit Observer on Duty';
            form.action = updateUrlTemplate.replace('__ID__', duty.id);
            methodInput.value = 'PUT';
            document.getElementById('modal_date').value = duty.date;
            document.getElementById('modal_observer_1').value = duty.observer_1 ?? '';
            document.getElementById('modal_observer_2').value = duty.observer_2 ?? '';
        } else {
            title.textContent = 'Catat Observer on Duty';
            form.action = storeUrl;
            methodInput.value = 'POST';
            document.getElementById('modal_date').value = defaultDate;
            document.getElementById('modal_observer_1').value = '';
            document.getElementById('modal_observer_2').value = '';
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeDutyModal() {
        const modal = document.getElementById('dutyModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeDutyModal();
        }
    });
</script>
@endsection