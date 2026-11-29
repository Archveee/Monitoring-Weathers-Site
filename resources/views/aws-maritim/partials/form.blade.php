@php
    $utcValue = old(
        'waktu',
        $maritim->waktu?->copy()->timezone('UTC')->format('Y-m-d\TH:i') ?? now('UTC')->format('Y-m-d\TH:i')
    );

    $initialMaritimState = [
        'idaws' => (string) old('idaws', $maritim->idaws ?? $station['default_idaws']),
        'waktu' => $utcValue,
        'winddir' => (string) old('winddir', $maritim->winddir ?? ''),
        'windspeed' => (string) old('windspeed', $maritim->windspeed ?? ''),
        'temp' => (string) old('temp', $maritim->temp ?? ''),
        'rh' => (string) old('rh', $maritim->rh ?? ''),
        'pressure' => (string) old('pressure', $maritim->pressure ?? ''),
        'rain' => (string) old('rain', $maritim->rain ?? ''),
        'solrad' => (string) old('solrad', $maritim->solrad ?? ''),
        'netrad' => (string) old('netrad', $maritim->netrad ?? ''),
        'watertemp' => (string) old('watertemp', $maritim->watertemp ?? ''),
        'waterlevel' => (string) old('waterlevel', $maritim->waterlevel ?? ''),
        'ta_min' => (string) old('ta_min', $maritim->ta_min ?? ''),
        'ta_max' => (string) old('ta_max', $maritim->ta_max ?? ''),
        'pancilevel' => (string) old('pancilevel', $maritim->pancilevel ?? ''),
        'pancitemp' => (string) old('pancitemp', $maritim->pancitemp ?? ''),
    ];

    $inputClass = 'w-full rounded-xl border border-cyan-200/80 dark:border-slate-700/80 bg-cyan-50/40 dark:bg-slate-800/75 px-3.5 py-2.5 text-xs font-mono text-slate-900 dark:text-white placeholder:text-slate-400 hover:border-cyan-400 dark:hover:border-cyan-500/70 hover:bg-white dark:hover:bg-slate-800 focus:bg-white dark:focus:bg-slate-900 focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 focus:outline-none transition-all duration-150';
    $labelClass = 'block text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5';
@endphp

