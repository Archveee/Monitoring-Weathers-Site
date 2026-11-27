@extends('layouts.app')

@section('title', 'Observer on Duty')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Observer on Duty</h1>
            <p class="text-sm text-slate-500">Pencatatan dan riwayat petugas jaga observasi harian (UTC).</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('app.ops.observer.export-csv', ['month' => $month]) }}"
               class="inline-flex items-center rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:bg-slate-800/60">
                Export CSV
            </a>
            <button type="button" onclick="openDutyModal()"
                    class="inline-flex items-center rounded-lg bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-700">
                + Catat Jadwal
            </button>
        </div>
    </div>

    {{-- Alert --}}
    @if (session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Status Hari Ini + Ringkasan Bulan --}}
    <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm md:col-span-2">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Hari Ini ({{ $state['date'] }} UTC)</span>
                <span class="rounded-full bg-sky-100 px-2.5 py-0.5 text-xs font-medium text-sky-700">{{ $state['period_label'] }}</span>
            </div>
            <div class="mt-3 grid grid-cols-2 gap-3">
                <div class="rounded-lg bg-slate-50 dark:bg-slate-800/60 p-3">
                    <div class="text-xs text-slate-500">Periode 1 (00–12 UTC)</div>
                    <div class="mt-1 font-semibold text-slate-900 dark:text-white">{{ $state['observer_1_name'] ?? 'Belum diisi' }}</div>
                </div>
                <div class="rounded-lg bg-slate-50 dark:bg-slate-800/60 p-3">
                    <div class="text-xs text-slate-500">Periode 2 (12–24 UTC)</div>
                    <div class="mt-1 font-semibold text-slate-900 dark:text-white">{{ $state['observer_2_name'] ?? 'Belum diisi' }}</div>
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tercatat ({{ $month }})</div>
            <div class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ $stats['total_days'] }} Hari</div>
            <div class="mt-1 text-xs text-slate-500">Lengkap 2 shift: {{ $stats['complete_days'] }} hari</div>
        </div>

        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Keterisian Shift</div>
            <div class="mt-2 text-sm text-slate-700 dark:text-slate-300">Periode 1: <strong>{{ $stats['shift1_filled'] }}</strong></div>
            <div class="mt-1 text-sm text-slate-700 dark:text-slate-300">Periode 2: <strong>{{ $stats['shift2_filled'] }}</strong></div>
        </div>
    </div>

    {{-- Filter --}}
    <form method="GET" action="{{ route('app.ops.observer') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
        <div>
            <label for="month" class="block text-xs font-medium text-slate-600">Bulan</label>
            <input type="month" id="month" name="month" value="{{ $month }}"
                   class="mt-1 rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
        </div>
        <div>
            <label for="observer_id" class="block text-xs font-medium text-slate-600">Filter Observer</label>
            <select id="observer_id" name="observer_id"
                    class="mt-1 rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
                <option value="">Semua Observer</option>
                @foreach ($observers as $id => $name)
                    <option value="{{ $id }}" @selected((string) $observerFilter === (string) $id)>{{ $name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-900">
            Terapkan
        </button>
    </form>

    {{-- Tabel Riwayat --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800/60 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-4 py-3">Tanggal (UTC)</th>
                        <th class="px-4 py-3">Periode 1 (00:00–11:59 UTC)</th>
                        <th class="px-4 py-3">Periode 2 (12:00–23:59 UTC)</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($duties as $duty)
                        @php
                            $obs1 = $duty->observer_1 ? ($observers[(string) $duty->observer_1] ?? "Observer #{$duty->observer_1}") : null;
                            $obs2 = $duty->observer_2 ? ($observers[(string) $duty->observer_2] ?? "Observer #{$duty->observer_2}") : null;
                            $isComplete = $duty->observer_1 && $duty->observer_2;
                        @endphp
                        <tr class="hover:bg-slate-50 dark:bg-slate-800/60">
                            <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-900 dark:text-white">{{ $duty->date }}</td>
                            <td class="px-4 py-3 text-slate-700 dark:text-slate-300">{{ $obs1 ?? '—' }}</td>
                            <td class="px-4 py-3 text-slate-700 dark:text-slate-300">{{ $obs2 ?? '—' }}</td>
                            <td class="px-4 py-3">
                                @if ($isComplete)
                                    <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-medium text-emerald-700">Lengkap</span>
                                @else
                                    <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-700">Belum Lengkap</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <button type="button"
                                        onclick='openDutyModal(@json($duty))'
                                        class="mr-2 text-xs font-medium text-sky-600 hover:text-sky-800">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('app.ops.observer.destroy', $duty) }}"
                                      class="inline" onsubmit="return confirm('Hapus data observer tanggal {{ $duty->date }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-800">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-slate-500">
                                Belum ada data Observer on Duty untuk periode ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($duties->hasPages())
            <div class="border-t border-slate-200 dark:border-slate-800 px-4 py-3">
                {{ $duties->links() }}
            </div>
        @endif
    </div>
</div>

{{-- Modal Tambah / Edit --}}
<div id="dutyModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="w-full max-w-md rounded-xl bg-white dark:bg-slate-900 p-6 shadow-xl">
        <div class="flex items-center justify-between">
            <h2 id="dutyModalTitle" class="text-lg font-semibold text-slate-900 dark:text-white">Catat Observer on Duty</h2>
            <button type="button" onclick="closeDutyModal()" class="text-slate-400 hover:text-slate-600">&times;</button>
        </div>

        <form id="dutyForm" method="POST" action="{{ route('app.ops.observer.store') }}" class="mt-4 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="dutyFormMethod" value="POST">

            <div>
                <label for="modal_date" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Tanggal (UTC)</label>
                <input type="date" id="modal_date" name="date" required value="{{ $state['date'] }}"
                       class="mt-1 w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
            </div>

            <div>
                <label for="modal_observer_1" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Periode 1 (00:00–11:59 UTC)</label>
                <select id="modal_observer_1" name="observer_1"
                        class="mt-1 w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
                    <option value="">-- Belum dipilih --</option>
                    @foreach ($observers as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="modal_observer_2" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Periode 2 (12:00–23:59 UTC)</label>
                <select id="modal_observer_2" name="observer_2"
                        class="mt-1 w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
                    <option value="">-- Belum dipilih --</option>
                    @foreach ($observers as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeDutyModal()"
                        class="rounded-lg border border-slate-300 dark:border-slate-700 px-4 py-2 text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:bg-slate-800/60">
                    Batal
                </button>
                <button type="submit"
                        class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-700">
                    Simpan
                </button>
            </div>
        </form>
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
</script>
@endsection