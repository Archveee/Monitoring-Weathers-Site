@extends('layouts.app')

@section('title', 'Monitoring Sinoptik')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Monitoring Sinoptik</h1>
            <p class="text-sm text-slate-500">Pemantauan kelengkapan pengamatan sinoptik per jam (00–23 UTC).</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('app.mon.sinoptik.sync') }}">
                @csrf
                <input type="hidden" name="date" value="{{ $selectedDate }}">
                <button type="submit" class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-700">
                    Sinkronkan ({{ $selectedDate }})
                </button>
            </form>
            <a href="{{ route('app.weather.sinoptik') }}"
               class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:bg-slate-800/60">
                Kelola Data Sinoptik
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    {{-- Filter Tanggal & Bulan --}}
    <form method="GET" action="{{ route('app.mon.sinoptik') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
        <div>
            <label for="date" class="block text-xs font-medium text-slate-600">Tanggal Matriks (UTC)</label>
            <input type="date" id="date" name="date" value="{{ $selectedDate }}"
                   class="mt-1 rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
        </div>
        <div>
            <label for="month" class="block text-xs font-medium text-slate-600">Bulan Rekap</label>
            <input type="month" id="month" name="month" value="{{ $selectedMonth }}"
                   class="mt-1 rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
        </div>
        <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-900">
            Tampilkan
        </button>
    </form>

    {{-- Ringkasan & Progress --}}
    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase text-slate-500">Kelengkapan</div>
            <div class="mt-1 text-2xl font-bold text-sky-600">{{ number_format($matrix['progress'], 1) }}%</div>
        </div>
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase text-emerald-600">Data Masuk</div>
            <div class="mt-1 text-2xl font-bold text-emerald-700">{{ $matrix['received'] }} / 24</div>
        </div>
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase text-rose-600">Kosong / Missing</div>
            <div class="mt-1 text-2xl font-bold text-rose-700">{{ $matrix['missing'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase text-slate-500">Belum Jatuh Tempo</div>
            <div class="mt-1 text-2xl font-bold text-slate-700 dark:text-slate-300">{{ $matrix['upcoming'] }}</div>
        </div>
    </div>

    {{-- Grid 24 Jam --}}
    <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm">
        <h2 class="font-semibold text-slate-900 dark:text-white">Status Per Jam — {{ $matrix['periode'] }} (UTC)</h2>
        <div class="mt-4 grid grid-cols-4 gap-2 sm:grid-cols-6 md:grid-cols-12">
            @foreach ($matrix['slots'] as $slot)
                @php
                    $box = match ($slot['status']) {
                        'present' => 'border-emerald-300 bg-emerald-50 text-emerald-800',
                        'missing' => 'border-rose-300 bg-rose-50 text-rose-800',
                        default => 'border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/60 text-slate-500',
                    };
                    $label = match ($slot['status']) {
                        'present' => 'Ada',
                        'missing' => 'Kosong',
                        default => 'Nanti',
                    };
                @endphp
                <div class="rounded-lg border p-2.5 text-center {{ $box }}">
                    <div class="text-sm font-bold">{{ $slot['hour'] }}:00</div>
                    <div class="mt-0.5 text-[11px]">{{ $label }}</div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Rekap Bulanan --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm">
        <div class="border-b border-slate-200 dark:border-slate-800 px-4 py-3">
            <h2 class="font-semibold text-slate-900 dark:text-white">Riwayat Kelengkapan Bulanan ({{ $selectedMonth }})</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800/60 text-left text-xs font-semibold uppercase text-slate-600">
                    <tr>
                        <th class="px-4 py-3">Periode</th>
                        <th class="px-4 py-3">Terisi</th>
                        <th class="px-4 py-3">Persentase</th>
                        <th class="px-4 py-3">Jam Belum Terisi (UTC)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($history as $item)
                        <tr class="hover:bg-slate-50 dark:bg-slate-800/60">
                            <td class="px-4 py-3 font-medium">
                                <a href="{{ route('app.mon.sinoptik', ['date' => $item['periode'], 'month' => $selectedMonth]) }}" class="text-sky-600 hover:underline">
                                    {{ $item['periode'] }}
                                </a>
                            </td>
                            <td class="px-4 py-3 text-slate-700 dark:text-slate-300">{{ $item['received'] }} / 24 jam</td>
                            <td class="px-4 py-3 font-semibold text-slate-800 dark:text-slate-100">{{ number_format($item['progress'], 1) }}%</td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                {{ empty($item['missing_hours']) ? 'Lengkap 24 jam' : implode(', ', $item['missing_hours']) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-6 text-center text-slate-500">
                                Belum ada catatan monitoring sinoptik untuk bulan ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection