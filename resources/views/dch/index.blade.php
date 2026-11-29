@extends('layouts.app')

@section('title', 'Data Cuaca Harian')

@section('content')
@php
    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    $hourColumns = function (string $group, int $decimals = 1, string $suffix = '', string $type = 'number') {
        return collect(range(0, 23))
            ->map(function ($hour) use ($group, $decimals, $suffix, $type) {
                $hourLabel = str_pad((string) $hour, 2, '0', STR_PAD_LEFT);
                return [
                    'label' => $hourLabel,
                    'key' => "{$group}.hourly.{$hour}",
                    'type' => $type,
                    'decimals' => $decimals,
                    'suffix' => $suffix,
                    'footerKey' => null,
                ];
            })
            ->all();
    };

    $dateColumn = [
        'label' => 'Tanggal',
        'key' => 'day_label',
        'type' => 'text',
        'sticky' => true,
    ];

    $tableConfigs = [
        [
            'key' => 'suhu',
            'title' => 'Suhu Udara (TT)',
            'description' => 'Pengamatan suhu udara per jam dan statistik harian.',
            'footerGroup' => 'suhu',
            'footerLabel' => 'RINGKASAN',
            'columns' => array_merge([$dateColumn], $hourColumns('suhu', 1, ' °C'), [
                ['label' => 'Rata-rata', 'key' => 'suhu.average', 'decimals' => 1, 'suffix' => ' °C', 'footerKey' => 'average'],
                ['label' => 'MAX', 'key' => 'suhu.maximum', 'decimals' => 1, 'suffix' => ' °C', 'footerKey' => 'maximum'],
                ['label' => 'MIN', 'key' => 'suhu.minimum', 'decimals' => 1, 'suffix' => ' °C', 'footerKey' => 'minimum'],
            ]),
        ],
        [
            'key' => 'rh',
            'title' => 'Kelembapan Relatif (RH)',
            'description' => 'Pengamatan kelembapan relatif per jam dan statistik harian.',
            'footerGroup' => 'rh',
            'footerLabel' => 'RINGKASAN',
            'columns' => array_merge([$dateColumn], $hourColumns('rh', 0, ' %'), [
                ['label' => 'Rata-rata', 'key' => 'rh.average', 'decimals' => 0, 'suffix' => ' %', 'footerKey' => 'average'],
                ['label' => 'MAX', 'key' => 'rh.maximum', 'decimals' => 0, 'suffix' => ' %', 'footerKey' => 'maximum'],
                ['label' => 'MIN', 'key' => 'rh.minimum', 'decimals' => 0, 'suffix' => ' %', 'footerKey' => 'minimum'],
            ]),
        ],
        [
            'key' => 'pressure',
            'title' => 'Tekanan Udara (QFF / QFE)',
            'description' => 'Pengamatan tekanan per jam menggunakan QFF, serta ringkasan harian QFF dan QFE.',
            'footerGroup' => 'pressure',
            'footerLabel' => 'RINGKASAN',
            'columns' => array_merge([$dateColumn], $hourColumns('pressure', 1, ' mb'), [
                ['label' => 'QFF Rata-rata', 'key' => 'pressure.qff_average', 'decimals' => 1, 'suffix' => ' mb', 'footerKey' => 'qff_average'],
                ['label' => 'QFF MAX', 'key' => 'pressure.qff_maximum', 'decimals' => 1, 'suffix' => ' mb', 'footerKey' => 'qff_maximum'],
                ['label' => 'QFF MIN', 'key' => 'pressure.qff_minimum', 'decimals' => 1, 'suffix' => ' mb', 'footerKey' => 'qff_minimum'],
                ['label' => 'QFE Rata-rata', 'key' => 'pressure.qfe_average', 'decimals' => 1, 'suffix' => ' mb', 'footerKey' => 'qfe_average'],
                ['label' => 'QFE MAX', 'key' => 'pressure.qfe_maximum', 'decimals' => 1, 'suffix' => ' mb', 'footerKey' => 'qfe_maximum'],
                ['label' => 'QFE MIN', 'key' => 'pressure.qfe_minimum', 'decimals' => 1, 'suffix' => ' mb', 'footerKey' => 'qfe_minimum'],
            ]),
        ],
        [
            'key' => 'wind',
            'title' => 'Angin (ff / dd)',
            'description' => 'Rekapitulasi kecepatan, arah pengamatan per jam, dan arah yang paling sering diamati.',
            'footerGroup' => 'wind',
            'footerLabel' => 'RINGKASAN',
            'columns' => array_merge([$dateColumn], $hourColumns('wind', 0, '', 'text'), [
                ['label' => 'Rata-rata', 'key' => 'wind.average', 'decimals' => 0, 'footerKey' => 'average'],
                ['label' => 'MAX', 'key' => 'wind.maximum', 'decimals' => 1, 'footerKey' => 'maximum'],
                ['label' => 'MIN', 'key' => 'wind.minimum', 'decimals' => 1, 'footerKey' => 'minimum'],
                ['label' => 'Arah Dominan', 'key' => 'wind.dominant_direction', 'decimals' => 0, 'suffix' => '°', 'footerKey' => 'dominant_direction'],
            ]),
        ],
        [
            'key' => 'tx_tn',
            'title' => 'Suhu Maksimum dan Minimum (TX / TN)',
            'description' => 'Perbandingan temperatur maksimum dan minimum harian.',
            'footerGroup' => 'tx_tn',
            'footerLabel' => 'EKSTREM BULANAN',
            'columns' => [
                $dateColumn,
                ['label' => 'TX', 'key' => 'tx_tn.tx', 'decimals' => 1, 'suffix' => ' °C', 'footerKey' => 'tx'],
                ['label' => 'TN', 'key' => 'tx_tn.tn', 'decimals' => 1, 'suffix' => ' °C', 'footerKey' => 'tn'],
            ],
        ],
        [
            'key' => 'rain',
            'title' => 'Curah Hujan, Penguapan, dan Penyinaran',
            'description' => 'Rekapitulasi harian RR, penguapan, dan lama penyinaran matahari.',
            'footerGroup' => 'rain',
            'footerLabel' => 'TOTAL BULANAN',
            'columns' => [
                $dateColumn,
                ['label' => 'RR', 'key' => 'rain.rr', 'decimals' => 1, 'suffix' => ' mm', 'footerKey' => 'rainfall_total'],
                ['label' => 'Penguapan', 'key' => 'rain.evaporation', 'decimals' => 1, 'suffix' => ' mm', 'footerKey' => 'evaporation_total'],
                ['label' => 'Penyinaran', 'key' => 'rain.sunshine_hours', 'decimals' => 1, 'suffix' => ' jam', 'footerKey' => 'sunshine_total'],
                ['label' => 'Penyinaran (%)', 'key' => 'rain.sunshine_percent', 'decimals' => 0, 'suffix' => ' %', 'footerKey' => null],
            ],
        ],
    ];

    $pageConfig = [
        'endpoint' => route('app.dch'),
        'exportEndpoint' => route('app.dch.export'),
        'initial' => $payload,
        'tables' => $tableConfigs,
    ];
