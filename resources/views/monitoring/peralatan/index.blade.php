@extends('layouts.app')

@section('title', 'Monitoring Peralatan')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Monitoring Peralatan</h1>
            <p class="text-sm text-slate-500">Status real-time konektivitas sensor & peralatan operasional stasiun.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('app.mon.peralatan') }}"
               class="inline-flex items-center rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:bg-slate-800/60">
                Refresh
            </a>
            <a href="{{ route('app.sys.peralatan') }}"
               class="inline-flex items-center rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-900">
                Kelola Master Alat
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    {{-- Filter Status Cards --}}
    <div class="grid grid-cols-2 gap-3 md:grid-cols-5">
        <a href="{{ route('app.mon.peralatan') }}"
           class="rounded-xl border p-4 shadow-sm transition {{ $toneFilter === '' ? 'border-sky-500 bg-sky-50' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:bg-slate-800/60' }}">
            <div class="text-xs font-semibold uppercase text-slate-500">Total Dimonitor</div>
            <div class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ $summary['total'] }}</div>
        </a>
        <a href="{{ route('app.mon.peralatan', ['status' => 'emerald']) }}"
           class="rounded-xl border p-4 shadow-sm transition {{ $toneFilter === 'emerald' ? 'border-emerald-500 bg-emerald-50' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:bg-slate-800/60' }}">
            <div class="text-xs font-semibold uppercase text-emerald-600">Online (&le; 15m)</div>
            <div class="mt-1 text-2xl font-bold text-emerald-700">{{ $summary['online'] }}</div>
        </a>
        <a href="{{ route('app.mon.peralatan', ['status' => 'amber']) }}"
           class="rounded-xl border p-4 shadow-sm transition {{ $toneFilter === 'amber' ? 'border-amber-500 bg-amber-50' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:bg-slate-800/60' }}">
            <div class="text-xs font-semibold uppercase text-amber-600">Warning (16–60m)</div>
            <div class="mt-1 text-2xl font-bold text-amber-700">{{ $summary['warning'] }}</div>
        </a>
        <a href="{{ route('app.mon.peralatan', ['status' => 'rose']) }}"
           class="rounded-xl border p-4 shadow-sm transition {{ $toneFilter === 'rose' ? 'border-rose-500 bg-rose-50' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:bg-slate-800/60' }}">
            <div class="text-xs font-semibold uppercase text-rose-600">Offline (&gt; 60m)</div>
            <div class="mt-1 text-2xl font-bold text-rose-700">{{ $summary['offline'] }}</div>
        </a>
        <a href="{{ route('app.mon.peralatan', ['status' => 'slate']) }}"
           class="rounded-xl border p-4 shadow-sm transition {{ $toneFilter === 'slate' ? 'border-slate-500 bg-slate-100' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:bg-slate-800/60' }}">
            <div class="text-xs font-semibold uppercase text-slate-500">Belum Ada Data</div>
            <div class="mt-1 text-2xl font-bold text-slate-700 dark:text-slate-300">{{ $summary['nodata'] }}</div>
        </a>
    </div>

    {{-- Grid Kartu Peralatan --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($equipments as $eq)
            @php
                $badgeClasses = match ($eq['tone']) {
                    'emerald' => 'bg-emerald-100 text-emerald-700',
                    'amber' => 'bg-amber-100 text-amber-700',
                    'rose' => 'bg-rose-100 text-rose-700',
                    default => 'bg-slate-100 text-slate-600',
                };
            @endphp
            <div class="flex flex-col justify-between rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
                <div class="flex items-start gap-3">
                    <img src="{{ $eq['image_url'] }}" onerror="this.src='{{ $eq['fallback_url'] }}'" alt="{{ $eq['nama_alat'] }}"
                         class="h-14 w-14 rounded-lg border border-slate-200 dark:border-slate-800 object-cover">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="truncate font-semibold text-slate-900 dark:text-white">{{ $eq['nama_alat'] }}</h3>
                            <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-medium {{ $badgeClasses }}">
                                {{ $eq['status_label'] }}
                            </span>
                        </div>
                        <p class="mt-0.5 truncate text-xs text-slate-500">{{ $eq['merk_tipe'] ?? '—' }}</p>
                        <div class="mt-2 text-xs text-slate-600">
                            <div>Update: <strong>{{ $eq['last_update_wib'] }}</strong></div>
                            <div class="text-slate-400">{{ $eq['relative_time'] }}</div>
                        </div>
                    </div>
                </div>

                <div class="mt-4 flex justify-end border-t border-slate-100 pt-3">
                    <form method="POST" action="{{ route('app.mon.peralatan.touch', $eq['id']) }}">
                        @csrf
                        <button type="submit" class="text-xs font-medium text-sky-600 hover:text-sky-800">
                            Catat Update Sekarang
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="col-span-full rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-8 text-center text-slate-500">
                Tidak ada peralatan pada kategori ini.
            </div>
        @endforelse
    </div>
</div>
@endsection