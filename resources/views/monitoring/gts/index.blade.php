@extends('layouts.app')

@section('title', 'Monitoring GTS')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Monitoring GTS</h1>
            <p class="text-sm text-slate-500">Pemantauan pengiriman sandi SYNOP, METAR, dan TAF berbasis waktu UTC.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('app.mon.gts.sync') }}">
                @csrf
                <input type="hidden" name="date" value="{{ $selectedDate }}">
                <button type="submit" class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-700">
                    Sinkronkan ({{ $selectedDate }})
                </button>
            </form>
            <a href="{{ route('app.ops.gts') }}"
               class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:bg-slate-800/60">
                Kelola GTS Messages
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    {{-- Filter Tanggal & Bulan --}}
    <form method="GET" action="{{ route('app.mon.gts') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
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

    {{-- Ringkasan --}}
    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase text-emerald-600">Terkirim (✓)</div>
            <div class="mt-1 text-2xl font-bold text-emerald-700">{{ $summary['sent'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase text-amber-600">Belum Terkirim (!)</div>
            <div class="mt-1 text-2xl font-bold text-amber-700">{{ $summary['failed'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase text-rose-600">Missing (✗)</div>
            <div class="mt-1 text-2xl font-bold text-rose-700">{{ $summary['missing'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase text-slate-500">Belum Jatuh Tempo (•)</div>
            <div class="mt-1 text-2xl font-bold text-slate-700 dark:text-slate-300">{{ $summary['pending'] }}</div>
        </div>
    </div>

    {{-- Matriks 24 Jam --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm">
        <div class="border-b border-slate-200 dark:border-slate-800 px-4 py-3">
            <h2 class="font-semibold text-slate-900 dark:text-white">Matriks Pengiriman GTS — {{ $matrix['date'] }} (UTC)</h2>
            <p class="text-xs text-slate-500">Klik sel yang memiliki data untuk melihat detail sandi GTS.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-center text-xs">
                <thead class="bg-slate-50 dark:bg-slate-800/60 font-semibold text-slate-600">
                    <tr>
                        <th class="px-3 py-2 text-left">Jenis</th>
                        @for ($h = 0; $h < 24; $h++)
                            <th class="px-2 py-2">{{ str_pad((string) $h, 2, '0', STR_PAD_LEFT) }}</th>
                        @endfor
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($matrix['rows'] as $row)
                        <tr>
                            <td class="px-3 py-2.5 text-left font-bold text-slate-800 dark:text-slate-100">{{ $row['type'] }}</td>
                            @foreach ($row['slots'] as $slot)
                                @php
                                    $cls = match ($slot['status']) {
                                        'sent' => 'bg-emerald-100 text-emerald-700 font-bold',
                                        'failed' => 'bg-amber-100 text-amber-700 font-bold',
                                        'missing' => 'bg-rose-100 text-rose-700 font-bold',
                                        'pending' => 'bg-slate-100 text-slate-500',
                                        default => 'text-slate-300',
                                    };
                                @endphp
                                <td class="p-1">
                                    @if ($slot['message'])
                                        <button type="button" onclick='showGtsDetail(@json($slot["message"]))'
                                                class="h-7 w-7 rounded {{ $cls }} hover:ring-2 hover:ring-sky-400">
                                            {{ $slot['display'] }}
                                        </button>
                                    @else
                                        <span class="inline-flex h-7 w-7 items-center justify-center rounded {{ $cls }}">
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

    {{-- Rekap Bulanan --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm">
        <div class="border-b border-slate-200 dark:border-slate-800 px-4 py-3">
            <h2 class="font-semibold text-slate-900 dark:text-white">Riwayat Monitoring Bulanan ({{ $selectedMonth }})</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800/60 text-left text-xs font-semibold uppercase text-slate-600">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">SYNOP Missing</th>
                        <th class="px-4 py-3">METAR Missing</th>
                        <th class="px-4 py-3">TAF Missing</th>
                        <th class="px-4 py-3">Terlambat (&gt;15m)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($history as $item)
                        @php
                            $d = $item->date instanceof \DateTimeInterface ? $item->date->format('Y-m-d') : (string) $item->date;
                            $lateCount = count($item->sinoptik_late_hours ?? []) + count($item->metar_late_hours ?? []) + count($item->taf_late_hours ?? []);
                        @endphp
                        <tr class="hover:bg-slate-50 dark:bg-slate-800/60">
                            <td class="px-4 py-3 font-medium">
                                <a href="{{ route('app.mon.gts', ['date' => $d, 'month' => $selectedMonth]) }}" class="text-sky-600 hover:underline">
                                    {{ $d }}
                                </a>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-700 dark:text-slate-300">
                                {{ empty($item->sinoptik_missing_hours) ? 'Lengkap' : implode(', ', $item->sinoptik_missing_hours) . ' UTC' }}
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-700 dark:text-slate-300">
                                {{ empty($item->metar_missing_hours) ? 'Lengkap' : implode(', ', $item->metar_missing_hours) . ' UTC' }}
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-700 dark:text-slate-300">
                                {{ empty($item->taf_missing_hours) ? 'Lengkap' : implode(', ', $item->taf_missing_hours) . ' UTC' }}
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-700 dark:text-slate-300">{{ $lateCount }} pesan</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-center text-slate-500">
                                Belum ada catatan monitoring untuk bulan ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Detail Sandi GTS --}}
<div id="gtsDetailModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="w-full max-w-lg rounded-xl bg-white dark:bg-slate-900 p-6 shadow-xl">
        <div class="flex items-center justify-between">
            <h3 id="gtsDetailTitle" class="text-lg font-semibold text-slate-900 dark:text-white">Detail Sandi GTS</h3>
            <button type="button" onclick="closeGtsDetail()" class="text-slate-400 hover:text-slate-600">&times;</button>
        </div>
        <div class="mt-3 space-y-2 text-xs text-slate-600">
            <div>Waktu Observasi: <strong id="gtsDetailObs"></strong></div>
            <div>Waktu Terkirim: <strong id="gtsDetailSent"></strong></div>
        </div>
        <pre id="gtsDetailSandi" class="mt-3 max-h-60 overflow-auto rounded-lg bg-slate-900 p-3 text-xs text-emerald-300"></pre>
        <div class="mt-4 flex justify-end">
            <button type="button" onclick="closeGtsDetail()" class="rounded-lg bg-slate-800 px-4 py-2 text-sm text-white">Tutup</button>
        </div>
    </div>
</div>

<script>
    function showGtsDetail(msg) {
        document.getElementById('gtsDetailTitle').textContent = 'Detail Sandi ' + msg.type;
        document.getElementById('gtsDetailObs').textContent = msg.timestamp_data || '—';
        document.getElementById('gtsDetailSent').textContent = msg.timestamp_sent_data || 'Belum terkirim';
        document.getElementById('gtsDetailSandi').textContent = msg.sandi_gts || '(Kosong)';
        const modal = document.getElementById('gtsDetailModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }
    function closeGtsDetail() {
        const modal = document.getElementById('gtsDetailModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
</script>
@endsection