@endphp

<style>
    [x-cloak] { display: none !important; }
    @media print {
        .no-print { display: none !important; }
        body { background: white !important; color: black !important; }
        .dch-print-card { break-inside: avoid; box-shadow: none !important; }
    }
</style>

<div x-data="dchDashboard(@js($pageConfig))" class="space-y-6 pb-8 text-slate-800 dark:text-slate-100">
    {{-- PAGE HEADER --}}
    <div class="animate-enter flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="h-2.5 w-2.5 rounded-full bg-sky-500 animate-pulse"></span>
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-sky-600 dark:text-sky-400">
                    Meteorological Monitoring
                </p>
            </div>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-3xl">
                Data Cuaca Harian
            </h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Stasiun Meteorologi Kelas III Maimun Saleh Sabang
                <span class="mx-1">·</span>
                WMO 96001
            </p>
        </div>

        <div class="flex items-center gap-2 text-xs font-medium text-slate-500 dark:text-slate-400">
            <span class="rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-3 py-2">
                UTC
            </span>
            <span class="rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-3 py-2 font-semibold text-slate-700 dark:text-slate-200"
                  x-text="payload.filter.month_label + ' ' + payload.filter.year">
            </span>
        </div>
    </div>

    {{-- STICKY FILTER BAR --}}
    <section class="no-print animate-enter delay-75 sticky top-16 z-30 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white/95 p-3 shadow-xs backdrop-blur-xl dark:bg-slate-900/95 sm:p-4 transition-shadow duration-300 hover:shadow-md">
        <form @submit.prevent="applyFilters" class="flex flex-col gap-3 xl:flex-row xl:items-end xl:justify-between">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-500 dark:text-slate-400">
                        BULAN PENGAMATAN
                    </label>
                    <select x-model.number="month"
                            class="w-full min-w-40 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2.5 text-sm font-semibold text-slate-800 dark:text-slate-100 outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-500/15">
                        @foreach ($months as $number => $name)
                            <option value="{{ $number }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-500 dark:text-slate-400">
                        TAHUN
                    </label>
                    <input type="number" min="1900" max="2100" x-model.number="year"
                           class="w-full min-w-28 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2.5 font-mono text-sm font-semibold text-slate-800 dark:text-slate-100 outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-500/15">
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="submit" :disabled="loading"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition-all duration-200 hover:bg-sky-700 active:scale-95 disabled:cursor-wait disabled:opacity-60 cursor-pointer">
                    <svg x-show="!loading" width="16" height="16" class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <svg x-show="loading" x-cloak width="16" height="16" class="w-4 h-4 shrink-0 animate-spin" viewBox="0 0 24 24" fill="none">
                        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" opacity=".25"/>
                        <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3"/>
                    </svg>
                    <span x-text="loading ? 'Memuat...' : 'Terapkan'"></span>
                </button>

                <button type="button" @click="resetFilters" :disabled="loading"
                        class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-4 py-2.5 text-sm font-semibold text-slate-600 dark:text-slate-300 transition-all duration-200 hover:bg-slate-50 dark:hover:bg-slate-800 active:scale-95 disabled:opacity-50 cursor-pointer">
                    Reset
                </button>

                <a :href="exportUrl"
                   class="inline-flex items-center gap-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-4 py-2.5 text-sm font-semibold text-slate-700 dark:text-slate-200 transition-all duration-200 hover:bg-slate-50 dark:hover:bg-slate-800 active:scale-95">
                    <svg width="16" height="16" class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0 4-4m-4 4-4-4M5 17v3h14v-3"/>
                    </svg>
                    <span>Export CSV</span>
                </a>

                <button type="button" @click="printPage"
                        class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-4 py-2.5 text-sm font-semibold text-slate-700 dark:text-slate-200 transition-all duration-200 hover:bg-slate-50 dark:hover:bg-slate-800 active:scale-95 cursor-pointer">
                    Cetak
                </button>
            </div>
        </form>

        <div x-show="errorMessage" x-cloak
             class="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-300"
             x-text="errorMessage"></div>
    </section>

    {{-- KPI SUMMARY --}}
    <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
        <article class="dch-print-card animate-enter delay-75 group relative rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-4 shadow-xs transition-all duration-300 ease-out hover:scale-[1.03] hover:-translate-y-1 hover:z-10 hover:shadow-xl hover:border-sky-300 dark:hover:border-sky-700/80">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Suhu Rata-rata</p>
                    <p class="mt-3 font-mono text-3xl font-bold tracking-tight text-sky-600 dark:text-sky-400 transition-transform duration-300 origin-left group-hover:scale-105"
                       x-text="formatMetric(payload.summary.temperature_average, 1, '°C')"></p>
                    <p class="mt-1 text-xs text-slate-400">Rata-rata dari nilai harian</p>
                </div>
                <span class="rounded-xl bg-sky-50 p-3 text-sky-600 dark:bg-sky-500/10 dark:text-sky-400 transition-transform duration-300 group-hover:scale-110">
                    <svg width="24" height="24" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M14 14.76V5a3 3 0 1 0-6 0v9.76a5 5 0 1 0 6 0Z"/>
                        <path d="M11 12V6"/>
                    </svg>
                </span>
            </div>
        </article>

        <article class="dch-print-card animate-enter delay-150 group relative rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-4 shadow-xs transition-all duration-300 ease-out hover:scale-[1.03] hover:-translate-y-1 hover:z-10 hover:shadow-xl hover:border-rose-300 dark:hover:border-rose-700/80">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Ekstrem Suhu Bulanan</p>
                    <div class="mt-3 flex flex-wrap gap-x-5 gap-y-2 transition-transform duration-300 origin-left group-hover:scale-105">
                        <div>
                            <p class="text-[10px] font-bold text-rose-500">TX TERTINGGI</p>
                            <p class="font-mono text-2xl font-bold text-rose-500"
                               x-text="formatMetric(payload.summary.tx_highest, 1, '°C')"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-blue-500">TN TERENDAH</p>
                            <p class="font-mono text-2xl font-bold text-blue-500"
                               x-text="formatMetric(payload.summary.tn_lowest, 1, '°C')"></p>
                        </div>
                    </div>
                </div>
                <span class="rounded-xl bg-rose-50 p-3 text-rose-500 dark:bg-rose-500/10 transition-transform duration-300 group-hover:scale-110">
                    <svg width="24" height="24" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M3 17 9 11l4 4 8-9"/>
                        <path d="M15 6h6v6"/>
                    </svg>
                </span>
            </div>
        </article>

        <article class="dch-print-card animate-enter delay-225 group relative rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-4 shadow-xs transition-all duration-300 ease-out hover:scale-[1.03] hover:-translate-y-1 hover:z-10 hover:shadow-xl hover:border-cyan-300 dark:hover:border-cyan-700/80">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Kelembapan Rata-rata</p>
                    <p class="mt-3 font-mono text-3xl font-bold text-cyan-600 dark:text-cyan-400 transition-transform duration-300 origin-left group-hover:scale-105"
                       x-text="formatMetric(payload.summary.relative_humidity_average, 0, '%')"></p>
                    <p class="mt-1 text-xs text-slate-400">Relative Humidity</p>
                </div>
                <span class="rounded-xl bg-cyan-50 p-3 text-cyan-600 dark:bg-cyan-500/10 transition-transform duration-300 group-hover:scale-110">
                    <svg width="24" height="24" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M12 3s7 7.2 7 12a7 7 0 1 1-14 0c0-4.8 7-12 7-12Z"/>
                        <path d="M9 16a3 3 0 0 0 3 2"/>
                    </svg>
                </span>
            </div>
        </article>

        <article class="dch-print-card animate-enter delay-150 group relative rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-4 shadow-xs transition-all duration-300 ease-out hover:scale-[1.03] hover:-translate-y-1 hover:z-10 hover:shadow-xl hover:border-violet-300 dark:hover:border-violet-700/80">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Tekanan Rata-rata</p>
                    <p class="mt-3 font-mono text-2xl font-bold text-violet-600 dark:text-violet-400 transition-transform duration-300 origin-left group-hover:scale-105"
                       x-text="formatMetric(payload.summary.pressure_qff_average, 1, 'mb')"></p>
                    <p class="mt-1 text-xs text-slate-400"
                       x-text="'QFE: ' + formatMetric(payload.summary.pressure_qfe_average, 1, 'mb')"></p>
                </div>
                <span class="rounded-xl bg-violet-50 p-3 text-violet-600 dark:bg-violet-500/10 transition-transform duration-300 group-hover:scale-110">
                    <svg width="24" height="24" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 12 16 8"/>
                        <path d="M7 16h10"/>
                    </svg>
                </span>
            </div>
        </article>

        <article class="dch-print-card animate-enter delay-225 group relative rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-4 shadow-xs transition-all duration-300 ease-out hover:scale-[1.03] hover:-translate-y-1 hover:z-10 hover:shadow-xl hover:border-blue-300 dark:hover:border-blue-700/80">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Curah Hujan</p>
                    <p class="mt-3 font-mono text-3xl font-bold text-blue-600 dark:text-blue-400 transition-transform duration-300 origin-left group-hover:scale-105"
                       x-text="formatMetric(payload.summary.rainfall_total, 1, 'mm')"></p>
                    <p class="mt-1 text-xs text-slate-400">Akumulasi RR harian</p>
                </div>
                <span class="rounded-xl bg-blue-50 p-3 text-blue-600 dark:bg-blue-500/10 transition-transform duration-300 group-hover:scale-110">
                    <svg width="24" height="24" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M7 16a5 5 0 0 1 .5-10A6 6 0 0 1 19 8a4 4 0 0 1-1 8H7Z"/>
                        <path d="m9 19-1 2m6-2-1 2m6-2-1 2"/>
                    </svg>
                </span>
            </div>
        </article>

        <article class="dch-print-card animate-enter delay-300 group relative rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-4 shadow-xs transition-all duration-300 ease-out hover:scale-[1.03] hover:-translate-y-1 hover:z-10 hover:shadow-xl hover:border-emerald-300 dark:hover:border-emerald-700/80">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Hari Hujan</p>
                    <p class="mt-3 font-mono text-3xl font-bold text-emerald-600 dark:text-emerald-400 transition-transform duration-300 origin-left group-hover:scale-105"
                       x-text="payload.summary.rainy_days === null ? '—' : formatNumber(payload.summary.rainy_days, 0) + ' hari'"></p>
                    <p class="mt-1 text-xs text-slate-400">Hari dengan RR lebih dari 0 mm</p>
                </div>
                <span class="rounded-xl bg-emerald-50 p-3 text-emerald-600 dark:bg-emerald-500/10 transition-transform duration-300 group-hover:scale-110">
                    <svg width="24" height="24" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <rect x="3" y="4" width="18" height="17" rx="2"/>
                        <path d="M16 2v4M8 2v4M3 10h18M8 14l2 2 5-5"/>
                    </svg>
                </span>
            </div>
        </article>
    </section>

    {{-- CHARTS --}}
    <section class="space-y-3 animate-enter delay-225">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-lg font-bold text-slate-900 dark:text-white">Visualisasi Cuaca</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Tren harian bulan <span x-text="payload.filter.month_label"></span> <span x-text="payload.filter.year"></span>
                </p>
            </div>
            <span class="text-xs text-slate-400">
                Grafik menggunakan data aktual; tanggal tanpa data ditampilkan sebagai celah.
            </span>
        </div>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
            <article class="dch-print-card relative rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-4 shadow-xs transition-all duration-300 ease-out hover:scale-[1.015] hover:-translate-y-1 hover:z-10 hover:shadow-lg hover:border-sky-300/70 dark:hover:border-sky-700/70">
                <div class="mb-3">
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Suhu Udara</h3>
                    <p class="text-xs text-slate-400">Rata-rata harian TT (°C)</p>
                </div>
                <div class="relative h-64"><canvas id="dch-chart-temperature"></canvas></div>
            </article>

            <article class="dch-print-card relative rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-4 shadow-xs transition-all duration-300 ease-out hover:scale-[1.015] hover:-translate-y-1 hover:z-10 hover:shadow-lg hover:border-cyan-300/70 dark:hover:border-cyan-700/70">
                <div class="mb-3">
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Kelembapan Relatif</h3>
                    <p class="text-xs text-slate-400">Rata-rata harian RH (%)</p>
                </div>
                <div class="relative h-64"><canvas id="dch-chart-rh"></canvas></div>
            </article>

            <article class="dch-print-card relative rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-4 shadow-xs transition-all duration-300 ease-out hover:scale-[1.015] hover:-translate-y-1 hover:z-10 hover:shadow-lg hover:border-violet-300/70 dark:hover:border-violet-700/70">
                <div class="mb-3">
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Tekanan Udara</h3>
                    <p class="text-xs text-slate-400">Perbandingan rata-rata QFF dan QFE (mb)</p>
                </div>
                <div class="relative h-64"><canvas id="dch-chart-pressure"></canvas></div>
            </article>

            <article class="dch-print-card relative rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-4 shadow-xs transition-all duration-300 ease-out hover:scale-[1.015] hover:-translate-y-1 hover:z-10 hover:shadow-lg hover:border-emerald-300/70 dark:hover:border-emerald-700/70">
                <div class="mb-3">
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Kecepatan Angin</h3>
                    <p class="text-xs text-slate-400">Rata-rata dan maksimum harian ff</p>
                </div>
                <div class="relative h-64"><canvas id="dch-chart-wind"></canvas></div>
            </article>

            <article class="dch-print-card relative rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-4 shadow-xs transition-all duration-300 ease-out hover:scale-[1.015] hover:-translate-y-1 hover:z-10 hover:shadow-lg hover:border-rose-300/70 dark:hover:border-rose-700/70">
                <div class="mb-3">
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Suhu Maksimum dan Minimum</h3>
                    <p class="text-xs text-slate-400">Perbandingan TX dan TN (°C)</p>
                </div>
                <div class="relative h-64"><canvas id="dch-chart-txtn"></canvas></div>
            </article>

            <article class="dch-print-card relative rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-4 shadow-xs transition-all duration-300 ease-out hover:scale-[1.015] hover:-translate-y-1 hover:z-10 hover:shadow-lg hover:border-blue-300/70 dark:hover:border-blue-700/70">
                <div class="mb-3">
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Curah Hujan</h3>
                    <p class="text-xs text-slate-400">Akumulasi RR harian (mm)</p>
                </div>
                <div class="relative h-64"><canvas id="dch-chart-rain"></canvas></div>
            </article>
        </div>
    </section>

    {{-- DAILY TABLES --}}
    <section class="space-y-4 animate-enter delay-300">
        <div>
            <h2 class="text-lg font-bold text-slate-900 dark:text-white">Rekapitulasi Pengamatan Harian</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Pilih parameter untuk melihat tabel pengamatan terperinci.</p>
        </div>

        <nav class="no-print flex gap-2 overflow-x-auto pb-2">
            <template x-for="table in tables" :key="table.key">
                <button type="button" @click="activeTable = table.key"
                        :class="activeTable === table.key
                            ? 'border-sky-500 bg-sky-500 text-white shadow-xs'
                            : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800'"
                        class="shrink-0 rounded-xl border px-3.5 py-2.5 text-xs font-semibold transition-all duration-200 active:scale-95 cursor-pointer"
                        x-text="table.title"></button>
            </template>
        </nav>

        @include('dch.partials.daily-table')
    </section>

    {{-- FOOTNOTE --}}
    <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white/70 px-4 py-3 text-xs leading-relaxed text-slate-500 dark:bg-slate-900/50 dark:text-slate-400">
        <p>
            <strong class="text-slate-700 dark:text-slate-200">Catatan pengolahan:</strong>
            Data suhu, RH, tekanan, dan angin dikelompokkan berdasarkan tanggal UTC. Rekap hujan mengikuti pergeseran tanggal satu hari seperti implementasi DCH lama. Hari tanpa observasi ditampilkan sebagai data kosong, bukan nol.
        </p>
        <p class="mt-1">
            Arah angin dominan adalah arah dengan frekuensi pengamatan valid terbanyak pada tanggal tersebut. Hari hujan dihitung ketika RR lebih besar dari 0 mm.
        </p>
    </div>
</div>
@endsection