<script>
    window.awsMaritimFormPage = function (initial) {
        return {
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
            },
            get windKtDisplay() {
                const ms = parseFloat(this.f.windspeed);
                return isNaN(ms) ? '—' : (ms * 1.943844).toFixed(1) + ' kt';
            },
            get dewPointDisplay() {
                const tt = parseFloat(this.f.temp);
                const rh = parseFloat(this.f.rh);
                if (isNaN(tt) || isNaN(rh) || rh <= 0 || rh > 100) return '—';
                const gamma = Math.log(rh / 100.0) + ((17.62 * tt) / (243.12 + tt));
                return ((243.12 * gamma) / (17.62 - gamma)).toFixed(1) + ' °C';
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

<div x-data="awsMaritimFormPage(@js($initialMaritimState))" class="space-y-6">

    {{-- Section 1: Waktu & Identitas Stasiun Maritim (Sky / Cyan Theme) --}}
    <div class="group relative overflow-hidden rounded-2xl border border-cyan-200/80 dark:border-cyan-900/50 bg-gradient-to-br from-white via-white to-cyan-50/50 dark:from-slate-900 dark:via-slate-900 dark:to-cyan-950/20 p-5 sm:p-6 shadow-xs hover:border-cyan-400 dark:hover:border-cyan-500/60 hover:shadow-lg hover:shadow-cyan-500/10 transition-all duration-200 space-y-5">
        <div class="h-1 w-full bg-gradient-to-r from-cyan-400 to-sky-600 absolute top-0 left-0"></div>
        <div class="flex items-center gap-3 border-b border-cyan-100 dark:border-slate-800 pb-3.5">
            <div class="w-9 h-9 rounded-2xl bg-gradient-to-br from-cyan-500 to-sky-600 text-white font-mono text-xs font-bold flex items-center justify-center shadow-sm shadow-cyan-500/30 group-hover:scale-105 transition-transform shrink-0">01</div>
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Waktu Pengamatan (UTC) &amp; Identitas Stasiun AWS Maritim</h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Stem waktu observasi UTC serta kode stasiun telemetri maritim (IDAWS)</p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="{{ $labelClass }}">Waktu Observasi (UTC) <span class="text-rose-500">*</span></label>
                <input type="datetime-local" name="waktu" step="60" x-model="f.waktu" required
                       class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">ID Stasiun (IDAWS) <span class="text-rose-500">*</span></label>
                <input type="text" name="idaws" x-model="f.idaws" required
                       class="{{ $inputClass }}">
            </div>
        </div>
    </div>

    {{-- Section 2 & 3: Meteorologi Permukaan & Suhu --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Section 2: Angin Laut, Tekanan & Hujan (Teal / Indigo Theme) --}}
        <div class="group relative overflow-hidden rounded-2xl border border-teal-200/80 dark:border-teal-900/50 bg-gradient-to-br from-white via-white to-teal-50/50 dark:from-slate-900 dark:via-slate-900 dark:to-teal-950/20 p-5 sm:p-6 shadow-xs hover:border-teal-400 dark:hover:border-teal-500/60 hover:shadow-lg hover:shadow-teal-500/10 transition-all duration-200 space-y-5">
            <div class="h-1 w-full bg-gradient-to-r from-teal-400 via-emerald-500 to-indigo-500 absolute top-0 left-0"></div>
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-teal-100 dark:border-slate-800 pb-3.5">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-2xl bg-gradient-to-br from-teal-400 to-emerald-600 text-white font-mono text-xs font-bold flex items-center justify-center shadow-sm shadow-teal-500/30 group-hover:scale-105 transition-transform shrink-0">02</div>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">Angin Laut, Tekanan &amp; Hujan</h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Konversi knot otomatis dari kecepatan angin (m/s)</p>
                    </div>
                </div>
                <span class="rounded-lg bg-teal-500/15 border border-teal-500/30 px-2.5 py-1 text-[11px] font-mono text-teal-700 dark:text-teal-300 hover:bg-teal-500/25 transition-colors">
                    Konversi: <strong x-text="windKtDisplay"></strong>
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach ([
                    ['field' => 'winddir', 'label' => 'Arah Angin', 'unit' => 'deg', 'htmlStep' => '1', 'step' => 10, 'min' => 0, 'max' => 360, 'dec' => 0, 'accent' => 'teal'],
                    ['field' => 'windspeed', 'label' => 'Kecepatan Angin', 'unit' => 'm/s', 'htmlStep' => '0.1', 'step' => 0.1, 'min' => 0, 'max' => 150, 'dec' => 1, 'accent' => 'teal'],
                    ['field' => 'pressure', 'label' => 'Tekanan Udara', 'unit' => 'hPa', 'htmlStep' => '0.1', 'step' => 0.1, 'min' => 850, 'max' => 1060, 'dec' => 1, 'accent' => 'indigo'],
                    ['field' => 'rain', 'label' => 'Curah Hujan', 'unit' => 'mm', 'htmlStep' => '0.1', 'step' => 0.1, 'min' => 0, 'max' => 9999, 'dec' => 1, 'accent' => 'cyan'],
                ] as $item)
                    @php
                        $c = $item['accent'];
                    @endphp
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">{{ $item['label'] }}</label>
                            <span class="rounded-md bg-{{ $c }}-500/15 border border-{{ $c }}-500/20 px-1.5 py-0.5 font-mono text-[10px] font-bold text-{{ $c }}-700 dark:text-{{ $c }}-300">{{ $item['unit'] }}</span>
                        </div>
                        <div class="flex items-center rounded-xl border border-{{ $c }}-200/80 dark:border-slate-700/80 bg-{{ $c }}-50/40 dark:bg-slate-800/75 p-1 hover:border-{{ $c }}-400 dark:hover:border-{{ $c }}-500/70 hover:bg-white dark:hover:bg-slate-800 focus-within:border-{{ $c }}-500 focus-within:ring-2 focus-within:ring-{{ $c }}-500/20 focus-within:bg-white dark:focus-within:bg-slate-900 transition-all duration-150">
                            <button type="button" @click="stepField('{{ $item['field'] }}', -1, {{ $item['step'] }}, {{ $item['min'] }}, {{ $item['max'] }}, {{ $item['dec'] }})"
                                    class="w-7 h-7 rounded-lg bg-{{ $c }}-500/15 hover:bg-{{ $c }}-500 hover:text-white hover:shadow-sm hover:shadow-{{ $c }}-500/30 hover:scale-105 active:scale-95 text-{{ $c }}-700 dark:text-{{ $c }}-300 font-bold text-sm flex items-center justify-center transition-all duration-150 cursor-pointer shrink-0">−</button>
                            <input type="number" step="{{ $item['htmlStep'] }}" name="{{ $item['field'] }}" min="{{ $item['min'] }}" max="{{ $item['max'] }}"
                                   x-model="f.{{ $item['field'] }}"
                                   class="w-full min-w-0 bg-transparent px-2 py-1 text-center text-xs font-mono font-semibold text-slate-900 dark:text-white focus:outline-none">
                            <button type="button" @click="stepField('{{ $item['field'] }}', 1, {{ $item['step'] }}, {{ $item['min'] }}, {{ $item['max'] }}, {{ $item['dec'] }})"
                                    class="w-7 h-7 rounded-lg bg-{{ $c }}-500/15 hover:bg-{{ $c }}-500 hover:text-white hover:shadow-sm hover:shadow-{{ $c }}-500/30 hover:scale-105 active:scale-95 text-{{ $c }}-700 dark:text-{{ $c }}-300 font-bold text-sm flex items-center justify-center transition-all duration-150 cursor-pointer shrink-0">+</button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Section 3: Suhu Udara, RH & Ekstrem (Amber / Orange Theme) --}}
        <div class="group relative overflow-hidden rounded-2xl border border-amber-200/80 dark:border-amber-900/50 bg-gradient-to-br from-white via-white to-amber-50/50 dark:from-slate-900 dark:via-slate-900 dark:to-amber-950/20 p-5 sm:p-6 shadow-xs hover:border-amber-400 dark:hover:border-amber-500/60 hover:shadow-lg hover:shadow-amber-500/10 transition-all duration-200 space-y-5">
            <div class="h-1 w-full bg-gradient-to-r from-amber-400 to-orange-500 absolute top-0 left-0"></div>
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-100 dark:border-slate-800 pb-3.5">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 text-white font-mono text-xs font-bold flex items-center justify-center shadow-sm shadow-amber-500/30 group-hover:scale-105 transition-transform shrink-0">03</div>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">Suhu Udara, RH &amp; Ekstrem</h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Titik embun diestimasi otomatis dari suhu dan RH</p>
                    </div>
                </div>
                <span class="rounded-lg bg-emerald-500/15 border border-emerald-500/30 px-2.5 py-1 text-[11px] font-mono text-emerald-700 dark:text-emerald-300 hover:bg-emerald-500/25 transition-colors">
                    Td Estimasi: <strong x-text="dewPointDisplay"></strong>
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach ([
                    ['field' => 'temp', 'label' => 'Suhu Udara', 'unit' => '°C', 'step' => 0.1, 'min' => -40, 'max' => 60, 'dec' => 1, 'accent' => 'amber'],
                    ['field' => 'rh', 'label' => 'Kelembapan RH', 'unit' => '%', 'step' => 1, 'min' => 0, 'max' => 100, 'dec' => 1, 'accent' => 'emerald'],
                    ['field' => 'ta_min', 'label' => 'Suhu Minimum Ta Min', 'unit' => '°C', 'step' => 0.1, 'min' => -40, 'max' => 60, 'dec' => 1, 'accent' => 'sky'],
                    ['field' => 'ta_max', 'label' => 'Suhu Maksimum Ta Max', 'unit' => '°C', 'step' => 0.1, 'min' => -40, 'max' => 60, 'dec' => 1, 'accent' => 'orange'],
                ] as $item)
                    @php
                        $c = $item['accent'];
                    @endphp
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">{{ $item['label'] }}</label>
                            <span class="rounded-md bg-{{ $c }}-500/15 border border-{{ $c }}-500/20 px-1.5 py-0.5 font-mono text-[10px] font-bold text-{{ $c }}-700 dark:text-{{ $c }}-300">{{ $item['unit'] }}</span>
                        </div>
                        <div class="flex items-center rounded-xl border border-{{ $c }}-200/80 dark:border-slate-700/80 bg-{{ $c }}-50/40 dark:bg-slate-800/75 p-1 hover:border-{{ $c }}-400 dark:hover:border-{{ $c }}-500/70 hover:bg-white dark:hover:bg-slate-800 focus-within:border-{{ $c }}-500 focus-within:ring-2 focus-within:ring-{{ $c }}-500/20 focus-within:bg-white dark:focus-within:bg-slate-900 transition-all duration-150">
                            <button type="button" @click="stepField('{{ $item['field'] }}', -1, {{ $item['step'] }}, {{ $item['min'] }}, {{ $item['max'] }}, {{ $item['dec'] }})"
                                    class="w-7 h-7 rounded-lg bg-{{ $c }}-500/15 hover:bg-{{ $c }}-500 hover:text-white hover:shadow-sm hover:shadow-{{ $c }}-500/30 hover:scale-105 active:scale-95 text-{{ $c }}-700 dark:text-{{ $c }}-300 font-bold text-sm flex items-center justify-center transition-all duration-150 cursor-pointer shrink-0">−</button>
                            <input type="number" step="0.1" name="{{ $item['field'] }}" min="{{ $item['min'] }}" max="{{ $item['max'] }}"
                                   x-model="f.{{ $item['field'] }}"
                                   class="w-full min-w-0 bg-transparent px-2 py-1 text-center text-xs font-mono font-semibold text-slate-900 dark:text-white focus:outline-none">
                            <button type="button" @click="stepField('{{ $item['field'] }}', 1, {{ $item['step'] }}, {{ $item['min'] }}, {{ $item['max'] }}, {{ $item['dec'] }})"
                                    class="w-7 h-7 rounded-lg bg-{{ $c }}-500/15 hover:bg-{{ $c }}-500 hover:text-white hover:shadow-sm hover:shadow-{{ $c }}-500/30 hover:scale-105 active:scale-95 text-{{ $c }}-700 dark:text-{{ $c }}-300 font-bold text-sm flex items-center justify-center transition-all duration-150 cursor-pointer shrink-0">+</button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Section 4: Sensor Laut, Radiasi & Penguapan (Cyan / Yellow / Teal Theme) --}}
    <div class="group relative overflow-hidden rounded-2xl border border-cyan-200/80 dark:border-cyan-900/50 bg-gradient-to-br from-white via-white to-cyan-50/50 dark:from-slate-900 dark:via-slate-900 dark:to-cyan-950/20 p-5 sm:p-6 shadow-xs hover:border-cyan-400 dark:hover:border-cyan-500/60 hover:shadow-lg hover:shadow-cyan-500/10 transition-all duration-200 space-y-5">
        <div class="h-1 w-full bg-gradient-to-r from-cyan-400 via-indigo-500 to-yellow-400 absolute top-0 left-0"></div>
        <div class="flex items-center gap-3 border-b border-cyan-100 dark:border-slate-800 pb-3.5">
            <div class="w-9 h-9 rounded-2xl bg-gradient-to-br from-cyan-500 to-indigo-600 text-white font-mono text-xs font-bold flex items-center justify-center shadow-sm shadow-cyan-500/30 group-hover:scale-105 transition-transform shrink-0">04</div>
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Sensor Perairan, Radiasi &amp; Panci Penguapan</h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Suhu air laut, tinggi muka air pasang surut, radiasi matahari, dan evaporimeter</p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ([
                ['field' => 'watertemp', 'label' => 'Suhu Air Laut', 'unit' => '°C', 'htmlStep' => '0.1', 'step' => 0.1, 'min' => -5, 'max' => 50, 'dec' => 1, 'accent' => 'cyan'],
                ['field' => 'waterlevel', 'label' => 'Tinggi Muka Air (WL)', 'unit' => 'm', 'htmlStep' => '0.01', 'step' => 0.05, 'min' => -20, 'max' => 30, 'dec' => 2, 'accent' => 'indigo'],
                ['field' => 'solrad', 'label' => 'Radiasi Matahari', 'unit' => 'W/m²', 'htmlStep' => '0.1', 'step' => 10, 'min' => 0, 'max' => 2000, 'dec' => 1, 'accent' => 'yellow'],
                ['field' => 'netrad', 'label' => 'Radiasi Netto', 'unit' => 'W/m²', 'htmlStep' => '0.1', 'step' => 10, 'min' => -500, 'max' => 2000, 'dec' => 1, 'accent' => 'emerald'],
                ['field' => 'pancilevel', 'label' => 'Panci Level', 'unit' => 'mm', 'htmlStep' => '0.1', 'step' => 0.1, 'min' => 0, 'max' => 500, 'dec' => 1, 'accent' => 'teal'],
                ['field' => 'pancitemp', 'label' => 'Panci Temp', 'unit' => '°C', 'htmlStep' => '0.1', 'step' => 0.1, 'min' => -10, 'max' => 60, 'dec' => 1, 'accent' => 'amber'],
            ] as $item)
                @php
                    $c = $item['accent'];
                @endphp
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">{{ $item['label'] }}</label>
                        <span class="rounded-md bg-{{ $c }}-500/15 border border-{{ $c }}-500/20 px-1.5 py-0.5 font-mono text-[10px] font-bold text-{{ $c }}-700 dark:text-{{ $c }}-300">{{ $item['unit'] }}</span>
                    </div>
                    <div class="flex items-center rounded-xl border border-{{ $c }}-200/80 dark:border-slate-700/80 bg-{{ $c }}-50/40 dark:bg-slate-800/75 p-1 hover:border-{{ $c }}-400 dark:hover:border-{{ $c }}-500/70 hover:bg-white dark:hover:bg-slate-800 focus-within:border-{{ $c }}-500 focus-within:ring-2 focus-within:ring-{{ $c }}-500/20 focus-within:bg-white dark:focus-within:bg-slate-900 transition-all duration-150">
                        <button type="button" @click="stepField('{{ $item['field'] }}', -1, {{ $item['step'] }}, {{ $item['min'] }}, {{ $item['max'] }}, {{ $item['dec'] }})"
                                class="w-7 h-7 rounded-lg bg-{{ $c }}-500/15 hover:bg-{{ $c }}-500 hover:text-white hover:shadow-sm hover:shadow-{{ $c }}-500/30 hover:scale-105 active:scale-95 text-{{ $c }}-700 dark:text-{{ $c }}-300 font-bold text-sm flex items-center justify-center transition-all duration-150 cursor-pointer shrink-0">−</button>
                        <input type="number" step="{{ $item['htmlStep'] }}" name="{{ $item['field'] }}" min="{{ $item['min'] }}" max="{{ $item['max'] }}"
                               x-model="f.{{ $item['field'] }}"
                               class="w-full min-w-0 bg-transparent px-2 py-1 text-center text-xs font-mono font-semibold text-slate-900 dark:text-white focus:outline-none">
                        <button type="button" @click="stepField('{{ $item['field'] }}', 1, {{ $item['step'] }}, {{ $item['min'] }}, {{ $item['max'] }}, {{ $item['dec'] }})"
                                class="w-7 h-7 rounded-lg bg-{{ $c }}-500/15 hover:bg-{{ $c }}-500 hover:text-white hover:shadow-sm hover:shadow-{{ $c }}-500/30 hover:scale-105 active:scale-95 text-{{ $c }}-700 dark:text-{{ $c }}-300 font-bold text-sm flex items-center justify-center transition-all duration-150 cursor-pointer shrink-0">+</button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Action Bar --}}
    <div class="rounded-2xl border border-cyan-200/80 dark:border-slate-800 bg-gradient-to-r from-white via-cyan-50/40 to-sky-50/50 dark:from-slate-900 dark:via-slate-900 dark:to-cyan-950/30 px-5 py-4 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <span class="text-[11px] text-slate-600 dark:text-slate-400">
            Pastikan seluruh nilai sensor terisi sesuai standar AWS Maritim (<span class="font-mono text-teal-600 dark:text-teal-400 font-semibold">m/s</span>, <span class="font-mono text-indigo-600 dark:text-indigo-400 font-semibold">hPa</span>, <span class="font-mono text-amber-600 dark:text-amber-400 font-semibold">°C</span>, <span class="font-mono text-cyan-600 dark:text-cyan-400 font-semibold">m</span>).
        </span>
        <div class="flex items-center justify-end gap-2.5">
            <a href="{{ route('app.weather.aws-maritim') }}"
               class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-5 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-rose-50 dark:hover:bg-rose-950/40 hover:text-rose-600 dark:hover:text-rose-300 hover:border-rose-300 dark:hover:border-rose-800 hover:-translate-y-0.5 active:scale-95 transition-all duration-150">
                Batal
            </a>
            <button type="submit"
                    class="group inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-cyan-500 via-sky-600 to-teal-600 hover:from-cyan-400 hover:via-sky-500 hover:to-teal-500 px-6 py-2.5 text-xs font-semibold text-white shadow-md shadow-cyan-500/30 hover:shadow-lg hover:shadow-sky-500/35 hover:-translate-y-0.5 active:scale-95 transition-all duration-200 cursor-pointer">
                <span class="transition-transform duration-200 group-hover:scale-125">✓</span>
                <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Data AWS Maritim' }}</span>
            </button>
        </div>
    </div>
</div>
{{-- END OF AWS MARITIM FORM --}}