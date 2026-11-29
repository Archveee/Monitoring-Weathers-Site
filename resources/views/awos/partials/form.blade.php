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

    $inputClass = 'w-full rounded-xl border border-sky-200/80 dark:border-slate-700/80 bg-sky-50/40 dark:bg-slate-800/75 px-3.5 py-2.5 text-xs font-mono text-slate-900 dark:text-white placeholder:text-slate-400 hover:border-sky-400 dark:hover:border-sky-500/70 hover:bg-white dark:hover:bg-slate-800 focus:bg-white dark:focus:bg-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition-all duration-150';
    $labelClass = 'block text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5';
@endphp

<script>
    window.awosFormPage = function (elevation, initial) {
        return {
            elevation: elevation,
            f: initial,
            stepField(field, delta, step = 0.1, min = -999, max = 9999, decimals = 1) {
                const current = parseFloat(this.f[field]);
                const base = isNaN(current) ? 0 : current;
                let next = base + (delta * step);
                if (min !== null && next < min) next = min;
                if (max !== null && next > max) next = max;
                const factor = Math.pow(10, decimals);
                next = Math.round(next * factor) / factor;
                this.f[field] = decimals > 0 ? next.toFixed(decimals) : String(Math.round(next));

                if (['at_5m_c', 'rh_5m'].includes(field)) {
                    this.calcTd();
                }
                if (field === 'qfe_1m_mb') {
                    this.calcQnh();
                }
            },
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
    <div class="mb-5 rounded-2xl border border-rose-300/80 dark:border-rose-500/30 bg-gradient-to-r from-rose-50 to-orange-50/70 dark:from-rose-500/15 dark:to-orange-500/10 p-4 text-xs text-rose-700 dark:text-rose-300 shadow-xs">
        <div class="flex items-center gap-2 font-bold mb-1.5">
            <span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-rose-500 text-white text-[11px] font-bold">!</span>
            <span>Periksa kembali isian berikut:</span>
        </div>
        <ul class="list-disc list-inside space-y-0.5 pl-7">
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div x-data="awosFormPage({{ (float) $station['elevation'] }}, @js($initialAwosState))" class="space-y-6">

    {{-- Section 1: Waktu & Perangkat (Sky / Blue Theme) --}}
    <div class="group relative overflow-hidden rounded-2xl border border-sky-200/80 dark:border-sky-900/50 bg-gradient-to-br from-white via-white to-sky-50/50 dark:from-slate-900 dark:via-slate-900 dark:to-sky-950/20 p-5 sm:p-6 shadow-xs hover:border-sky-400 dark:hover:border-sky-500/60 hover:shadow-lg hover:shadow-sky-500/10 transition-all duration-200 space-y-5">
        <div class="h-1 w-full bg-gradient-to-r from-sky-400 to-blue-600 absolute top-0 left-0"></div>
        <div class="flex items-center gap-3 border-b border-sky-100 dark:border-slate-800 pb-3.5">
            <div class="w-9 h-9 rounded-2xl bg-gradient-to-br from-sky-500 to-blue-600 text-white font-mono text-xs font-bold flex items-center justify-center shadow-sm shadow-sky-500/30 group-hover:scale-105 transition-transform shrink-0">01</div>
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Waktu Pengamatan (UTC) &amp; Identitas Logger AWOS</h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Stem waktu observasi UTC serta kode perangkat sensor penerbangan</p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="{{ $labelClass }}">Waktu Observasi (UTC) <span class="text-rose-500">*</span></label>
                <input type="datetime-local" name="data_timestamp" step="60" x-model="f.data_timestamp" required
                       class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">Device ID <span class="text-rose-500">*</span></label>
                <input type="text" name="device_id" x-model="f.device_id" required
                       class="{{ $inputClass }}">
            </div>
        </div>
    </div>

    {{-- Section 2: Sensor Angin 10m & 2m (Teal / Emerald Theme) --}}
    <div class="group relative overflow-hidden rounded-2xl border border-teal-200/80 dark:border-teal-900/50 bg-gradient-to-br from-white via-white to-teal-50/50 dark:from-slate-900 dark:via-slate-900 dark:to-teal-950/20 p-5 sm:p-6 shadow-xs hover:border-teal-400 dark:hover:border-teal-500/60 hover:shadow-lg hover:shadow-teal-500/10 transition-all duration-200 space-y-5">
        <div class="h-1 w-full bg-gradient-to-r from-teal-400 to-emerald-600 absolute top-0 left-0"></div>
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-teal-100 dark:border-slate-800 pb-3.5">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-2xl bg-gradient-to-br from-teal-400 to-emerald-600 text-white font-mono text-xs font-bold flex items-center justify-center shadow-sm shadow-teal-500/30 group-hover:scale-105 transition-transform shrink-0">02</div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Sensor Angin Permukaan (10m &amp; 2m)</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Arah True, kecepatan rata-rata (kt), gust, peak, dan sektor variasi</p>
                </div>
            </div>

            <span class="rounded-lg bg-teal-500/15 border border-teal-500/30 px-2.5 py-1 text-[11px] font-mono text-teal-700 dark:text-teal-300 hover:bg-teal-500/25 transition-colors">
                10m: <strong x-text="wind10MsDisplay"></strong>
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ([
                ['field' => 'wind_dir_10m', 'label' => 'Arah 10m (True)', 'unit' => 'deg', 'step' => 10, 'min' => 0, 'max' => 360, 'dec' => 0],
                ['field' => 'wind_spd_10m_kt', 'label' => 'Kecepatan 10m', 'unit' => 'kt', 'step' => 0.1, 'min' => 0, 'max' => 150, 'dec' => 1],
                ['field' => 'wind_gustav_10m_kt', 'label' => 'Gust 10m', 'unit' => 'kt', 'step' => 0.1, 'min' => 0, 'max' => 180, 'dec' => 1],
                ['field' => 'wind_peak_10m_kt', 'label' => 'Peak 10m', 'unit' => 'kt', 'step' => 0.1, 'min' => 0, 'max' => 180, 'dec' => 1],
                ['field' => 'wind_dirccw_10m', 'label' => 'Variasi CCW 10m', 'unit' => 'deg', 'step' => 10, 'min' => 0, 'max' => 360, 'dec' => 0],
                ['field' => 'wind_dircw_10m', 'label' => 'Variasi CW 10m', 'unit' => 'deg', 'step' => 10, 'min' => 0, 'max' => 360, 'dec' => 0],
                ['field' => 'wind_dir_2m', 'label' => 'Arah 2m (True)', 'unit' => 'deg', 'step' => 10, 'min' => 0, 'max' => 360, 'dec' => 0],
                ['field' => 'wind_spd_2m_kt', 'label' => 'Kecepatan 2m', 'unit' => 'kt', 'step' => 0.1, 'min' => 0, 'max' => 150, 'dec' => 1],
                ['field' => 'wind_spdx_2m_kt', 'label' => 'Maksimum 2m', 'unit' => 'kt', 'step' => 0.1, 'min' => 0, 'max' => 180, 'dec' => 1],
            ] as $item)
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">{{ $item['label'] }}</label>
                        <span class="rounded-md bg-teal-500/15 border border-teal-500/20 px-1.5 py-0.5 font-mono text-[10px] font-bold text-teal-700 dark:text-teal-300">{{ $item['unit'] }}</span>
                    </div>
                    <div class="flex items-center rounded-xl border border-teal-200/80 dark:border-slate-700/80 bg-teal-50/40 dark:bg-slate-800/75 p-1 hover:border-teal-400 dark:hover:border-teal-500/70 hover:bg-white dark:hover:bg-slate-800 focus-within:border-teal-500 focus-within:ring-2 focus-within:ring-teal-500/20 focus-within:bg-white dark:focus-within:bg-slate-900 transition-all duration-150">
                        <button type="button" @click="stepField('{{ $item['field'] }}', -1, {{ $item['step'] }}, {{ $item['min'] }}, {{ $item['max'] }}, {{ $item['dec'] }})"
                                class="w-7 h-7 rounded-lg bg-teal-500/15 hover:bg-teal-500 hover:text-white hover:shadow-sm hover:shadow-teal-500/30 hover:scale-105 active:scale-95 text-teal-700 dark:text-teal-300 font-bold text-sm flex items-center justify-center transition-all duration-150 cursor-pointer shrink-0">−</button>
                        <input type="number" step="{{ $item['step'] === 10 ? '1' : '0.1' }}" name="{{ $item['field'] }}" min="{{ $item['min'] }}" max="{{ $item['max'] }}"
                               x-model="f.{{ $item['field'] }}"
                               class="w-full min-w-0 bg-transparent px-2 py-1 text-center text-xs font-mono font-semibold text-slate-900 dark:text-white focus:outline-none">
                        <button type="button" @click="stepField('{{ $item['field'] }}', 1, {{ $item['step'] }}, {{ $item['min'] }}, {{ $item['max'] }}, {{ $item['dec'] }})"
                                class="w-7 h-7 rounded-lg bg-teal-500/15 hover:bg-teal-500 hover:text-white hover:shadow-sm hover:shadow-teal-500/30 hover:scale-105 active:scale-95 text-teal-700 dark:text-teal-300 font-bold text-sm flex items-center justify-center transition-all duration-150 cursor-pointer shrink-0">+</button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Section 3 & 4: Tekanan Penerbangan + Suhu, Hujan & Radiasi --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Section 3: Tekanan Penerbangan (Indigo / Purple Theme) --}}
        <div class="group relative overflow-hidden rounded-2xl border border-indigo-200/80 dark:border-indigo-900/50 bg-gradient-to-br from-white via-white to-indigo-50/50 dark:from-slate-900 dark:via-slate-900 dark:to-indigo-950/20 p-5 sm:p-6 shadow-xs hover:border-indigo-400 dark:hover:border-indigo-500/60 hover:shadow-lg hover:shadow-indigo-500/10 transition-all duration-200 space-y-5">
            <div class="h-1 w-full bg-gradient-to-r from-indigo-500 to-purple-600 absolute top-0 left-0"></div>
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-indigo-100 dark:border-slate-800 pb-3.5">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 text-white font-mono text-xs font-bold flex items-center justify-center shadow-sm shadow-indigo-500/30 group-hover:scale-105 transition-transform shrink-0">03</div>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">Tekanan Penerbangan (QNH / QFE)</h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Altimeter setting QNH otomatis dari QFE stasiun</p>
                    </div>
                </div>
                <button type="button" @click="calcQnh()"
                        class="px-3 py-1.5 rounded-xl text-[11px] font-semibold border border-indigo-500/30 bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-500 hover:text-white hover:border-indigo-500 hover:shadow-md hover:shadow-indigo-500/25 hover:-translate-y-0.5 active:scale-95 transition-all duration-150 cursor-pointer">
                    Hitung QNH ({{ $station['elevation'] }}m)
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">QFE 1m</label>
                        <span class="rounded-md bg-purple-500/15 border border-purple-500/20 px-1.5 py-0.5 font-mono text-[10px] font-bold text-purple-700 dark:text-purple-300">hPa</span>
                    </div>
                    <div class="flex items-center rounded-xl border border-indigo-200/80 dark:border-slate-700/80 bg-indigo-50/40 dark:bg-slate-800/75 p-1 hover:border-indigo-400 dark:hover:border-indigo-500/70 hover:bg-white dark:hover:bg-slate-800 focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500/20 focus-within:bg-white dark:focus-within:bg-slate-900 transition-all duration-150">
                        <button type="button" @click="stepField('qfe_1m_mb', -1, 0.1, 500, 1100, 1)"
                                class="w-7 h-7 rounded-lg bg-indigo-500/15 hover:bg-indigo-500 hover:text-white hover:shadow-sm hover:shadow-indigo-500/30 hover:scale-105 active:scale-95 text-indigo-700 dark:text-indigo-300 font-bold text-sm flex items-center justify-center transition-all duration-150 cursor-pointer shrink-0">−</button>
                        <input type="number" step="0.1" name="qfe_1m_mb" x-model="f.qfe_1m_mb" @input="calcQnh()"
                               class="w-full min-w-0 bg-transparent px-2 py-1 text-center text-xs font-mono font-semibold text-slate-900 dark:text-white focus:outline-none">
                        <button type="button" @click="stepField('qfe_1m_mb', 1, 0.1, 500, 1100, 1)"
                                class="w-7 h-7 rounded-lg bg-indigo-500/15 hover:bg-indigo-500 hover:text-white hover:shadow-sm hover:shadow-indigo-500/30 hover:scale-105 active:scale-95 text-indigo-700 dark:text-indigo-300 font-bold text-sm flex items-center justify-center transition-all duration-150 cursor-pointer shrink-0">+</button>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                            QNH 1m <span class="text-[10px] font-normal text-indigo-600 dark:text-indigo-400" x-text="'· ' + qnhInhgDisplay"></span>
                        </label>
                        <span class="rounded-md bg-indigo-500/15 border border-indigo-500/20 px-1.5 py-0.5 font-mono text-[10px] font-bold text-indigo-700 dark:text-indigo-300">hPa</span>
                    </div>
                    <div class="flex items-center rounded-xl border border-indigo-200/80 dark:border-slate-700/80 bg-indigo-50/40 dark:bg-slate-800/75 p-1 hover:border-indigo-400 dark:hover:border-indigo-500/70 hover:bg-white dark:hover:bg-slate-800 focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500/20 focus-within:bg-white dark:focus-within:bg-slate-900 transition-all duration-150">
                        <button type="button" @click="stepField('qnh_1m_mb', -1, 0.1,