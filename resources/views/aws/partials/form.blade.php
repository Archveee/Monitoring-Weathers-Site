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

    $inputClass = 'w-full rounded-xl border border-sky-200/80 dark:border-slate-700/80 bg-sky-50/40 dark:bg-slate-800/75 px-3.5 py-2.5 text-xs font-mono text-slate-900 dark:text-white placeholder:text-slate-400 hover:border-sky-400 dark:hover:border-sky-500/70 hover:bg-white dark:hover:bg-slate-800 focus:bg-white dark:focus:bg-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition-all duration-150';
    $labelClass = 'block text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5';
@endphp

<script>
    window.awsFormPage = function (elevation, initial) {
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

                if (['temp_drybulb_c_tttttt', 'relative_humidity_pc'].includes(field)) {
                    this.calcTdAndTw();
                }
                if (['temp_drybulb_c_tttttt', 'pressure_qfe_mb_derived'].includes(field)) {
                    this.calcQff();
                }
            },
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

<div x-data="awsFormPage({{ (float) $station['elevation'] }}, @js($initialAwsState))" class="space-y-6">

    {{-- Section 1: Identitas Waktu & Perangkat (Sky / Blue Theme) --}}
    <div class="group relative overflow-hidden rounded-2xl border border-sky-200/80 dark:border-sky-900/50 bg-gradient-to-br from-white via-white to-sky-50/50 dark:from-slate-900 dark:via-slate-900 dark:to-sky-950/20 p-5 sm:p-6 shadow-xs hover:border-sky-400 dark:hover:border-sky-500/60 hover:shadow-lg hover:shadow-sky-500/10 transition-all duration-200 space-y-5">
        <div class="h-1 w-full bg-gradient-to-r from-sky-400 to-blue-600 absolute top-0 left-0"></div>
        <div class="flex items-center gap-3 border-b border-sky-100 dark:border-slate-800 pb-3.5">
            <div class="w-9 h-9 rounded-2xl bg-gradient-to-br from-sky-500 to-blue-600 text-white font-mono text-xs font-bold flex items-center justify-center shadow-sm shadow-sky-500/30 group-hover:scale-105 transition-transform shrink-0">01</div>
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Waktu Pengamatan (UTC) &amp; Identitas Perangkat</h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Stem waktu pengamatan UTC serta kode perangkat sensor AWS</p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="{{ $labelClass }}">Waktu Pengamatan (UTC) <span class="text-rose-500">*</span></label>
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

    {{-- Section 2: Angin (Teal / Emerald Theme) --}}
    <div class="group relative overflow-hidden rounded-2xl border border-teal-200/80 dark:border-teal-900/50 bg-gradient-to-br from-white via-white to-teal-50/50 dark:from-slate-900 dark:via-slate-900 dark:to-teal-950/20 p-5 sm:p-6 shadow-xs hover:border-teal-400 dark:hover:border-teal-500/60 hover:shadow-lg hover:shadow-teal-500/10 transition-all duration-200 space-y-5">
        <div class="h-1 w-full bg-gradient-to-r from-teal-400 to-emerald-600 absolute top-0 left-0"></div>
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-teal-100 dark:border-slate-800 pb-3.5">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-2xl bg-gradient-to-br from-teal-400 to-emerald-600 text-white font-mono text-xs font-bold flex items-center justify-center shadow-sm shadow-teal-500/30 group-hover:scale-105 transition-transform shrink-0">02</div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Parameter Angin (Satuan Penyimpanan: m/s)</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Arah angin permukaan, kecepatan rata-rata, dan embusan maksimum</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-[11px] font-mono">
                <span class="rounded-lg bg-teal-500/15 border border-teal-500/30 px-2.5 py-1 text-teal-700 dark:text-teal-300 hover:bg-teal-500/25 transition-colors">
                    FF: <strong x-text="windKnotDisplay"></strong>
                </span>
                <span class="rounded-lg bg-rose-500/15 border border-rose-500/30 px-2.5 py-1 text-rose-700 dark:text-rose-300 hover:bg-rose-500/25 transition-colors">
                    Gust: <strong x-text="gustKnotDisplay"></strong>
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            @foreach ([
                ['field' => 'wind_dir_deg_dd', 'label' => 'Arah Angin (dd)', 'unit' => 'deg', 'step' => 10, 'min' => 0, 'max' => 360, 'dec' => 0, 'ph' => '0–360'],
                ['field' => 'wind_speed_ff', 'label' => 'Kecepatan Rata-rata (FF)', 'unit' => 'm/s', 'step' => 0.1, 'min' => 0, 'max' => 120, 'dec' => 1, 'ph' => '0.0'],
                ['field' => 'wind_speed_ff_maks', 'label' => 'Kecepatan Maks / Gust', 'unit' => 'm/s', 'step' => 0.1, 'min' => 0, 'max' => 150, 'dec' => 1, 'ph' => '0.0'],
            ] as $item)
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">{{ $item['label'] }}</label>
                        <span class="rounded-md bg-teal-500/15 border border-teal-500/20 px-1.5 py-0.5 font-mono text-[10px] font-bold text-teal-700 dark:text-teal-300">{{ $item['unit'] }}</span>
                    </div>
                    <div class="flex items-center rounded-xl border border-teal-200/80 dark:border-slate-700/80 bg-teal-50/40 dark:bg-slate-800/75 p-1 hover:border-teal-400 dark:hover:border-teal-500/70 hover:bg-white dark:hover:bg-slate-800 focus-within:border-teal-500 focus-within:ring-2 focus-within:ring-teal-500/20 focus-within:bg-white dark:focus-within:bg-slate-900 transition-all duration-150">
                        <button type="button" @click="stepField('{{ $item['field'] }}', -1, {{ $item['step'] }}, {{ $item['min'] }}, {{ $item['max'] }}, {{ $item['dec'] }})"
                                class="w-7 h-7 rounded-lg bg-teal-500/15 hover:bg-teal-500 hover:text-white hover:shadow-sm hover:shadow-teal-500/30 hover:scale-105 active:scale-95 text-teal-700 dark:text-teal-300 font-bold text-sm flex items-center justify-center transition-all duration-150 cursor-pointer shrink-0">−</button>
                        <input type="number" step="{{ $item['step'] === 10 ? '1' : '0.01' }}" name="{{ $item['field'] }}" placeholder="{{ $item['ph'] }}"
                               x-model="f.{{ $item['field'] }}"
                               class="w-full min-w-0 bg-transparent px-2 py-1 text-center text-xs font-mono font-semibold text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none">
                        <button type="button" @click="stepField('{{ $item['field'] }}', 1, {{ $item['step'] }}, {{ $item['min'] }}, {{ $item['max'] }}, {{ $item['dec'] }})"
                                class="w-7 h-7 rounded-lg bg-teal-500/15 hover:bg-teal-500 hover:text-white hover:shadow-sm hover:shadow-teal-500/30 hover:scale-105 active:scale-95 text-teal-700 dark:text-teal-300 font-bold text-sm flex items-center justify-center transition-all duration-150 cursor-pointer shrink-0">+</button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Section 3 & 4: Suhu, Kelembapan, Tekanan & Hujan --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Section 3: Suhu & Kelembapan (Amber / Orange Theme) --}}
        <div class="group relative overflow-hidden rounded-2xl border border-amber-200/80 dark:border-amber-900/50 bg-gradient-to-br from-white via-white to-amber-50/50 dark:from-slate-900 dark:via-slate-900 dark:to-amber-950/20 p-5 sm:p-6 shadow-xs hover:border-amber-400 dark:hover:border-amber-500/60 hover:shadow-lg hover:shadow-amber-500/10 transition-all duration-200 space-y-5">
            <div class="h-1 w-full bg-gradient-to-r from-amber-400 to-orange-500 absolute top-0 left-0"></div>
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-100 dark:border-slate-800 pb-3.5">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 text-white font-mono text-xs font-bold flex items-center justify-center shadow-sm shadow-amber-500/30 group-hover:scale-105 transition-transform shrink-0">03</div>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">Suhu &amp; Kelembapan</h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Kalkulasi otomatis Td &amp; Tw dari TT dan RH</p>
                    </div>
                </div>
                <button type="button" @click="calcTdAndTw()"
                        class="px-3 py-1.5 rounded-xl text-[11px] font-semibold border border-emerald-500/30 bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-500 hover:text-white hover:border-emerald-500 hover:shadow-md hover:shadow-emerald-500/25 hover:-translate-y-0.5 active:scale-95 transition-all duration-150 cursor-pointer">
                    Hitung Td &amp; Tw
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach ([
                    ['field' => 'temp_drybulb_c_tttttt', 'label' => 'Suhu Udara TT', 'unit' => '°C', 'step' => 0.1, 'min' => -40, 'max' => 60, 'dec' => 1],
                    ['field' => 'relative_humidity_pc', 'label' => 'Kelembapan RH', 'unit' => '%', 'step' => 1, 'min' => 0, 'max' => 100, 'dec' => 0],
                    ['field' => 'temp_dewpoint_c_tdtdtd', 'label' => 'Titik Embun Td', 'unit' => '°C', 'step' => 0.1, 'min' => -40, 'max' => 60, 'dec' => 1],
                    ['field' => 'temp_wetbulb_c', 'label' => 'Bola Basah Tw', 'unit' => '°C', 'step' => 0.1, 'min' => -40, 'max' => 60, 'dec' => 1],
                    ['field' => 'temp_max_c_txtxtx', 'label' => 'Suhu Maks TX', 'unit' => '°C', 'step' => 0.1, 'min' => -40, 'max' => 60, 'dec' => 1],
                    ['field' => 'temp_min_c_tntntn', 'label' => 'Suhu Min TN', 'unit' => '°C', 'step' => 0.1, 'min' => -40, 'max' => 60, 'dec' => 1],
                ] as $item)
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">{{ $item['label'] }}</label>
                            <span class="rounded-md bg-amber-500/15 border border-amber-500/20 px-1.5 py-0.5 font-mono text-[10px] font-bold text-amber-700 dark:text-amber-300">{{ $item['unit'] }}</span>
                        </div>
                        <div class="flex items-center rounded-xl border border-amber-200/80 dark:border-slate-700/80 bg-amber-50/40 dark:bg-slate-800/75 p-1 hover:border-amber-400 dark:hover:border-amber-500/70 hover:bg-white dark:hover:bg-slate-800 focus-within:border-amber-500 focus-within:ring-2 focus-within:ring-amber-500/20 focus-within:bg-white dark:focus-within:bg-slate-900 transition-all duration-150">
                            <button type="button" @click="stepField('{{ $item['field'] }}', -1, {{ $item['step'] }}, {{ $item['min'] }}, {{ $item['max'] }}, {{ $item['dec'] }})"
                                    class="w-7 h-7 rounded-lg bg-amber-500/15 hover:bg-amber-500 hover:text-white hover:shadow-sm hover:shadow-amber-500/30 hover:scale-105 active:scale-95 text-amber-700 dark:text-amber-300 font-bold text-sm flex items-center justify-center transition-all duration-150 cursor-pointer shrink-0">−</button>
                            <input type="number" step="{{ $item['step'] }}" name="{{ $item['field'] }}"
                                   x-model="f.{{ $item['field'] }}" @input="calcTdAndTw(); calcQff()"
                                   class="w-full min-w-0 bg-transparent px-2 py-1 text-center text-xs font-mono font-semibold text-slate-900 dark:text-white focus:outline-none">
                            <button type="button" @click="stepField('{{ $item['field'] }}', 1, {{ $item['step'] }}, {{ $item['min'] }}, {{ $item['max'] }}, {{ $item['dec'] }})"
                                    class="w-7 h-7 rounded-lg bg-amber-500/15 hover:bg-amber-500 hover:text-white hover:shadow-sm hover:shadow-amber-500/30 hover:scale-105 active:scale-95 text-amber-700 dark:text-amber-300 font-bold text-sm flex items-center justify-center transition-all duration-150 cursor-pointer shrink-0">+</button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Section 4: Tekanan & Curah Hujan (Indigo / Purple / Cyan Theme) --}}
        <div class="group relative overflow-hidden rounded-2xl border border-indigo-200/80 dark:border-indigo-900/50 bg-gradient-to-br from-white via-white to-indigo-50/50 dark:from-slate-900 dark:via-slate-900 dark:to-indigo-950/20 p-5 sm:p-6 shadow-xs hover:border-indigo-400 dark:hover:border-indigo-500/60 hover:shadow-lg hover:shadow-indigo-500/10 transition-all duration-200 space-y-5">
            <div class="h-1 w-full bg-gradient-to-r from-indigo-500 via-purple-500 to-cyan-500 absolute top-0 left-0"></div>
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-indigo-100 dark:border-slate-800 pb-3.5">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 text-white font-mono text-xs font-bold flex items-center justify-center shadow-sm shadow-indigo-500/30 group-hover:scale-105 transition-transform shrink-0">04</div>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">Tekanan &amp; Curah Hujan</h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Tekanan stasiun, reduksi QFF &amp; curah hujan interval</p>
                    </div>
                </div>
                <button type="button" @click="calcQff()"
                        class="px-3 py-1.5 rounded-xl text-[11px] font-semibold border border-indigo-500/30 bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-500 hover:text-white hover:border-indigo-500 hover:shadow-md hover:shadow-indigo-500/25 hover:-translate-y-0.5 active:scale-95 transition-all duration-150 cursor-pointer">
                    Reduksi QFF ({{ $station['elevation'] }}m)
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">Tekanan QFE</label>
                        <span class="rounded-md bg-purple-500/15 border border-purple-500/20 px-1.5 py-0.5 font-mono text-[10px] font-bold text-purple-700 dark:text-purple-300">mb</span>
                    </div>
                    <div class="flex items-center rounded-xl border border-indigo-200/80 dark:border-slate-700/80 bg-indigo-50/40 dark:bg-slate-800/75 p-1 hover:border-indigo-400 dark:hover:border-indigo-500/70 hover:bg-white dark:hover:bg-slate-800 focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500/20 focus-within:bg-white dark:focus-within:bg-slate-900 transition-all duration-150">
                        <button type="button" @click="stepField('pressure_qfe_mb_derived', -1, 0.1, 500, 1100, 1)"
                                class="w-7 h-7 rounded-lg bg-indigo-500/15 hover:bg-indigo-500 hover:text-white hover:shadow-sm hover:shadow-indigo-500/30 hover:scale-105 active:scale-95 text-indigo-700 dark:text-indigo-300 font-bold text-sm flex items-center justify-center transition-all duration-150 cursor-pointer shrink-0">−</button>
                        <input type="number" step="0.1" name="pressure_qfe_mb_derived"
                               x-model="f.pressure_qfe_mb_derived" @input="calcQff()"
                               class="w-full min-w-0 bg-transparent px-2 py-1 text-center text-xs font-mono font-semibold text-slate-900 dark:text-white focus:outline-none">
                        <button type="button" @click="stepField('pressure_qfe_mb_derived', 1, 0.1, 500, 1100, 1)"
                                class="w-7 h-7 rounded-lg bg-indigo-500/15 hover:bg-indigo-500 hover:text-white hover:shadow-sm hover:shadow-indigo-500/30 hover:scale-105 active:scale-95 text-indigo-700 dark:text-indigo-300 font-bold text-sm flex items-center justify-center transition-all duration-150 cursor-pointer shrink-0">+</button>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">Tekanan QFF</label>
                        <span class="rounded-md bg-indigo-500/15 border border-indigo-500/20 px-1.5 py-0.5 font-mono text-[10px] font-bold text-indigo-700 dark:text-indigo-300">mb</span>
                    </div>
                    <div class="flex items-center rounded-xl border border-indigo-200/80 dark:border-slate-700/80 bg-indigo-50/40 dark:bg-slate-800/75 p-1 hover:border-indigo-400 dark:hover:border-indigo-500/70 hover:bg-white dark:hover:bg-slate-800 focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500/20 focus-within:bg-white dark:focus-within:bg-slate-900 transition-all duration-150">
                        <button type="button" @click="stepField('pressure_qff_mb_derived', -1