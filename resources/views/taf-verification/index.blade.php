@extends('layouts.app')

@section('title', 'TAF Verification')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-800 dark:text-slate-100">TAF Verification</h1>
            <p class="text-sm text-slate-500">Verifikasi akurasi TAF terhadap observasi METAR/SPECI (7 parameter ICAO).</p>
        </div>
        <div class="flex items-center gap-2">
            <input type="text" id="icaoInput" value="{{ $defaultIcao ?? 'WITT' }}" maxlength="4"
                class="w-24 uppercase rounded-lg border-slate-300 dark:border-slate-700 text-sm font-semibold tracking-wider"
                placeholder="ICAO">
            <button type="button" id="btnScrape"
                class="px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white text-sm font-medium rounded-lg shadow-sm transition">
                Ambil Data BMKG
            </button>
        </div>
    </div>

    {{-- Alert Status --}}
    <div id="alertBox" class="hidden rounded-lg p-3 text-sm"></div>

    {{-- Form Input --}}
    <form id="verifyForm" action="{{ route('app.ops.taf.export') }}" method="POST"
        class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 p-5 space-y-4">
        @csrf
        <input type="hidden" name="icao" id="formIcao" value="{{ $defaultIcao ?? 'WITT' }}">

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Raw TAF</label>
                <textarea name="taf_raw" id="tafRaw" rows="3" required
                    class="w-full rounded-lg border-slate-300 dark:border-slate-700 font-mono text-xs"
                    placeholder="TAF WITT 270500Z 2706/2806 24010KT 9999 FEW018 ..."></textarea>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Tanggal Referensi (UTC)</label>
                <input type="date" name="reference_date" id="refDate" value="{{ now('UTC')->format('Y-m-d') }}"
                    class="w-full rounded-lg border-slate-300 dark:border-slate-700 text-sm">
                <p class="text-xs text-slate-400 mt-1">Digunakan untuk resolusi tanggal lintas bulan (DDHH/DDHH).</p>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Raw METAR / SPECI (1 baris per berita)</label>
            <textarea name="observations_raw" id="obsRaw" rows="6" required
                class="w-full rounded-lg border-slate-300 dark:border-slate-700 font-mono text-xs"
                placeholder="METAR WITT 270600Z 24008KT 9999 FEW018 30/24 Q1010=&#10;SPECI WITT 270630Z ..."></textarea>
        </div>

        <div class="flex flex-wrap items-center gap-3 pt-2">
            <button type="button" id="btnVerify"
                class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-lg shadow-sm transition">
                Jalankan Verifikasi
            </button>
            <button type="submit" id="btnExport"
                class="px-5 py-2 bg-slate-800 hover:bg-slate-900 text-white text-sm font-medium rounded-lg shadow-sm transition">
                Export Excel (.xlsx)
            </button>
        </div>
    </form>

    {{-- Hasil Verifikasi --}}
    <div id="resultSection" class="hidden space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4">
                <div class="text-xs text-slate-500">Akurasi Keseluruhan</div>
                <div id="statOverall" class="text-3xl font-bold text-emerald-600 mt-1">0%</div>
            </div>
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4">
                <div class="text-xs text-slate-500">Total Slot Observasi</div>
                <div id="statSlots" class="text-3xl font-bold text-slate-800 dark:text-slate-100 mt-1">0</div>
            </div>
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 md:col-span-2">
                <div class="text-xs text-slate-500">Periode Validitas TAF</div>
                <div id="statPeriod" class="text-sm font-semibold text-slate-800 dark:text-slate-100 mt-2">-</div>
            </div>
        </div>

        {{-- Chart Akurasi 7 Parameter --}}
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5">
            <h2 class="text-base font-semibold text-slate-800 dark:text-slate-100 mb-3">Akurasi per Parameter (%)</h2>
            <div class="h-64">
                <canvas id="accuracyChart"></canvas>
            </div>
        </div>

        {{-- Tabel Detail per Slot --}}
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden">
            <div class="px-5 py-3 border-b border-slate-200 dark:border-slate-800 font-semibold text-slate-800 dark:text-slate-100 text-sm">
                Detail Skor per Slot Observasi
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-600">
                        <tr>
                            <th class="px-3 py-2 text-left">Waktu (UTC)</th>
                            <th class="px-3 py-2 text-left">Tipe</th>
                            <th class="px-3 py-2 text-left">Raw Observasi</th>
                            <th class="px-2 py-2 text-center">Dir</th>
                            <th class="px-2 py-2 text-center">Spd</th>
                            <th class="px-2 py-2 text-center">Gust</th>
                            <th class="px-2 py-2 text-center">Vis</th>
                            <th class="px-2 py-2 text-center">Wx</th>
                            <th class="px-2 py-2 text-center">Cld</th>
                            <th class="px-2 py-2 text-center">Ceil</th>
                        </tr>
                    </thead>
                    <tbody id="slotsTableBody" class="divide-y divide-slate-100"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
    const icaoInput = document.getElementById('icaoInput');
    const formIcao = document.getElementById('formIcao');
    const alertBox = document.getElementById('alertBox');
    let chartInstance = null;

    icaoInput.addEventListener('input', () => {
        formIcao.value = icaoInput.value.toUpperCase();
    });

    function showAlert(msg, type = 'info') {
        alertBox.className = 'rounded-lg p-3 text-sm ' + (
            type === 'error' ? 'bg-red-50 text-red-700 border border-red-200' :
            type === 'success' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' :
            'bg-sky-50 text-sky-700 border border-sky-200'
        );
        alertBox.textContent = msg;
        alertBox.classList.remove('hidden');
    }

    function badgeScore(val) {
        if (val === 1) return '<span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 font-semibold">1</span>';
        if (val === 0) return '<span class="px-2 py-0.5 rounded bg-red-100 text-red-700 font-semibold">0</span>';
        return '<span class="text-slate-400">N/A</span>';
    }

    // 1. Scrape BMKG Aviation
    document.getElementById('btnScrape').addEventListener('click', async () => {
        const icao = icaoInput.value.trim().toUpperCase();
        if (icao.length !== 4) return showAlert('Kode ICAO harus 4 huruf (misal: WITT).', 'error');

        showAlert('Mengambil data terbaru dari BMKG Aviation...');
        try {
            const res = await fetch('{{ route('app.ops.taf.scrape') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ icao })
            });
            const json = await res.json();
            if (!res.ok) throw new Error(json.message || 'Gagal mengambil data.');

            if (json.data.tafs?.length) document.getElementById('tafRaw').value = json.data.tafs[0];
            if (json.data.observations?.length) document.getElementById('obsRaw').value = json.data.observations.join('\n');

            showAlert(`Berhasil mengambil ${json.data.tafs.length} TAF dan ${json.data.observations.length} METAR/SPECI untuk ${icao}.`, 'success');
        } catch (err) {
            showAlert(err.message, 'error');
        }
    });

    // 2. Jalankan Verifikasi
    document.getElementById('btnVerify').addEventListener('click', async () => {
        const payload = {
            icao: icaoInput.value.trim().toUpperCase(),
            taf_raw: document.getElementById('tafRaw').value,
            observations_raw: document.getElementById('obsRaw').value,
            reference_date: document.getElementById('refDate').value
        };

        showAlert('Menghitung skor verifikasi...');
        try {
            const res = await fetch('{{ route('app.ops.taf.verify') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify(payload)
            });
            const json = await res.json();
            if (!res.ok) throw new Error(json.message || 'Validasi gagal.');

            const d = json.data;
            document.getElementById('resultSection').classList.remove('hidden');
            document.getElementById('statOverall').textContent = `${d.summary.overall_accuracy}%`;
            document.getElementById('statSlots').textContent = d.summary.total_slots;
            document.getElementById('statPeriod').textContent = `${d.taf.valid_from} s/d ${d.taf.valid_to}`;

            // Render Tabel
            const tbody = document.getElementById('slotsTableBody');
            tbody.innerHTML = d.slots.map(s => `
                <tr>
                    <td class="px-3 py-2 whitespace-nowrap font-mono">${s.observed_at}</td>
                    <td class="px-3 py-2 whitespace-nowrap">${s.obs_type}${s.is_correction ? ' <span class="text-amber-600 font-bold">COR</span>' : ''}</td>
                    <td class="px-3 py-2 font-mono text-slate-600">${s.obs_raw}</td>
                    <td class="px-2 py-2 text-center">${badgeScore(s.scores.wind_dir)}</td>
                    <td class="px-2 py-2 text-center">${badgeScore(s.scores.wind_speed)}</td>
                    <td class="px-2 py-2 text-center">${badgeScore(s.scores.wind_gust)}</td>
                    <td class="px-2 py-2 text-center">${badgeScore(s.scores.visibility)}</td>
                    <td class="px-2 py-2 text-center">${badgeScore(s.scores.precipitation)}</td>
                    <td class="px-2 py-2 text-center">${badgeScore(s.scores.cloud)}</td>
                    <td class="px-2 py-2 text-center">${badgeScore(s.scores.ceiling)}</td>
                </tr>
            `).join('');

            // Render Chart.js
            const labels = ['Wind Dir', 'Wind Spd', 'Wind Gust', 'Visibility', 'Precip', 'Cloud', 'Ceiling'];
            const keys = ['wind_dir', 'wind_speed', 'wind_gust', 'visibility', 'precipitation', 'cloud', 'ceiling'];
            const values = keys.map(k => d.summary.parameter_accuracy[k] ?? 0);

            if (chartInstance) chartInstance.destroy();
            chartInstance = new Chart(document.getElementById('accuracyChart'), {
                type: 'bar',
                data: {
                    labels,
                    datasets: [{
                        label: 'Akurasi (%)',
                        data: values,
                        backgroundColor: '#0ea5e9',
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { y: { beginAtZero: true, max: 100 } }
                }
            });

            showAlert('Verifikasi selesai.', 'success');
        } catch (err) {
            showAlert(err.message, 'error');
        }
    });
});
</script>
@endsection