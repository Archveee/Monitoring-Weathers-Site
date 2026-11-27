@extends('layouts.app')

@section('title', 'MET REPORT Generator')

@section('content')
<div class="max-w-5xl mx-auto px-4 py-6 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-800 dark:text-slate-100">MET REPORT / SPECIAL</h1>
            <p class="text-sm text-slate-500">Penyusunan berita lokal rutin/khusus & ekspor kartu gambar PNG.</p>
        </div>
        <button type="button" id="btnAutofill"
            class="px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white text-sm font-medium rounded-lg shadow-sm transition">
            Autofill dari AWOS / Sinoptik
        </button>
    </div>

    <div id="metAlert" class="hidden rounded-lg p-3 text-sm"></div>

    <form id="metForm" action="{{ route('app.ops.met-report.generate') }}" method="POST"
        class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 p-5 space-y-4">
        @csrf
        <input type="hidden" name="output" value="image">

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">ICAO</label>
                <input type="text" name="icao" id="icao" value="{{ $defaultIcao ?? 'WITT' }}" maxlength="4" required
                    class="w-full uppercase rounded-lg border-slate-300 dark:border-slate-700 text-sm font-semibold">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Tipe Berita</label>
                <select name="report_type" id="report_type" class="w-full rounded-lg border-slate-300 dark:border-slate-700 text-sm">
                    <option value="MET REPORT">MET REPORT</option>
                    <option value="SPECIAL">SPECIAL</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Waktu Observasi (UTC)</label>
                <input type="text" name="observed_at" id="observed_at" value="{{ now('UTC')->format('dHi') }}Z" required
                    class="w-full rounded-lg border-slate-300 dark:border-slate-700 text-sm font-mono">
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Arah Angin (deg/VRB)</label>
                <input type="text" name="wind_dir" id="wind_dir" value="000" required
                    class="w-full rounded-lg border-slate-300 dark:border-slate-700 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Kecepatan (KT)</label>
                <input type="number" step="1" name="wind_speed" id="wind_speed" value="0" required
                    class="w-full rounded-lg border-slate-300 dark:border-slate-700 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Gust (KT, opsional)</label>
                <input type="number" step="1" name="wind_gust" id="wind_gust"
                    class="w-full rounded-lg border-slate-300 dark:border-slate-700 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Visibility (meter)</label>
                <input type="number" step="50" name="visibility" id="visibility" value="10000" required
                    class="w-full rounded-lg border-slate-300 dark:border-slate-700 text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Cuaca (Weather)</label>
                <input type="text" name="weather" id="weather" value="NSW" placeholder="NSW / TSRA / -RA"
                    class="w-full rounded-lg border-slate-300 dark:border-slate-700 text-sm font-mono">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Awan (Clouds)</label>
                <input type="text" name="clouds" id="clouds" value="FEW018" placeholder="FEW018 SCT025"
                    class="w-full rounded-lg border-slate-300 dark:border-slate-700 text-sm font-mono">
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Suhu (°C)</label>
                <input type="number" step="0.1" name="temperature" id="temperature" value="28.0" required
                    class="w-full rounded-lg border-slate-300 dark:border-slate-700 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Titik Embun (°C)</label>
                <input type="number" step="0.1" name="dew_point" id="dew_point" value="24.0" required
                    class="w-full rounded-lg border-slate-300 dark:border-slate-700 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">QNH (hPa)</label>
                <input type="number" step="0.1" name="qnh" id="qnh" value="1010.0" required
                    class="w-full rounded-lg border-slate-300 dark:border-slate-700 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">QFE (hPa, opsional)</label>
                <input type="number" step="0.1" name="qfe" id="qfe"
                    class="w-full rounded-lg border-slate-300 dark:border-slate-700 text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Trend</label>
                <input type="text" name="trend" id="trend" value="NOSIG"
                    class="w-full rounded-lg border-slate-300 dark:border-slate-700 text-sm font-mono">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Supplementary Info</label>
                <input type="text" name="supplementary" id="supplementary" placeholder="Opsional"
                    class="w-full rounded-lg border-slate-300 dark:border-slate-700 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Nama Observer</label>
                <input type="text" name="observer_name" id="observer_name" value="{{ auth()->user()->name ?? '' }}"
                    class="w-full rounded-lg border-slate-300 dark:border-slate-700 text-sm">
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3 pt-2">
            <button type="button" id="btnPreview"
                class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-lg shadow-sm transition">
                Generate Teks Preview
            </button>
            <button type="submit"
                class="px-5 py-2 bg-slate-800 hover:bg-slate-900 text-white text-sm font-medium rounded-lg shadow-sm transition">
                Download Kartu PNG
            </button>
        </div>
    </form>

    {{-- Preview Box --}}
    <div id="previewBox" class="hidden bg-slate-900 text-slate-100 rounded-xl p-5 space-y-3">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-sky-400">Preview Berita</span>
            <button type="button" id="btnCopy"
                class="px-3 py-1 bg-slate-700 hover:bg-slate-600 text-xs rounded-md transition">
                Salin Teks
            </button>
        </div>
        <pre id="previewText" class="font-mono text-sm whitespace-pre-wrap break-words"></pre>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
    const alertEl = document.getElementById('metAlert');

    function showAlert(msg, type = 'info') {
        alertEl.className = 'rounded-lg p-3 text-sm ' + (
            type === 'error' ? 'bg-red-50 text-red-700 border border-red-200' :
            type === 'success' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' :
            'bg-sky-50 text-sky-700 border border-sky-200'
        );
        alertEl.textContent = msg;
        alertEl.classList.remove('hidden');
    }

    // 1. Autofill dari AWOS/Sinoptik
    document.getElementById('btnAutofill').addEventListener('click', async () => {
        const icao = document.getElementById('icao').value.trim().toUpperCase() || 'WITT';
        showAlert('Mengambil data observasi terbaru...');
        try {
            const res = await fetch(`{{ route('app.ops.met-report.autofill') }}?icao=${encodeURIComponent(icao)}`, {
                headers: { 'Accept': 'application/json' }
            });
            const json = await res.json();
            if (!res.ok) throw new Error('Gagal mengambil data autofill.');

            const d = json.data;
            ['icao', 'report_type', 'observed_at', 'wind_dir', 'wind_speed', 'wind_gust', 'visibility', 'weather', 'clouds', 'temperature', 'dew_point', 'qnh', 'qfe', 'trend', 'supplementary']
                .forEach(key => {
                    const el = document.getElementById(key);
                    if (el && d[key] !== undefined && d[key] !== null) el.value = d[key];
                });

            showAlert(`Data berhasil diisi dari sumber: ${d.source.toUpperCase()}.`, 'success');
        } catch (err) {
            showAlert(err.message, 'error');
        }
    });

    // 2. Preview Teks
    document.getElementById('btnPreview').addEventListener('click', async () => {
        const form = document.getElementById('metForm');
        const formData = new FormData(form);
        formData.set('output', 'json');

        try {
            const res = await fetch('{{ route('app.ops.met-report.generate') }}', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: formData
            });
            const json = await res.json();
            if (!res.ok) throw new Error(json.message || 'Periksa kembali input form.');

            document.getElementById('previewText').textContent = json.data.formatted_text;
            document.getElementById('previewBox').classList.remove('hidden');
            showAlert('Preview berita berhasil dibuat.', 'success');
        } catch (err) {
            showAlert(err.message, 'error');
        }
    });

    // 3. Salin Teks
    document.getElementById('btnCopy').addEventListener('click', async () => {
        const text = document.getElementById('previewText').textContent;
        await navigator.clipboard.writeText(text);
        showAlert('Teks MET REPORT disalin ke clipboard.', 'success');
    });
});
</script>
@endsection