@php
    $utcValue = old(
        'data_timestamp',
        $aws->data_timestamp?->copy()->timezone('UTC')->format('Y-m-d\TH:i') ?? now('UTC')->format('Y-m-d\TH:i')
    );

    $initialAwsState = [
        'device_id' => (string) old('device_id', $aws->device_id ?? 'AWS-96001'),
        'data_timestamp' => $utcValue,
        'wind_dir_deg_dd' => (string) old('wind_dir_deg_dd', $aws->wind_dir_deg_dd ?? ''),
        'wind_speed_ff' => (string) old('wind_speed_ff', $aws->wind_speed_ff ?? ''),
        'wind_speed_ff_maks' => (string) old('wind_speed_ff_maks', $aws->wind_speed_ff_maks ?? ''),
        'pressure_qfe_mb_derived' => (string) old('pressure_qfe_mb_derived', $aws->pressure_qfe_mb_derived ?? ''),
        'pressure_qff_mb_derived' => (string) old('pressure_qff_mb_derived', $aws->pressure_qff_mb_derived ?? ''),
        'temp_drybulb_c_tttttt' => (string) old('temp_drybulb_c_tttttt', $aws->temp_drybulb_c_tttttt ?? ''),
        'temp_wetbulb_c' => (string) old('temp_wetbulb_c', $aws->temp_wetbulb_c ?? ''),
        'temp_dewpoint_c_tdtdtd' => (string) old('temp_dewpoint_c_tdtdtd', $aws->temp_dewpoint_c_tdtdtd ?? ''),
        'relative_humidity_pc' => (string) old('relative_humidity_pc', $aws->relative_humidity_pc ?? ''),
        'rainfall_last_mm' => (string) old('rainfall_last_mm', $aws->rainfall_last_mm ?? ''),
        'temp_max_c_txtxtx' => (string) old('temp_max_c_txtxtx', $aws->temp_max_c_txtxtx ?? ''),
        'temp_min_c_tntntn' => (string) old('temp_min_c_tntntn', $aws->temp_min_c_tntntn ?? ''),
    ];
@endphp

