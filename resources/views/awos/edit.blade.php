@php
    $utcValue = old(
        'data_timestamp',
        $awos->data_timestamp?->copy()->timezone('UTC')->format('Y-m-d\TH:i') ?? now('UTC')->format('Y-m-d\TH:i')
    );

    $initialAwosState = [
        'device_id' => (string) old('device_id', $awos->device_id ?? 'AWOS-WITN-01'),
        'data_timestamp' => $utcValue,
        'wind_dir_10m' => (string) old('wind_dir_10m', $awos->wind_dir_10m ?? ''),
        'wind_spd_10m_kt' => (string) old('wind_spd_10m_kt', $awos->wind_spd_10m_kt ?? ''),
        'wind_gustav_10m_kt' => (string) old('wind_gustav_10m_kt', $awos->wind_gustav_10m_kt ?? ''),
        'wind_peak_10m_kt' => (string) old('wind_peak_10m_kt', $awos->wind_peak_10m_kt ?? ''),
        'wind_dirccw_10m' => (string) old('wind_dirccw_10m', $awos->wind_dirccw_10m ?? ''),
        'wind_dircw_10m' => (string) old('wind_dircw_10m', $awos->wind_dircw_10m ?? ''),
        'wind_dir_2m' => (string) old('wind_dir_2m', $awos->wind_dir_2m ?? ''),
        'wind_spd_2m_kt' => (string) old('wind_spd_2m_kt', $awos->wind_spd_2m_kt ?? ''),
        'wind_spdx_2m_kt' => (string) old('wind_spdx_2m_kt', $awos->wind_spdx_2m_kt ?? ''),
        'at_5m_c' => (string) old('at_5m_c', $awos->at_5m_c ?? ''),
        'dp_5m_c' => (string) old('dp_5m_c', $awos->dp_5m_c ?? ''),
        'rh_5m' => (string) old('rh_5m', $awos->rh_5m ?? ''),
        'qnh_1m_mb' => (string) old('qnh_1m_mb', $awos->qnh_1m_mb ?? ''),
        'qfe_1m_mb' => (string) old('qfe_1m_mb', $awos->qfe_1m_mb ?? ''),
        'bplow_1m_mb' => (string) old('bplow_1m_mb', $awos->bplow_1m_mb ?? ''),
        'pp_1h_mm' => (string) old('pp_1h_mm', $awos->pp_1h_mm ?? ''),
        'pp_6h_mm' => (string) old('pp_6h_mm', $awos->pp_6h_mm ?? ''),
        'sr_6m_w_m2' => (string) old('sr_6m_w_m2', $awos->sr_6m_w_m2 ?? ''),
        'sr_6m_j_mncm2' => (string) old('sr_6m_j_mncm2', $awos->sr_6m_j_mncm2 ?? ''),
    ];
@endphp

<script>
    window.awosFormPage = function (elevation, initial) {
        return {
            elevation: elevation,
            f: initial,
            get wind10MsDisplay() {
                const kt = parseFloat(this.f.wind_spd_10m_kt);
                return isNaN(kt) ? '-' : (kt * 0.514444).toFixed(1) + ' m/s';
            },
            get qnhInhgDisplay() {
                const qnh = parseFloat(this.f.qnh_1m_mb);
                return isNaN(qnh) ? '-' : (qnh / 33.8638867).toFixed(2) + ' inHg';
            },
            calcQnh() {
                const qfe = parseFloat(this.f.qfe_1m_mb);
                if (isNaN(qfe) || qfe <= 0) return;
                const denom = Math.pow(1 - ((0.0065 * this.elevation) / 288.15), 5.25588);
                if (denom > 0) {
                    this.f.qnh_1m_mb = (qfe / denom).toFixed(1);
                }
            },
            calcTd() {
                const tt = parseFloat(this.f.at_5m_c);
                const rh = parseFloat(this.f.rh_5m);
                if (isNaN(tt) || isNaN(rh) || rh <= 0 || rh > 100) return;
                const alpha = Math.log(rh / 100.0) + ((17.625 * tt) / (243.04 + tt));
                this.f.dp_5m_c = ((243.04 * alpha) / (17.625 - alpha)).toFixed(1);
            }
        };
    };
</script>

