@extends('layouts.app')

@section('title', 'Master Data Peralatan')

@section('content')
<style>
    @keyframes eqFadeInUp {
        from { opacity: 0; transform: translateY(14px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes eqShimmer {
        0% { transform: translateX(-100%); }
        100% { transform: translateX(320%); }
    }
    .anim-fade-in {
        opacity: 0;
        animation: eqFadeInUp 0.45s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
    .anim-shimmer::after {
        content: "";
        position: absolute;
        inset: 0;
        width: 35%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.8), transparent);
        animation: eqShimmer 2.6s infinite linear;
    }
</style>

<div class="space-y-6 pb-10">

    {{-- Page Header Banner --}}
    <div style="animation-delay: 0ms"
         class="anim-fade-in relative overflow-hidden rounded-2xl border border-sky-200/90 dark:border-cyan-500/25 bg-gradient-to-br from-white via-sky-50/70 to-indigo-50/80 dark:from-slate-900 dark:via-slate-900/95 dark:to-indigo-950/50 p-5 sm:p-6 shadow-sm dark:shadow-[0_0_35px_-12px_rgba(14,165,233,0.3)]">
        <div class="pointer-events-none absolute inset-x-0 top-0 h-[3px] overflow-hidden bg-gradient-to-r from-cyan-400 via-sky-500 via-indigo-500 to-fuchsia-500 shadow-[0_0_16px_rgba(34,211,238,0.75)] anim-shimmer"></div>
        <div class="pointer-events-none absolute -right-20 -top-20 h-64 w-64 rounded-full bg-cyan-500/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -left-20 -bottom-20 h-56 w-56 rounded-full bg-fuchsia-500/15 blur-3xl"></div>

        <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="min-w-0 space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full font-mono text-[11px] font-bold bg-cyan-500/15 text-cyan-700 dark:text-cyan-300 border border-cyan-500/35 shadow-[0_0_12px_rgba(34,211,238,0.2)]">
                        INVENTARIS &amp; SENSOR
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full font-mono text-[11px] font-bold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/35">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse shadow-[0_0_8px_#34d399]"></span>
                        {{ $stats['monitored'] }} AKTIF MONITORING
                    </span>
                </div>

                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight bg-gradient-to-r from-slate-900 via-sky-800 to-indigo-900 dark:from-white dark:via-cyan-200 dark:to-indigo-200 bg-clip-text text-transparent">
                        Master Data Peralatan
                    </h1>
                    <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">
                        Kelola daftar sensor &amp; peralatan meteorologi stasiun untuk inventaris dan pemantauan berkala.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('app.mon.peralatan') }}"
                   class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white/95 dark:bg-slate-900/95 px-3.5 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:border-cyan-400 hover:text-cyan-600 dark:hover:text-cyan-300 hover:shadow-[0_0_15px_rgba(34,211,238,0.2)] hover:-translate-y-0.5 transition-all duration-200">
                    <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                    <span>Lihat Monitoring</span>
                </a>
                <a href="{{ route('app.sys.peralatan.export-csv') }}"
                   class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white/95 dark:bg-slate-900/95 px-3.5 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:border-emerald-400 hover:text-emerald-600 dark:hover:text-emerald-300 hover:shadow-[0_0_15px_rgba(16,185,129,0.2)] hover:-translate-y-0.5 transition-all duration-200">
                    <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    <span>Export CSV</span>
                </a>
                <button type="button" onclick="openPeralatanModal()"
                        class="group inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-cyan-500 via-sky-500 to-indigo-600 hover:from-cyan-400 hover:via-sky-400 hover:to-indigo-500 px-4 py-2.5 text-xs font-bold text-white shadow-[0_0_22px_rgba(14,165,233,0.45)] hover:shadow-[0_0_30px_rgba(34,211,238,0.65)] hover:-translate-y-0.5 active:scale-95 transition-all duration-200 cursor-pointer">
                    <svg width="14" height="14" class="w-3.5 h-3.5 transition-transform duration-300 group-hover:rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Tambah Peralatan</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Alerts --}}
    @if (session('success'))
        <div class="anim-fade-in flex items-center justify-between gap-3 rounded-2xl border border-emerald-500/40 bg-emerald-500/12 px-4 py-3 text-xs font-semibold text-emerald-800 dark:text-emerald-300 shadow-[0_0_20px_-6px_rgba(16,185,129,0.35)] transition-all duration-300">
            <div class="flex items-center gap-2.5">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping shrink-0"></span>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="dismissEqAlert(this)" class="text-emerald-600 dark:text-emerald-300 hover:opacity-70 font-bold text-sm cursor-pointer">&times;</button>
        </div>
    @endif

    @if ($errors->any())
        <div class="anim-fade-in rounded-2xl border border-rose-500/40 bg-rose-500/12 px-4 py-3 text-xs text-rose-800 dark:text-rose-300">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Ringkasan KPI Cards --}}
    <div style="animation-delay: 70ms" class="anim-fade-in grid grid-cols-2 gap-4 md:grid-cols-4">
        <div class="group relative overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800/90 bg-white dark:bg-slate-900/95 p-4.5 shadow-xs hover:border-indigo-400/70 dark:hover:border-indigo-500/50 hover:-translate-y-0.5 hover:shadow-[0_10px_28px_-10px_rgba(99,102,241,0.3)] transition-all duration-200">
            <div class="pointer-events-none absolute inset-x-0 top-0 h-[2px] bg-gradient-to-r from-indigo-400 to-violet-500"></div>
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-[11px] font-mono font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Alat</div>
                    <div class="mt-1.5 text-2xl font-extrabold text-slate-900 dark:text-white tabular-nums">{{ $stats['total'] }}</div>
                </div>
                <div class="w-9 h-9 rounded-xl bg-indigo-500/15 border border-indigo-500/30 text-indigo-600 dark:text-indigo-300 flex items-center justify-center">
                    <svg width="16" height="16" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                    </svg>
                </div>
            </div>
        </div>

        <div class="group relative overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800/90 bg-white dark:bg-slate-900/95 p-4.5 shadow-xs hover:border-cyan-400/70 dark:hover:border-cyan-500/50 hover:-translate-y-0.5 hover:shadow-[0_10px_28px_-10px_rgba(34,211,238,0.3)] transition-all duration-200">
            <div class="pointer-events-none absolute inset-x-0 top-0 h-[2px] bg-gradient-to-r from-cyan-400 to-sky-500"></div>
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-[11px] font-mono font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Aktif Monitoring</div>
                    <div class="mt-1.5 text-2xl font-extrabold text-cyan-600 dark:text-cyan-300 tabular-nums">{{ $stats['monitored'] }}</div>
                </div>
                <div class="w-9 h-9 rounded-xl bg-cyan-500/15 border border-cyan-500/30 text-cyan-600 dark:text-cyan-300 shadow-[0_0_14px_-3px_rgba(34,211,238,0.35)] flex items-center justify-center">
                    <svg width="16" height="16" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                </div>
            </div>
        </div>

        <div class="group relative overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800/90 bg-white dark:bg-slate-900/95 p-4.5 shadow-xs hover:border-emerald-400/70 dark:hover:border-emerald-500/50 hover:-translate-y-0.5 hover:shadow-[0_10px_28px_-10px_rgba(16,185,129,0.3)] transition-all duration-200">
            <div class="pointer-events-none absolute inset-x-0 top-0 h-[2px] bg-gradient-to-r from-emerald-400 to-teal-400"></div>
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-[11px] font-mono font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Kondisi Baik</div>
                    <div class="mt-1.5 text-2xl font-extrabold text-emerald-600 dark:text-emerald-300 tabular-nums">{{ $stats['baik'] }}</div>
                </div>
                <div class="w-9 h-9 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-600 dark:text-emerald-300 shadow-[0_0_14px_-3px_rgba(16,185,129,0.35)] flex items-center justify-center">
                    <svg width="16" height="16" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
            </div>
        </div>

        <div class="group relative overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800/90 bg-white dark:bg-slate-900/95 p-4.5 shadow-xs hover:border-rose-400/70 dark:hover:border-rose-500/50 hover:-translate-y-0.5 hover:shadow-[0_10px_28px_-10px_rgba(244,63,94,0.3)] transition-all duration-200">
            <div class="pointer-events-none absolute inset-x-0 top-0 h-[2px] bg-gradient-to-r from-rose-500 to-amber-400"></div>
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-[11px] font-mono font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Kondisi Rusak</div>
                    <div class="mt-1.5 text-2xl font-extrabold text-rose-600 dark:text-rose-400 tabular-nums">{{ $stats['rusak'] }}</div>
                </div>
                <div class="w-9 h-9 rounded-xl bg-rose-500/15 border border-rose-500/30 text-rose-600 dark:text-rose-300 shadow-[0_0_14px_-3px_rgba(244,63,94,0.35)] flex items-center justify-center">
                    <svg width="16" height="16" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    {{-- Bilah Filter (Precision 12-Column Grid) --}}
    <form method="GET" action="{{ route('app.sys.peralatan') }}" style="animation-delay: 130ms"
          class="anim-fade-in grid grid-cols-1 gap-3.5 md:grid-cols-12 items-end rounded-2xl border border-slate-200 dark:border-slate-800/90 bg-white dark:bg-slate-900/95 p-4.5 shadow-xs">
        <div class="md:col-span-5">
            <label for="q" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Cari Alat / Merk / Tipe</label>
            <input type="text" id="q" name="q" value="{{ $search }}" placeholder="Contoh: AWS, Vaisala, Barometer..."
                   class="w-full rounded-xl border border-slate-300 dark:border-slate-700/90 bg-slate-50/70 dark:bg-slate-950/85 px-3.5 py-2 text-sm text-slate-900 dark:text-slate-100 focus:border-cyan-400 focus:bg-white dark:focus:bg-slate-950 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
        </div>
        <div class="md:col-span-2">
            <label for="kondisi" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Kondisi</label>
            <select id="kondisi" name="kondisi"
                    class="w-full rounded-xl border border-slate-300 dark:border-slate-700/90 bg-slate-50/70 dark:bg-slate-950/85 px-3 py-2 text-sm text-slate-900 dark:text-slate-100 focus:border-cyan-400 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
                <option value="">Semua Kondisi</option>
                @foreach (['Baik', 'Rusak Ringan', 'Rusak Berat', 'Maintenance'] as $opt)
                    <option value="{{ $opt }}" @selected($kondisi === $opt)>{{ $opt }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-3">
            <label for="monitoring" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Status Monitoring</label>
            <select id="monitoring" name="monitoring"
                    class="w-full rounded-xl border border-slate-300 dark:border-slate-700/90 bg-slate-50/70 dark:bg-slate-950/85 px-3 py-2 text-sm text-slate-900 dark:text-slate-100 focus:border-cyan-400 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
                <option value="">Semua Status</option>
                <option value="aktif" @selected($monitoring === 'aktif')>Aktif Dimonitoring</option>
                <option value="nonaktif" @selected($monitoring === 'nonaktif')>Tidak Dimonitoring</option>
            </select>
        </div>
        <div class="md:col-span-2 flex items-center gap-2">
            <button type="submit"
                    class="flex-1 rounded-xl bg-gradient-to-r from-cyan-500 to-sky-600 hover:from-cyan-400 hover:to-sky-500 px-3.5 py-2.5 text-xs font-bold text-white shadow-[0_0_16px_rgba(14,165,233,0.35)] active:scale-95 transition-all duration-200 cursor-pointer">
                Filter
            </button>
            @if ($search !== '' || $kondisi !== '' || $monitoring !== '')
                <a href="{{ route('app.sys.peralatan') }}" title="Reset Filter"
                   class="rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 px-3 py-2.5 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:text-rose-500 transition">
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- Tabel Peralatan --}}
    <div style="animation-delay: 190ms"
         class="anim-fade-in relative overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800/90 bg-white dark:bg-slate-900/95 shadow-xs dark:shadow-[0_0_30px_-14px_rgba(14,165,233,0.25)]">
        <div class="pointer-events-none absolute inset-x-0 top-0 h-[2px] bg-gradient-to-r from-cyan-400 via-sky-500 to-fuchsia-500"></div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                <thead class="bg-slate-50/90 dark:bg-slate-950/75 text-left font-mono text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3.5">Urut</th>
                        <th class="px-4 py-3.5">Peralatan</th>
                        <th class="px-4 py-3.5">Tahun</th>
                        <th class="px-4 py-3.5">Kondisi</th>
                        <th class="px-4 py-3.5">Monitoring</th>
                        <th class="px-4 py-3.5">Last Update</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                    @forelse ($items as $item)
                        @php
                            $kondisiVal = $item->kondisi ?? 'Belum diisi';
                            $kondisiBadge = match ($kondisiVal) {
                                'Baik' => 'border-emerald-500/35 bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 shadow-[0_0_10px_-2px_rgba(16,185,129,0.25)]',
                                'Rusak Ringan' => 'border-amber-500/35 bg-amber-500/15 text-amber-700 dark:text-amber-300',
                                'Rusak Berat' => 'border-rose-500/35 bg-rose-500/15 text-rose-700 dark:text-rose-300 shadow-[0_0_10px_-2px_rgba(244,63,94,0.25)]',
                                'Maintenance' => 'border-cyan-500/35 bg-cyan-500/15 text-cyan-700 dark:text-cyan-300',
                                default => 'border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300',
                            };
                            $imgUrl = $item->image ? asset('storage/' . ltrim($item->image, '/')) : null;
                        @endphp
                        <tr class="group hover:bg-cyan-50/60 dark:hover:bg-cyan-950/25 transition-colors duration-150">
                            <td class="px-4 py-3.5 font-mono text-xs font-bold text-slate-400">{{ $item->sort ?? '—' }}</td>
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-3">
                                    @if ($imgUrl)
                                        <img src="{{ $imgUrl }}" alt="{{ $item->nama_alat }}"
                                             class="h-11 w-11 rounded-xl object-cover border border-slate-200 dark:border-slate-700 shadow-xs group-hover:scale-105 transition-transform duration-200">
                                    @else
                                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-cyan-500/25 bg-cyan-500/10 font-mono text-[10px] font-bold text-cyan-700 dark:text-cyan-300">
                                            ALAT
                                        </div>
                                    @endif
                                    <div>
                                        <div class="font-bold text-slate-900 dark:text-white group-hover:text-cyan-600 dark:group-hover:text-cyan-200 transition-colors">
                                            {{ $item->nama_alat }}
                                        </div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400">
                                            {{ trim(collect([$item->merk, $item->tipe])->filter()->implode(' · ')) ?: '—' }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 font-mono text-xs text-slate-700 dark:text-slate-300">{{ $item->tahun_pengadaan ?? '—' }}</td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 font-mono text-[11px] font-semibold {{ $kondisiBadge }}">
                                    {{ $kondisiVal }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                @if (!$item->monitoring_tidak)
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/35 bg-emerald-500/15 px-2.5 py-0.5 font-mono text-[11px] font-bold text-emerald-700 dark:text-emerald-300">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse shadow-[0_0_6px_#34d399]"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 px-2.5 py-0.5 font-mono text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs text-slate-500 dark:text-slate-400">
                                {{ $item->last_update ? $item->last_update->timezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB' : 'Belum ada' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-right space-x-1.5">
                                <button type="button"
                                        onclick='openPeralatanModal(@json($item), @json($imgUrl))'
                                        class="inline-flex items-center rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/90 px-3 py-1.5 text-xs font-semibold text-cyan-600 dark:text-cyan-300 hover:border-cyan-400 hover:shadow-[0_0_14px_rgba(34,211,238,0.25)] hover:-translate-y-0.5 active:scale-95 transition-all duration-150 cursor-pointer">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('app.sys.peralatan.destroy', $item) }}"
                                      class="inline" onsubmit="return confirm('Hapus peralatan {{ $item->nama_alat }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="inline-flex items-center rounded-xl border border-rose-200 dark:border-rose-500/35 bg-rose-50/70 dark:bg-rose-500/15 px-3 py-1.5 text-xs font-semibold text-rose-600 dark:text-rose-300 hover:bg-rose-500 hover:text-white hover:shadow-[0_0_14px_rgba(244,63,94,0.4)] hover:-translate-y-0.5 active:scale-95 transition-all duration-150 cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center">
                                <div class="inline-flex flex-col items-center gap-2 text-slate-400">
                                    <span class="font-mono text-xs">Belum ada master data peralatan yang sesuai filter.</span>
                                    <button type="button" onclick="openPeralatanModal()"
                                            class="mt-1 inline-flex items-center gap-1.5 rounded-xl border border-cyan-500/40 bg-cyan-500/15 px-3.5 py-1.5 text-xs font-bold text-cyan-700 dark:text-cyan-300 hover:bg-cyan-500 hover:text-white transition cursor-pointer">
                                        + Tambah Peralatan Pertama
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($items->hasPages())
            <div class="border-t border-slate-200 dark:border-slate-800 px-4 py-3">
                {{ $items->links() }}
            </div>
        @endif
    </div>
</div>

{{-- Modal Tambah / Edit Peralatan (Smooth Fade In / Out + Image Preview) --}}
<div id="peralatanModal" onclick="if (event.target === this) closePeralatanModal()"
     class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/75 backdrop-blur-xs p-4 opacity-0 pointer-events-none transition-opacity duration-200 ease-out">
    <div id="peralatanModalDialog"
         class="relative overflow-hidden max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl border border-slate-200 dark:border-cyan-500/30 bg-white dark:bg-slate-900 shadow-2xl dark:shadow-[0_0_40px_-8px_rgba(14,165,233,0.4)] scale-95 transition-transform duration-200 ease-out">
        <div class="pointer-events-none absolute inset-x-0 top-0 h-[3px] bg-gradient-to-r from-cyan-400 via-sky-500 to-fuchsia-500"></div>

        <div class="p-6">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 id="peralatanModalTitle" class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white">Tambah Peralatan</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Lengkapi spesifikasi teknis dan status pemantauan alat.</p>
                </div>
                <button type="button" onclick="closePeralatanModal()"
                        class="w-8 h-8 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-400 hover:text-rose-500 flex items-center justify-center text-base font-bold transition cursor-pointer">
                    &times;
                </button>
            </div>

            <form id="peralatanForm" method="POST" action="{{ route('app.sys.peralatan.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="hidden" name="_method" id="peralatanFormMethod" value="POST">

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama Alat *</label>
                    <input type="text" name="nama_alat" id="f_nama_alat" required
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700/90 bg-slate-50/70 dark:bg-slate-950/85 px-3.5 py-2 text-sm text-slate-900 dark:text-slate-100 focus:border-cyan-400 focus:bg-white dark:focus:bg-slate-950 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Merk</label>
                        <input type="text" name="merk" id="f_merk"
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-700/90 bg-slate-50/70 dark:bg-slate-950/85 px-3.5 py-2 text-sm text-slate-900 dark:text-slate-100 focus:border-cyan-400 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Tipe</label>
                        <input type="text" name="tipe" id="f_tipe"
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-700/90 bg-slate-50/70 dark:bg-slate-950/85 px-3.5 py-2 text-sm text-slate-900 dark:text-slate-100 focus:border-cyan-400 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Kondisi</label>
                        <select name="kondisi" id="f_kondisi"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700/90 bg-slate-50/70 dark:bg-slate-950/85 px-3 py-2 text-sm text-slate-900 dark:text-slate-100 focus:border-cyan-400 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
                            <option value="Baik">Baik</option>
                            <option value="Rusak Ringan">Rusak Ringan</option>
                            <option value="Rusak Berat">Rusak Berat</option>
                            <option value="Maintenance">Maintenance</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Tahun</label>
                        <input type="number" name="tahun_pengadaan" id="f_tahun" min="1950" max="2100"
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-700/90 bg-slate-50/70 dark:bg-slate-950/85 px-3 py-2 font-mono text-sm text-slate-900 dark:text-slate-100 focus:border-cyan-400 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Urutan</label>
                        <input type="number" name="sort" id="f_sort" min="0"
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-700/90 bg-slate-50/70 dark:bg-slate-950/85 px-3 py-2 font-mono text-sm text-slate-900 dark:text-slate-100 focus:border-cyan-400 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Keterangan</label>
                    <input type="text" name="keterangan" id="f_keterangan"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700/90 bg-slate-50/70 dark:bg-slate-950/85 px-3.5 py-2 text-sm text-slate-900 dark:text-slate-100 focus:border-cyan-400 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Foto Alat <span class="font-normal text-slate-400">(opsional, maks. 2MB)</span></label>
                    <div class="flex items-center gap-3">
                        <img id="f_image_preview" src="" alt="Preview"
                             class="hidden h-12 w-12 rounded-xl object-cover border border-slate-200 dark:border-slate-700 shrink-0">
                        <input type="file" name="image" id="f_image_input" accept="image/*"
                               onchange="previewEquipmentImage(this)"
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-700/90 bg-slate-50/70 dark:bg-slate-950/85 px-3 py-1.5 text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:rounded-lg file:border-0 file:bg-cyan-500/15 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-cyan-700 dark:file:text-cyan-300 hover:file:bg-cyan-500/25 cursor-pointer">
                    </div>
                </div>

                <label class="flex items-center gap-2.5 rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-950/60 px-3.5 py-2.5 text-xs font-medium text-slate-700 dark:text-slate-300 cursor-pointer">
                    <input type="checkbox" name="is_monitored" id="f_is_monitored" value="1" checked
                           class="rounded border-slate-300 dark:border-slate-700 text-cyan-500 focus:ring-cyan-500/30">
                    <span>Tampilkan pada Dashboard &amp; Monitoring Peralatan</span>
                </label>

                <div class="flex justify-end gap-2.5 pt-3 border-t border-slate-200/80 dark:border-slate-800">
                    <button type="button" onclick="closePeralatanModal()"
                            class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-4 py-2 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="rounded-xl bg-gradient-to-r from-cyan-500 via-sky-500 to-indigo-600 hover:from-cyan-400 hover:via-sky-400 hover:to-indigo-500 px-5 py-2 text-xs font-bold text-white shadow-[0_0_18px_rgba(14,165,233,0.45)] active:scale-95 transition-all cursor-pointer">
                        Simpan Peralatan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    const peralatanStoreUrl = @json(route('app.sys.peralatan.store'));
    const peralatanUpdateTemplate = @json(route('app.sys.peralatan.update', ['peralatan' => '__ID__']));

    function previewEquipmentImage(input) {
        const preview = document.getElementById('f_image_preview');
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = (e) => {
                preview.src = e.target.result;
                preview.classList.remove('hidden');
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    function openPeralatanModal(item = null, existingImgUrl = null) {
        const modal = document.getElementById('peralatanModal');
        const dialog = document.getElementById('peralatanModalDialog');
        const form = document.getElementById('peralatanForm');
        const methodInput = document.getElementById('peralatanFormMethod');
        const title = document.getElementById('peralatanModalTitle');
        const preview = document.getElementById('f_image_preview');

        if (item) {
            title.textContent = 'Edit Peralatan';
            form.action = peralatanUpdateTemplate.replace('__ID__', item.id);
            methodInput.value = 'PUT';
            document.getElementById('f_nama_alat').value = item.nama_alat ?? '';
            document.getElementById('f_merk').value = item.merk ?? '';
            document.getElementById('f_tipe').value = item.tipe ?? '';
            document.getElementById('f_kondisi').value = item.kondisi ?? 'Baik';
            document.getElementById('f_tahun').value = item.tahun_pengadaan ?? '';
            document.getElementById('f_sort').value = item.sort ?? '';
            document.getElementById('f_keterangan').value = item.keterangan ?? '';
            document.getElementById('f_is_monitored').checked = !item.monitoring_tidak;
            document.getElementById('f_image_input').value = '';

            if (existingImgUrl) {
                preview.src = existingImgUrl;
                preview.classList.remove('hidden');
            } else {
                preview.src = '';
                preview.classList.add('hidden');
            }
        } else {
            title.textContent = 'Tambah Peralatan';
            form.action = peralatanStoreUrl;
            methodInput.value = 'POST';
            form.reset();
            document.getElementById('f_kondisi').value = 'Baik';
            document.getElementById('f_is_monitored').checked = true;
            preview.src = '';
            preview.classList.add('hidden');
        }

        modal.classList.remove('opacity-0', 'pointer-events-none');
        modal.classList.add('opacity-100', 'pointer-events-auto');
        dialog.classList.remove('scale-95');
        dialog.classList.add('scale-100');
    }

    function closePeralatanModal() {
        const modal = document.getElementById('peralatanModal');
        const dialog = document.getElementById('peralatanModalDialog');
        modal.classList.remove('opacity-100', 'pointer-events-auto');
        modal.classList.add('opacity-0', 'pointer-events-none');
        dialog.classList.remove('scale-100');
        dialog.classList.add('scale-95');
    }

    function dismissEqAlert(btn) {
        const alert = btn.closest('div');
        if (!alert) return;
        alert.style.opacity = '0';
        alert.style.transform = 'translateY(-6px)';
        setTimeout(() => alert.remove(), 250);
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closePeralatanModal();
    });
</script>
@endsection