<script>
    window.awsFormPage = function (elevation, initial) {
        return {
            elevation: elevation,
            f: initial,
            get windKnotDisplay() {
                const ms = parseFloat(this.f.wind_speed_ff);
                return isNaN(ms) ? '-' : (ms * 1.94384).toFixed(1) + ' kt';
            },
            get gustKnotDisplay() {
                const ms = parseFloat(this.f.wind_speed_ff_maks);
                return isNaN(ms) ? '-' : (ms * 1.94384).toFixed(1) + ' kt';
            },
            calcQff() {
                const qfe = parseFloat(this.f.pressure_qfe_mb_derived);
                const tt = parseFloat(this.f.temp_drybulb_c_tttttt);
                if (isNaN(qfe) || isNaN(tt) || qfe <= 0 || tt <= -273.15) return;
                const factor = 1 + ((0.0065 * this.elevation) / (tt + 273.15));
                this.f.pressure_qff_mb_derived = (qfe * Math.pow(factor, 5.257)).toFixed(1);
            },
            calcTdAndTw() {
                const tt = parseFloat(this.f.temp_drybulb_c_tttttt);
                const rh = parseFloat(this.f.relative_humidity_pc);
                if (isNaN(tt) || isNaN(rh) || rh <= 0 || rh > 100) return;
                const alpha = Math.log(rh / 100.0) + ((17.625 * tt) / (243.04 + tt));
                const td = (243.04 * alpha) / (17.625 - alpha);
                this.f.temp_dewpoint_c_tdtdtd = td.toFixed(1);

                const esT = 6.11 * Math.pow(10, (7.5 * tt) / (237.3 + tt));
                let tw = td;
                for (let i = 0; i < 1000; i++) {
                    const esTw = 6.11 * Math.pow(10, (7.5 * tw) / (237.3 + tw));
                    if (((esTw - 0.7947 * (tt - tw)) / esT) * 100 >= rh) {
                        this.f.temp_wetbulb_c = tw.toFixed(1);
                        break;
                    }
                    tw += 0.1;
                }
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

<div x-data="awsFormPage({{ (float) $station['elevation'] }}, @js($initialAwsState))" class="space-y-6">

    {{-- Section 1: Identitas Waktu & Perangkat --}}
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-5 space-y-4">
        <h2 class="text-sm font-bold text-slate-900 dark:text-white border-b border-slate-100 dark:border-slate-800 pb-2.5">
            1. Waktu Pengamatan (UTC) &amp; Identitas Perangkat
        </h2>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Waktu Pengamatan (UTC) <span class="text-rose-500">*</span></label>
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

    {{-- Section 2: Angin --}}
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-5 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2.5">
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">2. Parameter Angin (Satuan Penyimpanan: m/s)</h2>
            <span class="text-[11px] font-mono text-sky-600 dark:text-sky-400">
                Konversi: <strong x-text="windKnotDisplay"></strong> · Gust: <strong x-text="gustKnotDisplay"></strong>
            </span>
        </div>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem;">
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Arah Angin (dd)</label>
                <div class="relative">
                    <input type="number" name="wind_dir_deg_dd" min="0" max="360" x-model="f.wind_dir_deg_dd"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 pl-3 pr-9 py-2 text-xs font-mono text-slate-900 dark:text-white">
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[10px] font-mono text-slate-400">deg</span>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Kecepatan Rata-rata (FF)</label>
                <div class="relative">
                    <input type="number" step="0.01" name="wind_speed_ff" min="0" max="120" x-model="f.wind_speed_ff"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 pl-3 pr-9 py-2 text-xs font-mono text-slate-900 dark:text-white">
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[10px] font-mono text-slate-400">m/s</span>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Kecepatan Maks / Gust</label>
                <div class="relative">
                    <input type="number" step="0.01" name="wind_speed_ff_maks" min="0" max="150" x-model="f.wind_speed_ff_maks"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 pl-3 pr-9 py-2 text-xs font-mono text-slate-900 dark:text-white">
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[10px] font-mono text-slate-400">m/s</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Section 3 & 4: Suhu, Kelembapan, Tekanan & Hujan --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1.5rem;">
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2.5">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">3. Suhu &amp; Kelembapan</h2>
                <button type="button" @click="calcTdAndTw()"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-emerald-500/15 text-emerald-600 dark:text-emerald-300 cursor-pointer">
                    Hitung Td &amp; Tw
                </button>
            </div>
            <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.875rem;">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Suhu Udara TT (°C)</label>
                    <input type="number" step="0.1" name="temp_drybulb_c_tttttt" x-model="f.temp_drybulb_c_tttttt" @input="calcTdAndTw(); calcQff()"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Kelembapan RH (%)</label>
                    <input type="number" name="relative_humidity_pc" min="0" max="100" x-model="f.relative_humidity_pc" @input="calcTdAndTw()"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Titik Embun Td (°C)</label>
                    <input type="number" step="0.1" name="temp_dewpoint_c_tdtdtd" x-model="f.temp_dewpoint_c_tdtdtd"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Bola Basah Tw (°C)</label>
                    <input type="number" step="0.1" name="temp_wetbulb_c" x-model="f.temp_wetbulb_c"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Suhu Maks TX (°C)</label>
                    <input type="number" step="0.1" name="temp_max_c_txtxtx" x-model="f.temp_max_c_txtxtx"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Suhu Min TN (°C)</label>
                    <input type="number" step="0.1" name="temp_min_c_tntntn" x-model="f.temp_min_c_tntntn"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2.5">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">4. Tekanan &amp; Curah Hujan</h2>
                <button type="button" @click="calcQff()"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-sky-500/15 text-sky-600 dark:text-sky-300 cursor-pointer">
                    Reduksi QFF ({{ $station['elevation'] }}m)
                </button>
            </div>
            <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.875rem;">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Tekanan QFE (mb)</label>
                    <input type="number" step="0.1" name="pressure_qfe_mb_derived" x-model="f.pressure_qfe_mb_derived" @input="calcQff()"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Tekanan QFF (mb)</label>
                    <input type="number" step="0.1" name="pressure_qff_mb_derived" x-model="f.pressure_qff_mb_derived"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
                </div>
                <div class="col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Curah Hujan Interval (mm)</label>
                    <input type="number" step="0.01" name="rainfall_last_mm" min="0" x-model="f.rainfall_last_mm"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
                </div>
            </div>
        </div>
    </div>

    <div class="flex items-center justify-end gap-2.5 pt-2">
        <a href="{{ route('app.weather.aws') }}"
           class="rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2.5 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
            Batal
        </a>
        <button type="submit"
                class="rounded-xl bg-sky-500 hover:bg-sky-400 px-6 py-2.5 text-xs font-semibold text-white shadow-sm shadow-sky-500/25 transition cursor-pointer">
            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Data AWS' }}
        </button>
    </div>
</div>