@extends('layouts.app')

@section('title', 'Monitoring GTS')

@section('content')
@php
    $synopMainHours = [0, 3, 6, 9, 12, 15, 18, 21];
@endphp

<style>
    @keyframes gtsFadeInUp {
        from { opacity: 0; transform: translateY(12px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes gtsRunSweep {
        0% { transform: translateX(-100%); }
        100% { transform: translateX(300%); }
    }
    .anim-fade-in {
        opacity: 0;
        animation: gtsFadeInUp 0.45s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
    .anim-sweep::after {
        content: "";
        position: absolute;
        inset: 0;
        width: 35%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.5), transparent);
        animation: gtsRunSweep 2.8s infinite linear;
    }
</style>

<script>
    window.monGtsPage = function () {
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

<div x-data="monGtsPage()" class="space-y-6 pb-10">

    {{-- Page Header Banner --}}
    <div style="animation-delay: 0ms"
         class="anim-fade-in relative overflow-hidden rounded-2xl border border-sky-200/80 dark:border-slate-800 bg-gradient-to-br from-white via-sky-50/50 to-indigo-50/60 dark:from-slate-900 dark:via-sky-950/25 dark:to-indigo-950/30 p-5 sm:p-6 shadow-xs">
        <div class="relative overflow-hidden h-1 w-full bg-gradient-to-r from-sky-500 via-cyan-400 via-emerald-400 to-indigo-500 absolute top-0 left-0 anim-sweep"></div>
        <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-sky-500/15 blur-3xl"></div>
        <div class="pointer-events-none absolute -left-16 -bottom-16 h-48 w-48 rounded-full bg-indigo-500/15 blur-3xl"></div>

        <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="min-w-0 space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full font-mono text-[11px] font-semibold bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-500/25">
                        {{ $selectedDate }} UTC
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full font-mono text-[11px] font-semibold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                        GTS DISSEMINATION
                    </span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-mono font-semibold bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 border border-indigo-500/25">
                        SYNOP · METAR · TAF
                    </span>
                </div>

                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight bg-gradient-to-r from-slate-900 via-sky-900 to-indigo-900 dark:from-white dark:via-sky-200 dark:to-indigo-200 bg-clip-text text-transparent">
                        Monitoring GTS
                    </h1>
                    <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">
                        Pemantauan pengiriman sandi SYNOP, METAR, dan TAF berbasis waktu <span class="font-mono font-semibold text-sky-600 dark:text-sky-400">UTC</span>.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <form method="POST" action="{{ route('app.mon.gts.sync') }}">
                    @csrf
                    <input type="hidden" name="date" value="{{ $selectedDate }}">
                    <button type="submit"
                            class="group inline-flex items-center gap-2 whitespace-nowrap rounded-xl bg-gradient-to-r from-sky-500 via-cyan-600 to-indigo-600 hover:from-sky-400 hover:via-cyan-500 hover:to-indigo-500 px-4 py-2.5 text-xs font-semibold text-white shadow-md shadow-sky-500/25 hover:shadow-lg hover:-translate-y-0.5 active:scale-95 transition-all duration-200 cursor-pointer">
                        <svg width="14" height="14" class="w-3.5 h-3.5 shrink-0 transition-transform duration-500 group-hover:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>Sinkronkan ({{ $selectedDate }})</span>
                    </button>
                </form>

                <a href="{{ route('app.ops.gts') }}"
                   class="inline-flex items-center gap-2 whitespace-nowrap rounded-xl border border-sky-200 dark:border-slate-700 bg-white/95 dark:bg-slate-800/90 hover:border-sky-400 hover:bg-sky-50 dark:hover:bg-sky-950/60 hover:text-sky-700 dark:hover:text-sky-300 hover:shadow-md hover:-translate-y-0.5 active:scale-95 px-3.5 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200 shadow-2xs transition-all duration-200">
                    <span>Kelola GTS Messages</span>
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

    {{-- 4 Summary KPI Cards (Auto-Hover Cycle + Hover Lift) --}}
    <div @mouseenter="kpiPaused = true" @mouseleave="kpiPaused = false"
         style="animation-delay: 80ms"
         class="anim-fade-in grid grid-cols-2 lg:grid-cols-4 gap-4 items-stretch">

        {{-- Terkirim --}}
        <div @mouseenter="activeKpi = 0"
             :class="activeKpi === 0 ? '-translate-y-1 shadow-lg shadow-emerald-500/15 border-emerald-400 dark:border-emerald-500/70' : 'border-emerald-200/80 dark:border-emerald-900/50 shadow-2xs'"
             class="relative overflow-hidden rounded-2xl border bg-gradient-to-br from-white via-white to-emerald-50/70 dark:from-slate-900 dark:via-slate-900 dark:to-emerald-950/30 p-4 transition-all duration-300 flex flex-col justify-between">
            <div class="h-1 w-full bg-gradient-to-r from-emerald-400 to-teal-600 absolute top-0 left-0"></div>
            <div class="flex items-center justify-between gap-2 pt-0.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Terkirim</span>
                <span :class="activeKpi === 0 ? 'bg-emerald-500 text-white scale-110' : 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-300'"
                      class="w-6 h-6 rounded-lg font-mono text-xs font-extrabold flex items-center justify-center transition-all duration-300">✓</span>
            </div>
            <div class="my-2.5 flex items-baseline justify-between tabular-nums">
                <span :class="activeKpi === 0 ? 'scale-105' : ''" class="text-2xl font-extrabold font-mono text-emerald-600 dark:text-emerald-400 origin-left transition-transform duration-300">{{ $summary['sent'] }}</span>
                <span class="text-[11px] font-mono text-slate-400">bulletin</span>
            </div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 border-t border-emerald-100 dark:border-slate-800/80 pt-2">
                Berhasil masuk jaringan GTS
            </div>
        </div>

        {{-- Belum Terkirim --}}
        <div @mouseenter="activeKpi = 1"
             :class="activeKpi === 1 ? '-translate-y-1 shadow-lg shadow-amber-500/15 border-amber-400 dark:border-amber-500/70' : 'border-amber-200/80 dark:border-amber-900/50 shadow-2xs'"
             class="relative overflow-hidden rounded-2xl border bg-gradient-to-br from-white via-white to-amber-50/70 dark:from-slate-900 dark:via-slate-900 dark:to-amber-950/30 p-4 transition-all duration-300 flex flex-col justify-between">
            <div class="h-1 w-full bg-gradient-to-r from-amber-400 to-orange-500 absolute top-0 left-0"></div>
            <div class="flex items-center justify-between gap-2 pt-0.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-400">Belum Terkirim</span>
                <span :class="activeKpi === 1 ? 'bg-amber-500 text-white scale-110' : 'bg-amber-500/15 text-amber-600 dark:text-amber-300'"
                      class="w-6 h-6 rounded-lg font-mono text-xs font-extrabold flex items-center justify-center transition-all duration-300">!</span>
            </div>
            <div class="my-2.5 flex items-baseline justify-between tabular-nums">
                <span :class="activeKpi === 1 ? 'scale-105' : ''" class="text-2xl font-extrabold font-mono text-amber-600 dark:text-amber-400 origin-left transition-transform duration-300">{{ $summary['failed'] }}</span>
                <span class="text-[11px] font-mono text-slate-400">antrean</span>
            </div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 border-t border-amber-100 dark:border-slate-800/80 pt-2">
                Perlu tindak lanjut kirim ulang
            </div>
        </div>

        {{-- Missing --}}
        <div @mouseenter="activeKpi = 2"
             :class="activeKpi === 2 ? '-translate-y-1 shadow-lg shadow-rose-500/15 border-rose-400 dark:border-rose-500/70' : 'border-rose-200/80 dark:border-rose-900/50 shadow-2xs'"
             class="relative overflow-hidden rounded-2xl border bg-gradient-to-br from-white via-white to-rose-50/70 dark:from-slate-900 dark:via-slate-900 dark:to-rose-950/30 p-4 transition-all duration-300 flex flex-col justify-between">
            <div class="h-1 w-full bg-gradient-to-r from-rose-500 to-red-600 absolute top-0 left-0"></div>
            <div class="flex items-center justify-between gap-2 pt-0.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-rose-700 dark:text-rose-400">Missing</span>
                <span :class="activeKpi === 2 ? 'bg-rose-500 text-white scale-110' : 'bg-rose-500/15 text-rose-600 dark:text-rose-300'"
                      class="w-6 h-6 rounded-lg font-mono text-xs font-extrabold flex items-center justify-center transition-all duration-300">✗</span>
            </div>
            <div class="my-2.5 flex items-baseline justify-between tabular-nums">
                <span :class="activeKpi === 2 ? 'scale-105' : ''" class="text-2xl font-extrabold font-mono text-rose-600 dark:text-rose-400 origin-left transition-transform duration-300">{{ $summary['missing'] }}</span>
                <span class="text-[11px] font-mono text-slate-400">slot</span>
            </div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 border-t border-rose-100 dark:border-slate-800/80 pt-2">
                Melewati batas waktu pengiriman
            </div>
        </div>

        {{-- Belum Jatuh Tempo --}}
        <div @mouseenter="activeKpi = 3"
             :class="activeKpi === 3 ? '-translate-y-1 shadow-lg shadow-sky-500/15 border-sky-400 dark:border-sky-500/70' : 'border-sky-200/80 dark:border-slate-800 shadow-2xs'"
             class="relative overflow-hidden rounded-2xl border bg-gradient-to-br from-white via-white to-sky-50/70 dark:from-slate-900 dark:via-slate-900 dark:to-sky-950/25 p-4 transition-all duration-300 flex flex-col justify-between">
            <div class="h-1 w-full bg-gradient-to-r from-sky-400 to-indigo-500 absolute top-0 left-0"></div>
            <div class="flex items-center justify-between gap-2 pt-0.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">Belum Jatuh Tempo</span>
                <span :class="activeKpi === 3 ? 'bg-sky-500 text-white scale-110' : 'bg-slate-500/15 text-slate-600 dark:text-slate-300'"
                      class="w-6 h-6 rounded-lg font-mono text-xs font-extrabold flex items-center justify-center transition-all duration-300">•</span>
            </div>
            <div class="my-2.5 flex items-baseline justify-between tabular-nums">
                <span :class="activeKpi === 3 ? 'scale-105' : ''" class="text-2xl font-extrabold font-mono text-slate-700 dark:text-slate-200 origin-left transition-transform duration-300">{{ $summary['pending'] }}</span>
                <span class="text-[11px] font-mono text-slate-400">jadwal</span>
            </div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400 border-t border-slate-100 dark:border-slate-800/80 pt-2">
                Menunggu jam observasi UTC
            </div>
        </div>
    </div>

    {{-- Unified Filter & Matriks 24 Jam Card --}}
    <div style="animation-delay: 160ms"
         class="anim-fade-in rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/95 shadow-2xs overflow-hidden">

        {{-- Filter Toolbar --}}
        <div class="p-4 sm:px-5 border-b border-slate-200/80 dark:border-slate-800/80 bg-gradient-to-r from-slate-50/80 via-white to-sky-50/40 dark:from-slate-900 dark:via-slate-900 dark:to-sky-950/20">
            <form method="GET" action="{{ route('app.mon.gts') }}" class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-3">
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
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/25 font-bold">✓ Terkirim</span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/25 font-bold">! Belum</span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-500/25 font-bold">✗ Missing</span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border border-slate-200/70 dark:border-slate-700/70">• Pending</span>
                </div>
            </form>
        </div>

        {{-- Matrix Subheader --}}
        <div class="px-5 py-3 border-b border-slate-200/70 dark:border-slate-800/70 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-800 dark:text-slate-100">
                    Matriks Pengiriman GTS — {{ $matrix['date'] }} (UTC)
                </h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                    Jam biru menandai waktu sinoptik utama (00–21 UTC). Klik sel aktif untuk membuka detail sandi.
                </p>
            </div>
        </div>

        {{-- Clean & Spacious 24-Hour Matrix Table --}}
        <div class="overflow-x-auto">
            <table class="w-full min-w-[960px] text-center text-xs border-collapse tabular-nums">
                <thead>
                    <tr class="bg-slate-100/90 dark:bg-slate-950/90 border-b border-slate-200 dark:border-slate-800 font-mono text-[11px] font-bold">
                        <th class="sticky left-0 z-10 w-28 bg-slate-100 dark:bg-slate-950 px-4 py-3 text-left uppercase tracking-wider text-slate-700 dark:text-slate-200 border-r border-slate-200 dark:border-slate-800">
                            Sandi
                        </th>
                        @for ($h = 0; $h < 24; $h++)
                            @php
                                $isMain = in_array($h, $synopMainHours, true);
                            @endphp
                            <th class="w-9 px-1 py-3 border-r border-slate-200/50 dark:border-slate-800/60 last:border-r-0 {{ $isMain ? 'text-sky-600 dark:text-sky-400 bg-sky-500/5' : 'text-slate-500 dark:text-slate-400' }}">
                                {{ str_pad((string) $h, 2, '0', STR_PAD_LEFT) }}
                            </th>
                        @endfor
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/80 dark:divide-slate-800/80">
                    @foreach ($matrix['rows'] as $row)
                        @php
                            $rowTypeBadge = match (strtoupper($row['type'])) {
                                'SYNOP' => 'bg-sky-500/15 text-sky-700 dark:text-sky-300 border-sky-500/25',
                                'METAR' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/25',
                                'TAF'   => 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 border-indigo-500/25',
                                default => 'bg-slate-500/15 text-slate-700 dark:text-slate-300 border-slate-500/25',
                            };
                        @endphp
                        <tr class="group/row hover:bg-sky-500/[0.06] dark:hover:bg-sky-500/[0.08] transition-colors duration-150">
                            <td class="sticky left-0 z-10 bg-white dark:bg-slate-900 group-hover/row:bg-sky-50/90 dark:group-hover/row:bg-slate-800/95 px-4 py-3 text-left border-r border-slate-200 dark:border-slate-800 transition-colors">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg border font-mono text-[11px] font-extrabold {{ $rowTypeBadge }}">
                                    {{ $row['type'] }}
                                </span>
                            </td>
                            @foreach ($row['slots'] as $slotIdx => $slot)
                                @php
                                    $isMainCol = in_array($slotIdx, $synopMainHours, true);
                                    $cls = match ($slot['status']) {
                                        'sent'    => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/35 font-extrabold',
                                        'failed'  => 'bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/35 font-extrabold',
                                        'missing' => 'bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-500/35 font-extrabold',
                                        'pending' => 'bg-slate-100/90 dark:bg-slate-800/80 text-slate-500 dark:text-slate-400 border border-slate-200/80 dark:border-slate-700/80',
                                        default   => 'text-slate-300 dark:text-slate-700',
                                    };
                                @endphp
                                <td class="p-1.5 border-r border-slate-200/40 dark:border-slate-800/50 last:border-r-0 {{ $isMainCol ? 'bg-sky-500/[0.02]' : '' }}">
                                    @if ($slot['message'])
                                        <button type="button" onclick='showGtsDetail(@json($slot["message"]))'
                                                title="{{ $row['type'] }} {{ str_pad((string) $slotIdx, 2, '0', STR_PAD_LEFT) }}:00 UTC — Klik untuk detail"
                                                class="w-7.5 h-7.5 rounded-lg font-mono text-xs inline-flex items-center justify-center {{ $cls }} hover:scale-115 hover:shadow-md hover:ring-2 hover:ring-sky-400 active:scale-95 transition-all duration-150 cursor-pointer">
                                            {{ $slot['display'] }}
                                        </button>
                                    @else
                                        <span class="w-7.5 h-7.5 rounded-lg font-mono text-xs inline-flex items-center justify-center {{ $cls }} transition-transform duration-150 group-hover/row:scale-105">
                                            {{ $slot['display'] }}
                                        </span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Clean & Scannable Rekap Bulanan Table --}}
    <div style="animation-delay: 240ms"
         class="anim-fade-in rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/95 shadow-2xs overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200/80 dark:border-slate-800/80 bg-gradient-to-r from-slate-50/80 via-white to-sky-50/40 dark:from-slate-900 dark:via-slate-900 dark:to-sky-950/20 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-indigo-500 animate-pulse"></span>
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-800 dark:text-slate-100">
                    Riwayat Monitoring Bulanan ({{ $selectedMonth }})
                </h2>
            </div>
            <span class="font-mono text-[11px] text-slate-400">{{ count($history) }} hari tercatat</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[780px] text-xs text-left border-collapse tabular-nums">
                <thead>
                    <tr class="bg-slate-100/90 dark:bg-slate-950/90 text-slate-600 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800 text-[11px] uppercase tracking-wider font-bold">
                        <th class="w-36 px-5 py-3.5 whitespace-nowrap text-sky-700 dark:text-sky-300">Tanggal (UTC)</th>
                        <th class="px-4 py-3.5">SYNOP Missing</th>
                        <th class="px-4 py-3.5">METAR Missing</th>
                        <th class="px-4 py-3.5">TAF Missing</th>
                        <th class="w-36 px-5 py-3.5 text-right whitespace-nowrap">Terlambat (&gt;15m)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800/70">
                    @forelse ($history as $item)
                        @php
                            $d = $item->date instanceof \DateTimeInterface ? $item->date->format('Y-m-d') : (string) $item->date;
                            $lateCount = count($item->sinoptik_late_hours ?? []) + count($item->metar_late_hours ?? []) + count($item->taf_late_hours ?? []);
                        @endphp
                        <tr class="group hover:bg-gradient-to-r hover:from-sky-500/10 hover:via-cyan-500/5 hover:to-transparent dark:hover:from-sky-500/15 dark:hover:via-cyan-500/10 dark:hover:to-transparent transition-all duration-150">
                            <td class="px-5 py-3.5 align-top whitespace-nowrap font-mono font-bold border-l-2 border-transparent group-hover:border-sky-500 transition-colors">
                                <a href="{{ route('app.mon.gts', ['date' => $d, 'month' => $selectedMonth]) }}"
                                   class="inline-flex items-center gap-1.5 text-sky-600 dark:text-sky-400 group-hover:translate-x-0.5 hover:underline transition-transform">
                                    <span>{{ $d }}</span>
                                    <span class="opacity-0 group-hover:opacity-100 transition-opacity text-[10px]">&rarr;</span>
                                </a>
                            </td>

                            {{-- SYNOP Missing Chips --}}
                            <td class="px-4 py-3.5 align-top">
                                @if (empty($item->sinoptik_missing_hours))
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full font-mono text-[10.5px] font-bold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/25">
                                        ✓ Lengkap
                                    </span>
                                @else
                                    <div class="flex flex-wrap gap-1 max-w-[230px]">
                                        @foreach ($item->sinoptik_missing_hours as $mh)
                                            <span class="px-1.5 py-0.5 rounded-md font-mono text-[10px] font-bold bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-500/25">
                                                {{ $mh }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>

                            {{-- METAR Missing Chips --}}
                            <td class="px-4 py-3.5 align-top">
                                @if (empty($item->metar_missing_hours))
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full font-mono text-[10.5px] font-bold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/25">
                                        ✓ Lengkap
                                    </span>
                                @else
                                    <div class="flex flex-wrap gap-1 max-w-[230px]">
                                        @foreach ($item->metar_missing_hours as $mh)
                                            <span class="px-1.5 py-0.5 rounded-md font-mono text-[10px] font-bold bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-500/25">
                                                {{ $mh }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>

                            {{-- TAF Missing Chips --}}
                            <td class="px-4 py-3.5 align-top">
                                @if (empty($item->taf_missing_hours))
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full font-mono text-[10.5px] font-bold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/25">
                                        ✓ Lengkap
                                    </span>
                                @else
                                    <div class="flex flex-wrap gap-1 max-w-[230px]">
                                        @foreach ($item->taf_missing_hours as $mh)
                                            <span class="px-1.5 py-0.5 rounded-md font-mono text-[10px] font-bold bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-500/25">
                                                {{ $mh }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>

                            <td class="px-5 py-3.5 align-top text-right whitespace-nowrap font-mono">
                                @if ($lateCount > 0)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10.5px] font-bold bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/25">
                                        {{ $lateCount }} pesan
                                    </span>
                                @else
                                    <span class="text-slate-400">0 pesan</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-xs text-slate-500 dark:text-slate-400">
                                Belum ada catatan monitoring GTS untuk bulan {{ $selectedMonth }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Detail Sandi GTS (Smooth Fade In / Out + Scale) --}}
<div id="gtsDetailModal" onclick="if (event.target === this) closeGtsDetail()"
     class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/65 backdrop-blur-xs p-4 opacity-0 pointer-events-none transition-opacity duration-200 ease-out">
    <div id="gtsDetailDialog"
         class="relative overflow-hidden w-full max-w-lg rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-2xl scale-95 transition-transform duration-200 ease-out">
        <div class="h-1 w-full bg-gradient-to-r from-sky-500 via-cyan-400 to-indigo-500"></div>

        <div class="p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h3 id="gtsDetailTitle" class="text-base font-extrabold text-slate-900 dark:text-white">Detail Sandi GTS</h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Informasi stempel waktu observasi dan pengiriman jaringan GTS</p>
                </div>
                <button type="button" onclick="closeGtsDetail()"
                        class="w-8 h-8 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-400 hover:text-rose-500 flex items-center justify-center text-base font-bold transition cursor-pointer">
                    &times;
                </button>
            </div>

            <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                <div class="rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200/80 dark:border-slate-800 p-3">
                    <div class="text-[10.5px] font-bold uppercase text-slate-400">Waktu Observasi</div>
                    <div id="gtsDetailObs" class="mt-0.5 font-mono font-bold text-slate-800 dark:text-slate-200">—</div>
                </div>
                <div class="rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200/80 dark:border-slate-800 p-3">
                    <div class="text-[10.5px] font-bold uppercase text-slate-400">Waktu Terkirim</div>
                    <div id="gtsDetailSent" class="mt-0.5 font-mono font-bold text-emerald-600 dark:text-emerald-400">—</div>
                </div>
            </div>

            <div class="mt-4">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Isi Sandi GTS</span>
                    <button type="button" id="btnCopyGtsSandi" onclick="copyGtsSandi()"
                            class="text-[11px] font-semibold text-sky-600 dark:text-sky-400 hover:underline cursor-pointer">
                        Salin Sandi
                    </button>
                </div>
                <pre id="gtsDetailSandi" class="max-h-60 overflow-auto rounded-xl bg-slate-950 border border-slate-800 p-3.5 font-mono text-xs leading-relaxed text-emerald-300 whitespace-pre-wrap break-words"></pre>
            </div>

            <div class="mt-5 flex justify-end">
                <button type="button" onclick="closeGtsDetail()"
                        class="rounded-xl bg-slate-800 hover:bg-slate-700 px-4 py-2 text-xs font-semibold text-white transition cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    function showGtsDetail(msg) {
        document.getElementById('gtsDetailTitle').textContent = 'Detail Sandi ' + (msg.type || 'GTS');
        document.getElementById('gtsDetailObs').textContent = msg.timestamp_data || '—';
        document.getElementById('gtsDetailSent').textContent = msg.timestamp_sent_data || 'Belum terkirim';
        document.getElementById('gtsDetailSandi').textContent = msg.sandi_gts || '(Kosong)';
        document.getElementById('btnCopyGtsSandi').textContent = 'Salin Sandi';

        const modal = document.getElementById('gtsDetailModal');
        const dialog = document.getElementById('gtsDetailDialog');
        modal.classList.remove('opacity-0', 'pointer-events-none');
        modal.classList.add('opacity-100', 'pointer-events-auto');
        dialog.classList.remove('scale-95');
        dialog.classList.add('scale-100');
    }

    function closeGtsDetail() {
        const modal = document.getElementById('gtsDetailModal');
        const dialog = document.getElementById('gtsDetailDialog');
        modal.classList.remove('opacity-100', 'pointer-events-auto');
        modal.classList.add('opacity-0', 'pointer-events-none');
        dialog.classList.remove('scale-100');
        dialog.classList.add('scale-95');
    }

    async function copyGtsSandi() {
        const text = document.getElementById('gtsDetailSandi').textContent;
        try {
            await navigator.clipboard.writeText(text);
            const btn = document.getElementById('btnCopyGtsSandi');
            btn.textContent = '✓ Tersalin';
            setTimeout(() => btn.textContent = 'Salin Sandi', 2000);
        } catch (e) {}
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeGtsDetail();
        }
    });
</script>
@endsection