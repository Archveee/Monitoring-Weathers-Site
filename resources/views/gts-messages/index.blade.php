@extends('layouts.app')
@section('title', 'GTS Messages')

@section('content')
@php
    $hasAdvancedFilter = !empty($filters['start_date'])
        || !empty($filters['end_date'])
        || ($filters['type'] ?? 'all') !== 'all'
        || (int) ($filters['per_page'] ?? 24) !== 24;

    $connBadge = $station['api_configured']
        ? [
            'dot' => 'bg-emerald-500 animate-pulse',
            'pill' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/25',
            'label' => 'BMKG SATU · CONNECTED',
        ]
        : [
            'dot' => 'bg-amber-500',
            'pill' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/25',
            'label' => 'API BELUM DIATUR',
        ];

    $todayDateLabel = now('UTC')->format('d M') . ' UTC';
    $dailyPct = $kpis['today_target'] > 0
        ? min(100, (int) round(($kpis['today_total'] / $kpis['today_target']) * 100))
        : 0;
    $sentPct = $kpis['today_total'] > 0
        ? min(100, (int) round(($kpis['today_sent'] / $kpis['today_total']) * 100))
        : 0;
@endphp

<script>
    window.gtsMessagesPage = function (config) {
        return {
            selectedIds: [],
            allIds: config.allIds,
            expandedRowId: null,
            toolsOpen: false,
            colsOpen: false,
            filterOpen: config.initialFilterOpen,
            busy: false,
            copiedId: null,
            toast: { show: false, text: '', error: false },
            cols: JSON.parse(localStorage.getItem('gts_cols') || '{"bulletin":true,"sandi":true,"sent_at":true,"status":true}'),

            toggleCol(key) {
                this.cols[key] = !this.cols[key];
                localStorage.setItem('gts_cols', JSON.stringify(this.cols));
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
            async copySandi(id, text) {
                try {
                    await navigator.clipboard.writeText(text);
                    this.copiedId = id;
                    this.showToast('Sandi GTS disalin ke clipboard.', false);
                    setTimeout(() => { if (this.copiedId === id) this.copiedId = null; }, 2000);
                } catch (e) {
                    this.showToast('Gagal menyalin teks sandi.', true);
                }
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
                    if (!res.ok) throw new Error(json.message || 'Operasi GTS gagal dijalankan.');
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

<div x-data="gtsMessagesPage({
        allIds: @js($messages->pluck('id')->values()->all()),
        initialFilterOpen: {{ $hasAdvancedFilter ? 'true' : 'false' }}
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
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                    GTS Messages
                </h1>
                <span class="px-2 py-0.5 rounded-md font-mono text-[11px] font-semibold bg-sky-500/10 text-sky-600 dark:text-sky-400 border border-sky-500/20">
                    {{ $station['wmo_id'] }} &middot; {{ $station['icao'] }}
                </span>
                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md font-mono text-[11px] font-semibold border {{ $connBadge['pill'] }}">
                    <span class="w-1.5 h-1.5 rounded-full {{ $connBadge['dot'] }}"></span>
                    {{ $connBadge['label'] }}
                </span>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                Global Telecommunication System &middot; Encoding bulletin WMO, validasi heading, dan transmisi BMKG Satu
            </p>
        </div>

        {{-- Action Buttons --}}
        <div class="flex items-center gap-2.5 shrink-0">
            <div class="relative" @click.outside="toolsOpen = false">
                <button type="button" @click="toolsOpen = !toolsOpen"
                        class="h-9.5 inline-flex items-center gap-2 whitespace-nowrap rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:bg-slate-800/60 dark:hover:bg-slate-800 px-3.5 text-xs font-semibold text-slate-700 dark:text-slate-200 shadow-2xs transition cursor-pointer">
                    <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>Transmisi &amp; Alat</span>
                    <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform" :class="toolsOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>

                <div x-show="toolsOpen" x-transition.origin.top.right style="display: none;"
                     class="absolute right-0 mt-2 w-64 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-1.5 shadow-xl z-30">
                    <button type="button"
                            @click="toolsOpen = false; postAction('{{ route('app.ops.gts.send-pending') }}').then(r => { if (r) setTimeout(() => location.reload(), 900); })"
                            class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                        <svg width="15" height="15" class="w-4 h-4 text-sky-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                        <div>
                            <div class="font-semibold">Kirim Semua Pending</div>
                            <div class="text-[10px] text-slate-400">Transmisikan antrian 24 jam terakhir</div>
                        </div>
                    </button>

                    <button type="button"
                            @click="toolsOpen = false; postAction('{{ route('app.ops.gts.sync-server') }}').then(r => { if (r) setTimeout(() => location.reload(), 900); })"
                            class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                        <svg width="15" height="15" class="w-4 h-4 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10"/></svg>
                        <div>
                            <div class="font-semibold">Tarik Log BMKG Satu</div>
                            <div class="text-[10px] text-slate-400">Sinkronkan status dari server pusat</div>
                        </div>
                    </button>

                    <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>

                    <a href="{{ route('app.ops.gts.export-csv', request()->only(['start_date', 'end_date'])) }}"
                       class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                        <svg width="15" height="15" class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <div>
                            <div class="font-semibold">Export Log CSV</div>
                            <div class="text-[10px] text-slate-400">Unduh tabel pengiriman GTS</div>
                        </div>
                    </a>

                    <a href="{{ route('app.ops.gts.export-txt', request()->only(['start_date', 'end_date'])) }}"
                       class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                        <svg width="15" height="15" class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <div>
                            <div class="font-semibold">Export Raw Bulletin (.TXT)</div>
                            <div class="text-[10px] text-slate-400">Format transmisi ZCZC ... NNNN</div>
                        </div>
                    </a>
                </div>
            </div>

            <a href="{{ route('app.ops.gts.create') }}"
               class="h-9.5 inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl bg-sky-500 hover:bg-sky-400 px-4 text-xs font-semibold text-white shadow-sm shadow-sky-500/20 transition">
                <svg width="14" height="14" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/></svg>
                <span>Compose GTS</span>
            </a>
        </div>
    </div>

    {{-- 4 KPI Cards (Proporsi & Progress Bar Selaras Dashboard Sinoptik) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
        {{-- KPI 1: Bulletin Hari Ini --}}
        <div class="rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-4 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 whitespace-nowrap">
                    Bulletin Hari Ini
                </span>
                <span class="px-2 py-0.5 rounded-md text-[11px] font-mono font-semibold bg-sky-500/10 text-sky-600 dark:text-sky-400 whitespace-nowrap">
                    {{ $todayDateLabel }}
                </span>
            </div>

            <div class="my-2.5 flex items-baseline justify-between tabular-nums">
                <div class="flex items-baseline gap-1">
                    <span class="text-2xl font-bold tracking-tight text-sky-600 dark:text-sky-400">{{ $kpis['today_total'] }}</span>
                    <span class="text-sm font-mono text-slate-400">/{{ $kpis['today_target'] }}</span>
                </div>
                <span class="text-[11px] font-mono text-slate-400">{{ $dailyPct }}% jadwal</span>
            </div>

            <div class="space-y-2">
                <div class="w-full h-1.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                    <div class="h-full rounded-full bg-sky-500 transition-all" style="width: {{ $dailyPct }}%"></div>
                </div>
                <div class="flex items-center justify-between text-[11px] font-mono text-slate-400">
                    <span>SYNOP {{ $kpis['today_synop'] }}/8 · METAR {{ $kpis['today_metar'] }}/24</span>
                    <span>DB {{ number_format($counts['all']) }}</span>
                </div>
            </div>
        </div>

        {{-- KPI 2: Terkirim Hari Ini --}}
        <div class="rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-4 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 whitespace-nowrap">
                    Terkirim (Sent)
                </span>
                <span class="px-2 py-0.5 rounded-md text-[11px] font-mono font-semibold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 whitespace-nowrap">
                    {{ $sentPct }}%
                </span>
            </div>

            <div class="my-2.5 flex items-baseline justify-between tabular-nums">
                <div class="flex items-baseline gap-1">
                    <span class="text-2xl font-bold tracking-tight text-emerald-600 dark:text-emerald-400">{{ $kpis['today_sent'] }}</span>
                    <span class="text-sm font-mono text-slate-400">/{{ $kpis['today_total'] }}</span>
                </div>
                <span class="text-[11px] font-mono text-slate-400">hari ini</span>
            </div>

            <div class="space-y-2">
                <div class="w-full h-1.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                    <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ $sentPct }}%"></div>
                </div>
                <div class="flex items-center justify-between text-[11px] text-slate-400">
                    <span>Kirim Terakhir</span>
                    <strong class="font-mono font-semibold text-slate-700 dark:text-slate-200">
                        {{ $kpis['latest_sent_utc'] ?? '—' }}
                    </strong>
                </div>
            </div>
        </div>

        {{-- KPI 3: Antrian Pending --}}
        <div class="rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-4 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 whitespace-nowrap">
                    Antrian Pending
                </span>
                <span class="px-2 py-0.5 rounded-md text-[11px] font-mono font-semibold bg-amber-500/10 text-amber-600 dark:text-amber-400 whitespace-nowrap">
                    QUEUE
                </span>
            </div>

            <div class="my-2.5 flex items-baseline justify-between tabular-nums">
                <div class="flex items-baseline gap-1.5">
                    <span class="text-2xl font-bold tracking-tight {{ $counts['pending'] > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-900 dark:text-white' }}">
                        {{ $counts['pending'] }}
                    </span>
                    <span class="text-xs font-mono text-slate-400">bulletin</span>
                </div>
                <span class="text-[11px] font-mono text-slate-400">siap kirim</span>
            </div>

            <div class="pt-2.5 border-t border-slate-100 dark:border-slate-800/80 flex items-center justify-between text-[11px] tabular-nums text-slate-500 dark:text-slate-400">
                <span>Pending Hari Ini</span>
                <strong class="font-mono font-semibold text-slate-700 dark:text-slate-200">{{ $kpis['today_pending'] }} pesan</strong>
            </div>
        </div>

        {{-- KPI 4: Status Transmisi & SLA --}}
        <div class="rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-4 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 whitespace-nowrap">
                    Gagal Transmisi
                </span>
                <span class="px-2 py-0.5 rounded-md text-[11px] font-mono font-semibold {{ $kpis['failed_count'] > 0 ? 'bg-rose-500/10 text-rose-600 dark:text-rose-400' : 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' }} whitespace-nowrap">
                    {{ $kpis['failed_count'] > 0 ? 'PERLU CEK' : 'OPTIMAL' }}
                </span>
            </div>

            <div class="my-2.5 flex items-baseline justify-between tabular-nums">
                <div class="flex items-baseline gap-1.5">
                    <span class="text-2xl font-bold tracking-tight {{ $kpis['failed_count'] > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-white' }}">
                        {{ $kpis['failed_count'] }}
                    </span>
                    <span class="text-xs font-mono text-slate-400">error (48j)</span>
                </div>
                <span class="text-[11px] font-mono text-slate-400">SLA &le;10m</span>
            </div>

            <div class="pt-2.5 border-t border-slate-100 dark:border-slate-800/80 flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
                <span>Gateway Pusat</span>
                <strong class="font-mono font-semibold text-sky-600 dark:text-sky-400">BMKG Satu v21</strong>
            </div>
        </div>
    </div>

    {{-- Unified Data Workbench Card --}}
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 overflow-hidden shadow-2xs">

        {{-- Single-Row Toolbar --}}
        <div class="p-3.5 sm:px-5 border-b border-slate-200/80 dark:border-slate-800/80 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-3">
            @php
                $tabs = [
                    'all' => 'Semua',
                    'sent' => 'Terkirim',
                    'pending' => 'Pending',
                    'today' => 'Hari Ini',
                    '7days' => '7 Hari',
                ];
            @endphp
            <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-slate-100 dark:bg-slate-950 border border-slate-200/70 dark:border-slate-800 self-start overflow-x-auto max-w-full">
                @foreach ($tabs as $tabKey => $tabLabel)
                    <a href="{{ route('app.ops.gts', array_merge(request()->except('page'), ['tab' => $tabKey])) }}"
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
                <form method="GET" action="{{ route('app.ops.gts') }}" class="relative flex-1 sm:w-56">
                    <input type="hidden" name="tab" value="{{ $filters['tab'] }}">
                    <input type="hidden" name="type" value="{{ $filters['type'] }}">
                    <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari sandi / header WMO..."
                           class="h-9 w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 pl-8 pr-3 text-xs text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-hidden focus:border-sky-500">
                </form>

                {{-- Dropdown Filter Bulletin Type --}}
                <div class="relative">
                    <select onchange="window.location.href = this.value"
                            aria-label="Filter Jenis Bulletin"
                            class="h-9 appearance-none rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 pl-3 pr-8 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:bg-slate-800/60 dark:hover:bg-slate-700/70 focus:outline-hidden focus:border-sky-500 transition cursor-pointer">
                        <option value="{{ route('app.ops.gts', array_merge(request()->except('page'), ['type' => 'all'])) }}"
                                @selected($filters['type'] === 'all')>
                            Bulletin: Semua
                        </option>
                        @foreach ($bulletinTypes as $tCode => $tName)
                            <option value="{{ route('app.ops.gts', array_merge(request()->except('page'), ['type' => $tCode])) }}"
                                    @selected($filters['type'] === (string) $tCode)>
                                {{ $tName }}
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
                            'bulletin' => 'Jenis & Header WMO',
                            'sandi' => 'Cuplikan Sandi GTS',
                            'sent_at' => 'Waktu Kirim & Latency',
                            'status' => 'Status Transmisi',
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
            <form method="GET" action="{{ route('app.ops.gts') }}"
                  class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <input type="hidden" name="tab" value="{{ $filters['tab'] }}">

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
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Jenis Bulletin</label>
                    <select name="type" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-white">
                        <option value="all">Semua Bulletin</option>
                        @foreach ($bulletinTypes as $tCode => $tName)
                            <option value="{{ $tCode }}" @selected($filters['type'] === (string) $tCode)>{{ $tName }}</option>
                        @endforeach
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
                    <a href="{{ route('app.ops.gts') }}"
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
                <strong x-text="selectedIds.length"></strong> pesan GTS dipilih
            </span>
            <form method="POST" action="{{ route('app.ops.gts.bulk-destroy') }}"
                  onsubmit="return confirm('Hapus seluruh pesan GTS yang dipilih?')">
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

        {{-- Terminal Bulletin Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse tabular-nums">
                <thead>
                    <tr class="bg-slate-50/90 dark:bg-slate-950/70 text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800 text-[11px] uppercase tracking-wider font-semibold">
                        <th class="px-4 py-3 w-10">
                            <input type="checkbox" @change="toggleAll($event.target.checked)"
                                   class="rounded border-slate-300 dark:border-slate-700">
                        </th>
                        <th class="px-3 py-3 w-40 whitespace-nowrap">Waktu Data (UTC)</th>
                        <th x-show="cols.bulletin" class="px-3 py-3 w-48 whitespace-nowrap">Bulletin / Heading</th>
                        <th x-show="cols.sandi" class="px-3 py-3 min-w-[260px]">Sandi GTS (Raw Bulletin)</th>
                        <th x-show="cols.sent_at" class="px-3 py-3 w-36 whitespace-nowrap">Terkirim (UTC)</th>
                        <th x-show="cols.status" class="px-3 py-3 w-28 text-center whitespace-nowrap">Status</th>
                        <th class="px-4 py-3 w-48 text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800/70">
                    @forelse ($messages as $msg)
                        @php
                            $obsUtc = $msg->timestamp_data?->copy()->timezone('UTC');
                            $sentUtc = $msg->timestamp_sent_data?->copy()->timezone('UTC');

                            $typeColor = match ($msg->type_label) {
                                'SINOPTIK' => 'bg-sky-500/15 text-sky-600 dark:text-sky-400 border-sky-500/25',
                                'METAR' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border-emerald-500/25',
                                'SPECI' => 'bg-amber-500/15 text-amber-600 dark:text-amber-300 border-amber-500/25',
                                'TAF' => 'bg-indigo-500/15 text-indigo-600 dark:text-indigo-400 border-indigo-500/25',
                                'WXREV' => 'bg-cyan-500/15 text-cyan-600 dark:text-cyan-400 border-cyan-500/25',
                                'DCH' => 'bg-purple-500/15 text-purple-600 dark:text-purple-400 border-purple-500/25',
                                default => 'bg-slate-500/15 text-slate-600 dark:text-slate-300 border-slate-500/25',
                            };

                            $statusBadge = match ($msg->delivery_status) {
                                'SENT' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
                                'FAILED' => 'bg-rose-500/15 text-rose-600 dark:text-rose-400',
                                default => 'bg-amber-500/15 text-amber-600 dark:text-amber-300',
                            };

                            $statusLabel = match ($msg->delivery_status) {
                                'SENT' => 'TERKIRIM',
                                'FAILED' => 'GAGAL',
                                default => 'PENDING',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50 dark:bg-slate-800/60 dark:hover:bg-slate-800/40 transition-colors">
                            <td class="px-4 py-3 align-top">
                                <input type="checkbox" value="{{ $msg->id }}" x-model="selectedIds"
                                       class="rounded border-slate-300 dark:border-slate-700 mt-0.5">
                            </td>

                            <td class="px-3 py-3 whitespace-nowrap align-top">
                                <div class="font-mono font-bold text-slate-900 dark:text-white">
                                    {{ $obsUtc?->format('Y-m-d H:i') ?? '—' }}
                                </div>
                                <div class="text-[10px] font-mono text-slate-400">
                                    {{ $obsUtc ? $obsUtc->copy()->addHours($station['utc_diff'])->format('H:i') . ' WIB' : '—' }}
                                </div>
                            </td>

                            <td x-show="cols.bulletin" class="px-3 py-3 whitespace-nowrap align-top">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-mono font-bold border {{ $typeColor }}">
                                    {{ $msg->type_label }}
                                </span>
                                <div class="text-[11px] font-mono text-slate-500 dark:text-slate-400 mt-1">
                                    {{ $msg->wmo_heading }}
                                </div>
                            </td>

                            <td x-show="cols.sandi" class="px-3 py-3 align-top">
                                <div class="flex items-start gap-2">
                                    <code class="flex-1 block font-mono text-[11px] leading-relaxed text-slate-800 dark:text-slate-200 bg-slate-100/90 dark:bg-slate-950/90 border border-slate-200/80 dark:border-slate-800 rounded-lg px-2.5 py-1.5 line-clamp-2 break-all">
                                        {{ trim((string) $msg->sandi_gts) }}
                                    </code>
                                    <button type="button"
                                            @click="copySandi({{ $msg->id }}, @js(trim((string) $msg->sandi_gts)))"
                                            title="Salin Sandi GTS"
                                            class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-500 hover:text-sky-600 dark:text-slate-400 dark:hover:text-sky-400 transition shrink-0 cursor-pointer">
                                        <svg x-show="copiedId !== {{ $msg->id }}" width="13" height="13" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                        <svg x-show="copiedId === {{ $msg->id }}" style="display: none;" width="13" height="13" class="w-3.5 h-3.5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    </button>
                                </div>
                            </td>

                            <td x-show="cols.sent_at" class="px-3 py-3 whitespace-nowrap align-top font-mono">
                                @if ($sentUtc)
                                    <div class="text-slate-800 dark:text-slate-200 font-semibold">
                                        {{ $sentUtc->format('H:i:s') }} UTC
                                    </div>
                                    <div class="text-[10px] {{ ($msg->latency_minutes ?? 0) > 10 ? 'text-amber-500' : 'text-slate-400' }}">
                                        {{ $msg->latency_minutes !== null ? ($msg->latency_minutes >= 0 ? '+' . $msg->latency_minutes : $msg->latency_minutes) . ' mnt' : '' }}
                                    </div>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>

                            <td x-show="cols.status" class="px-3 py-3 text-center whitespace-nowrap align-top">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold {{ $statusBadge }}">
                                    {{ $statusLabel }}
                                </span>
                            </td>

                            <td class="px-4 py-3 text-right whitespace-nowrap align-top">
                                <div class="inline-flex items-center justify-end gap-1">
                                    <button type="button" @click="toggleDetail({{ $msg->id }})"
                                            class="px-2 py-1 rounded-lg text-[11px] font-semibold bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 transition cursor-pointer">
                                        Detail
                                    </button>

                                    <button type="button"
                                            @click="postAction('{{ route('app.ops.gts.send', $msg) }}').then(r => { if (r) setTimeout(() => location.reload(), 900); })"
                                            class="px-2 py-1 rounded-lg text-[11px] font-semibold {{ $msg->is_sent ? 'bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400' : 'bg-amber-500/15 hover:bg-amber-500/25 text-amber-700 dark:text-amber-300' }} transition cursor-pointer">
                                        {{ $msg->is_sent ? 'Kirim Ulang' : 'Kirim' }}
                                    </button>

                                    <a href="{{ route('app.ops.gts.edit', $msg) }}"
                                       class="px-2 py-1 rounded-lg text-[11px] font-semibold bg-sky-500/10 hover:bg-sky-500/20 text-sky-600 dark:text-sky-400 transition">
                                        Edit
                                    </a>

                                    <form method="POST" action="{{ route('app.ops.gts.destroy', $msg) }}"
                                          onsubmit="return confirm('Hapus bulletin GTS ini?')" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="px-2 py-1 rounded-lg text-[11px] font-semibold bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 dark:text-rose-400 transition cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>

                        {{-- Expandable Detail Row --}}
                        <tr x-show="expandedRowId === {{ $msg->id }}" style="display: none;"
                            class="bg-slate-50/90 dark:bg-slate-950/70">
                            <td colspan="7" class="px-5 py-4 text-xs">
                                <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                                    <div class="lg:col-span-2 space-y-1.5">
                                        <div class="flex items-center justify-between">
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                                Full Raw WMO Bulletin (Transmisi GTS)
                                            </span>
                                            <button type="button"
                                                    @click="copySandi({{ $msg->id }}, @js(trim((string) $msg->sandi_gts)))"
                                                    class="text-[11px] font-semibold text-sky-600 dark:text-sky-400 hover:underline cursor-pointer">
                                                Salin Seluruh Sandi
                                            </button>
                                        </div>
                                        <pre class="p-3 rounded-xl bg-slate-900 dark:bg-slate-950 text-emerald-300 border border-slate-800 font-mono text-xs overflow-x-auto whitespace-pre-wrap leading-relaxed">{{ trim((string) $msg->sandi_gts) }}</pre>
                                    </div>

                                    <div class="space-y-2.5">
                                        <div>
                                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Audit &amp; Metadata Bulletin</div>
                                            <div class="font-mono text-[11px] text-slate-600 dark:text-slate-300 space-y-1">
                                                <div>ID Record: #{{ $msg->id }} (Kode: {{ $msg->type_message }})</div>
                                                <div>Observasi: {{ $obsUtc?->format('Y-m-d H:i:s') ?? '—' }} UTC</div>
                                                <div>Terkirim: {{ $sentUtc?->format('Y-m-d H:i:s') ?? 'Belum terkirim' }}</div>
                                                <div>Operator: {{ $msg->created_by ?? 'Scheduler / Auto' }}</div>
                                            </div>
                                        </div>

                                        @if ($msg->last_error)
                                            <div class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-2.5 text-[11px] text-rose-600 dark:text-rose-300">
                                                <div class="font-bold mb-0.5">Log Error Percobaan Terakhir:</div>
                                                <div>{{ $msg->last_error }}</div>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center">
                                <div class="max-w-md mx-auto space-y-3">
                                    <div class="w-11 h-11 rounded-2xl bg-slate-100 dark:bg-slate-800/80 border border-slate-200/80 dark:border-slate-700/80 text-slate-400 flex items-center justify-center mx-auto">
                                        <svg width="20" height="20" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                    </div>
                                    <div class="space-y-1">
                                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Belum Ada Bulletin GTS</h3>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                                            Buat bulletin WMO baru (SYNOP, METAR, SPECI, TAF, WXREV, DCH) secara otomatis dari data stasiun atau tarik log transmisi dari BMKG Satu.
                                        </p>
                                    </div>
                                    <div class="pt-1 flex flex-wrap items-center justify-center gap-2">
                                        <a href="{{ route('app.ops.gts.create', ['type' => '1']) }}"
                                           class="h-9 inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl bg-sky-500 hover:bg-sky-400 px-4 text-xs font-semibold text-white shadow-xs transition">
                                            <span>+ Compose SYNOP</span>
                                        </a>
                                        <a href="{{ route('app.ops.gts.create', ['type' => '4']) }}"
                                           class="h-9 inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:bg-slate-800/60 dark:hover:bg-slate-700 px-3.5 text-xs font-semibold text-slate-700 dark:text-slate-200 transition">
                                            <span>+ METAR</span>
                                        </a>
                                        <button type="button"
                                                @click="postAction('{{ route('app.ops.gts.sync-server') }}').then(r => { if (r) setTimeout(() => location.reload(), 900); })"
                                                class="h-9 inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:bg-slate-800/60 dark:hover:bg-slate-700 px-3.5 text-xs font-semibold text-slate-700 dark:text-slate-200 transition cursor-pointer">
                                            <span>Tarik Log Server</span>
                                        </button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($messages->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">
                {{ $messages->links() }}
            </div>
        @endif
    </div>
</div>
@endsection