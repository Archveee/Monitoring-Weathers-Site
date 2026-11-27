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
@endphp

<script>
    window.awsMaritimFormPage = function (initial) {
        return {
            f: initial,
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
    <div class="mb-5 rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 text-xs text-rose-700 dark:text-rose-300 space-y-1">
        <div class="font-bold">Periksa kembali isian berikut:</div>
        <ul class="list-disc list-inside space-y-0.5">
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div x-data="awsMaritimFormPage(@js($initialMaritimState))" class="space-y-6">

    {{-- Section 1: Waktu & Identitas Stasiun Maritim --}}
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 space-y-4">
        <h2 class="text-sm font-bold text-slate-900 dark:text-white border-b border-slate-100 dark:border-slate-800 pb-2.5">
            1. Waktu Pengamatan (UTC) &amp; Identitas Stasiun AWS Maritim
        </h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Waktu Observasi (UTC) <span class="text-rose-500">*</span></label>
                <input type="datetime-local" name="waktu" step="60" x-model="f.waktu" required
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">ID Stasiun (IDAWS) <span class="text-rose-500">*</span></label>
                <input type="text" name="idaws" x-model="f.idaws" required
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
            </div>
        </div>
    </div>

    {{-- Section 2 & 3: Meteorologi Permukaan & Suhu --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2.5">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">2. Angin Laut, Tekanan &amp; Hujan</h2>
                <span class="text-[11px] font-mono text-sky-600 dark:text-sky-400">
                    Konversi: <strong x-text="windKtDisplay"></strong>
                </span>
            </div>
            <div class="grid grid-cols-2 gap-3.5">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Arah Angin (°)</label>
                    <input type="number" step="1" name="winddir" min="0" max="360" x-model="f.winddir"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Kecepatan Angin (m/s)</label>
                    <input type="number" step="0.1" name="windspeed" min="0" max="150" x-model="f.windspeed"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Tekanan Udara (hPa)</label>
                    <input type="number" step="0.1" name="pressure" min="850" max="1060" x-model="f.pressure"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Curah Hujan (mm)</label>
                    <input type="number" step="0.1" name="rain" min="0" x-model="f.rain"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2.5">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">3. Suhu Udara, RH &amp; Ekstrem</h2>
                <span class="text-[11px] font-mono text-emerald-600 dark:text-emerald-400">
                    Td Estimasi: <strong x-text="dewPointDisplay"></strong>
                </span>
            </div>
            <div class="grid grid-cols-2 gap-3.5">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Suhu Udara (°C)</label>
                    <input type="number" step="0.1" name="temp" x-model="f.temp"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Kelembapan RH (%)</label>
                    <input type="number" step="0.1" name="rh" min="0" max="100" x-model="f.rh"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Suhu Minimum Ta Min (°C)</label>
                    <input type="number" step="0.1" name="ta_min" x-model="f.ta_min"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Suhu Maksimum Ta Max (°C)</label>
                    <input type="number" step="0.1" name="ta_max" x-model="f.ta_max"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
                </div>
            </div>
        </div>
    </div>

    {{-- Section 4: Sensor Laut, Radiasi & Penguapan --}}
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 space-y-4">
        <h2 class="text-sm font-bold text-slate-900 dark:text-white border-b border-slate-100 dark:border-slate-800 pb-2.5">
            4. Sensor Perairan, Radiasi &amp; Panci Penguapan
        </h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Suhu Air Laut (°C)</label>
                <input type="number" step="0.1" name="watertemp" x-model="f.watertemp"
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Tinggi Muka Air / Water Level (m)</label>
                <input type="number" step="0.01" name="waterlevel" x-model="f.waterlevel"
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Radiasi Matahari (W/m²)</label>
                <input type="number" step="0.1" name="solrad" min="0" x-model="f.solrad"
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Radiasi Netto (W/m²)</label>
                <input type="number" step="0.1" name="netrad" x-model="f.netrad"
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Panci Level (mm)</label>
                <input type="number" step="0.1" name="pancilevel" x-model="f.pancilevel"
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Panci Temp (°C)</label>
                <input type="number" step="0.1" name="pancitemp" x-model="f.pancitemp"
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white">
            </div>
        </div>
    </div>

    <div class="flex items-center justify-end gap-2.5 pt-2">
        <a href="{{ route('app.weather.aws-maritim') }}"
           class="rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2.5 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
            Batal
        </a>
        <button type="submit"
                class="rounded-xl bg-sky-500 hover:bg-sky-400 px-6 py-2.5 text-xs font-semibold text-white shadow-sm shadow-sky-500/25 transition cursor-pointer">
            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Data AWS Maritim' }}
        </button>
    </div>
</div>