@if ($errors->any())
    <div class="mb-5 rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 text-xs text-rose-700 dark:text-rose-300 space-y-1">
        <div class="font-bold">Periksa kembali isian berikut:</div>
        <ul class="list-disc list-inside space-y-0.5">
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div x-data="awosFormPage({{ (float) $station['elevation'] }}, @js($initialAwosState))" class="space-y-6">

    {{-- Section 1: Waktu & Perangkat --}}
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-5 space-y-4">
        <h2 class="text-sm font-bold text-slate-900 dark:text-white border-b border-slate-100 dark:border-slate-800 pb-2.5">
            1. Waktu Pengamatan (UTC) &amp; Identitas Logger AWOS
        </h2>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Waktu Observasi (UTC) <span class="text-rose-500">*</span></label>
                <input type="datetime-local" name="data_timestamp" step="60" x-model="f.data_timestamp" required
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Device ID <span class="text-rose-500">*</span></label>
                <input type="text" name="device_id" x-model="f.device_id" required
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
            </div>
        </div>
    </div>

    {{-- Section 2: Sensor Angin 10m & 2m --}}
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-5 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2.5">
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">2. Sensor Angin Permukaan (10m &amp; 2m)</h2>
            <span class="text-[11px] font-mono text-sky-600 dark:text-sky-400">
                10m: <strong x-text="wind10MsDisplay"></strong>
            </span>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 0.875rem;">
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Arah 10m (° True)</label>
                <input type="number" name="wind_dir_10m" min="0" max="360" x-model="f.wind_dir_10m"
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Kecepatan 10m (kt)</label>
                <input type="number" step="0.1" name="wind_spd_10m_kt" min="0" max="150" x-model="f.wind_spd_10m_kt"
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Gust 10m (kt)</label>
                <input type="number" step="0.1" name="wind_gustav_10m_kt" min="0" max="180" x-model="f.wind_gustav_10m_kt"
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Peak 10m (kt)</label>
                <input type="number" step="0.1" name="wind_peak_10m_kt" min="0" max="180" x-model="f.wind_peak_10m_kt"
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Variasi CCW 10m (°)</label>
                <input type="number" name="wind_dirccw_10m" min="0" max="360" x-model="f.wind_dirccw_10m"
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Variasi CW 10m (°)</label>
                <input type="number" name="wind_dircw_10m" min="0" max="360" x-model="f.wind_dircw_10m"
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Arah 2m (° True)</label>
                <input type="number" name="wind_dir_2m" min="0" max="360" x-model="f.wind_dir_2m"
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Kecepatan 2m (kt)</label>
                <input type="number" step="0.1" name="wind_spd_2m_kt" min="0" max="150" x-model="f.wind_spd_2m_kt"
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Maksimum 2m (kt)</label>
                <input type="number" step="0.1" name="wind_spdx_2m_kt" min="0" max="180" x-model="f.wind_spdx_2m_kt"
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
            </div>
        </div>
    </div>

    {{-- Section 3 & 4: Tekanan Penerbangan + Suhu, Hujan & Radiasi --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1.5rem;">
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2.5">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">3. Tekanan Penerbangan (QNH / QFE)</h2>
                <button type="button" @click="calcQnh()"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-sky-500/15 text-sky-600 dark:text-sky-300 cursor-pointer">
                    Hitung QNH ({{ $station['elevation'] }}m)
                </button>
            </div>
            <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.875rem;">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">QFE 1m (hPa)</label>
                    <input type="number" step="0.1" name="qfe_1m_mb" x-model="f.qfe_1m_mb" @input="calcQnh()"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                        QNH 1m (hPa) <span class="text-[10px] font-normal text-slate-400" x-text="'· ' + qnhInhgDisplay"></span>
                    </label>
                    <input type="number" step="0.1" name="qnh_1m_mb" x-model="f.qnh_1m_mb"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
                </div>
                <div class="col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">BPLOW 1m (hPa)</label>
                    <input type="number" step="0.1" name="bplow_1m_mb" x-model="f.bplow_1m_mb"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2.5">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">4. Suhu 5m, Hujan &amp; Radiasi</h2>
                <button type="button" @click="calcTd()"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-emerald-500/15 text-emerald-600 dark:text-emerald-300 cursor-pointer">
                    Hitung Td
                </button>
            </div>
            <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.875rem;">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Suhu Udara 5m (°C)</label>
                    <input type="number" step="0.1" name="at_5m_c" x-model="f.at_5m_c" @input="calcTd()"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Kelembapan RH 5m (%)</label>
                    <input type="number" step="0.1" name="rh_5m" min="0" max="100" x-model="f.rh_5m" @input="calcTd()"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Titik Embun Td 5m (°C)</label>
                    <input type="number" step="0.1" name="dp_5m_c" x-model="f.dp_5m_c"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Hujan 1 Jam (mm)</label>
                    <input type="number" step="0.1" name="pp_1h_mm" min="0" x-model="f.pp_1h_mm"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Hujan 6 Jam (mm)</label>
                    <input type="number" step="0.1" name="pp_6h_mm" min="0" x-model="f.pp_6h_mm"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Radiasi 6m (W/m²)</label>
                    <input type="number" step="0.1" name="sr_6m_w_m2" min="0" x-model="f.sr_6m_w_m2"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
                </div>
                <div class="col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Radiasi Kumulatif 6m (J/cm²)</label>
                    <input type="number" step="0.1" name="sr_6m_j_mncm2" min="0" x-model="f.sr_6m_j_mncm2"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
                </div>
            </div>
        </div>
    </div>

    <div class="flex items-center justify-end gap-2.5 pt-2">
        <a href="{{ route('app.weather.awos') }}"
           class="rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2.5 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
            Batal
        </a>
        <button type="submit"
                class="rounded-xl bg-sky-500 hover:bg-sky-400 px-6 py-2.5 text-xs font-semibold text-white shadow-sm shadow-sky-500/25 transition cursor-pointer">
            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Data AWOS' }}
        </button>
    </div>
</div>