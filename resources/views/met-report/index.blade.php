@extends('layouts.app')

@section('title', 'MET REPORT Generator')

@section('content')
@php
    $initialMetState = [
        'icao'          => strtoupper($defaultIcao ?? 'WITT'),
        'report_type'   => 'MET REPORT',
        'observed_at'   => now('UTC')->format('dHi') . 'Z',
        'wind_dir'      => '000',
        'wind_speed'    => '0',
        'wind_gust'     => '',
        'visibility'    => '10000',
        'weather'       => 'NSW',
        'clouds'        => 'FEW018',
        'temperature'   => '28.0',
        'dew_point'     => '24.0',
        'qnh'           => '1010.0',
        'qfe'           => '',
        'trend'         => 'NOSIG',
        'supplementary' => '',
        'observer_name' => auth()->user()->name ?? '',
    ];
@endphp

<script>
    window.metReportPage = function (initial) {
        return {
            f: initial,
            serverValidated: false,
            serverText: '',
            copied: false,

            get isSpecial() {
                return String(this.f.report_type || '').toUpperCase() === 'SPECIAL';
            },
            get liveDraftText() {
                const type = (this.f.report_type || 'MET REPORT').toUpperCase();
                const icao = (this.f.icao || 'WITT').toUpperCase();
                const time = (this.f.observed_at || '').toUpperCase();
                const dirRaw = String(this.f.wind_dir || '000').toUpperCase();
                const spd = Number(this.f.wind_speed || 0);
                const gust = String(this.f.wind_gust || '').trim();

                let windPart = `WIND ${dirRaw === 'VRB' ? 'VRB' : dirRaw.padStart(3, '0') + 'DEG'} ${spd}KT`;
                if (spd === 0 && (dirRaw === '000' || dirRaw === '0')) {
                    windPart = 'WIND CALM';
                } else if (gust) {
                    windPart += ` MAX${gust}KT`;
                }

                const visVal = Number(this.f.visibility || 10000);
                const visPart = `VIS ${visVal >= 10000 ? '10KM' : visVal + 'M'}`;

                const wx = String(this.f.weather || '').trim().toUpperCase();
                const wxPart = wx && wx !== 'NSW' ? ` ${wx}` : '';

                const cld = String(this.f.clouds || '').trim().toUpperCase();
                const cldPart = cld ? ` CLD ${cld}` : '';

                const t = this.f.temperature !== '' ? `T${this.f.temperature}` : '';
                const dp = this.f.dew_point !== '' ? `DP${this.f.dew_point}` : '';
                const qnh = this.f.qnh !== '' ? `QNH ${this.f.qnh}HPA` : '';
                const qfe = String(this.f.qfe || '').trim() !== '' ? ` QFE ${this.f.qfe}HPA` : '';
                const trend = String(this.f.trend || '').trim().toUpperCase();
                const supp = String(this.f.supplementary || '').trim().toUpperCase();

                return [
                    `${type} ${icao} ${time}`,
                    `${windPart} ${visPart}${wxPart}${cldPart}`,
                    `${t} ${dp} ${qnh}${qfe}`.trim(),
                    [trend, supp].filter(Boolean).join(' ')
                ].filter(Boolean).join('\n');
            },
            get activePreviewText() {
                return this.serverValidated && this.serverText ? this.serverText : this.liveDraftText;
            },
            markDirty() {
                this.serverValidated = false;
            },
            setNowUtc() {
                const now = new Date();
                const dd = String(now.getUTCDate()).padStart(2, '0');
                const hh = String(now.getUTCHours()).padStart(2, '0');
                const mm = String(now.getUTCMinutes()).padStart(2, '0');
                this.f.observed_at = `${dd}${hh}${mm}Z`;
                this.markDirty();
            },
            async copyActiveText() {
                try {
                    await navigator.clipboard.writeText(this.activePreviewText);
                    this.copied = true;
                    setTimeout(() => this.copied = false, 2000);
                } catch (e) {}
            }
        };
    };
</script>

<div x-data="metReportPage(@js($initialMetState))"
     @met-validated.window="serverText = $event.detail; serverValidated = true"
     class="space-y-6 pb-10">

    {{-- Page Header Banner --}}
    <div class="relative overflow-hidden rounded-2xl border border-sky-200/80 dark:border-slate-800 bg-gradient-to-br from-white via-sky-50/50 to-indigo-50/60 dark:from-slate-900 dark:via-sky-950/25 dark:to-indigo-950/30 p-5 sm:p-6 shadow-xs">
        <div class="h-1 w-full bg-gradient-to-r from-sky-500 via-cyan-400 via-emerald-400 to-indigo-500 absolute top-0 left-0"></div>
        <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-sky-500/15 blur-3xl"></div>

        <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full font-mono text-[11px] font-semibold bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-500/25"
                          x-text="(f.icao || 'WITT').toUpperCase() + ' · ICAO ANNEX 3'">
                        {{ strtoupper($defaultIcao ?? 'WITT') }} · ICAO ANNEX 3
                    </span>
                    <span :class="isSpecial
                            ? 'bg-amber-500/15 text-amber-700 dark:text-amber-300 border-amber-500/30'
                            : 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/30'"
                          class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full font-mono text-[11px] font-semibold border">
                        <span :class="isSpecial ? 'bg-amber-500' : 'bg-emerald-500'" class="w-1.5 h-1.5 rounded-full"></span>
                        <span x-text="f.report_type">MET REPORT</span>
                    </span>
                </div>

                <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight bg-gradient-to-r from-slate-900 via-sky-900 to-indigo-900 dark:from-white dark:via-sky-200 dark:to-indigo-200 bg-clip-text text-transparent">
                    MET REPORT / SPECIAL
                </h1>
                <p class="text-xs text-slate-600 dark:text-slate-400">
                    Penyusunan berita lokal rutin/khusus aerodrome &amp; ekspor kartu gambar PNG (UTC).
                </p>
            </div>

            <button type="button" id="btnAutofill"
                    class="inline-flex items-center gap-2 self-start sm:self-auto whitespace-nowrap rounded-xl bg-gradient-to-r from-sky-500 via-cyan-600 to-indigo-600 hover:from-sky-400 hover:via-cyan-500 hover:to-indigo-500 disabled:opacity-60 px-4 py-2.5 text-xs font-semibold text-white shadow-md shadow-sky-500/25 hover:-translate-y-0.5 active:scale-95 transition-all cursor-pointer">
                <svg width="14" height="14" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <span>Autofill dari AWOS / Sinoptik</span>
            </button>
        </div>
    </div>

    {{-- Alert Status --}}
    <div id="metAlert" class="hidden rounded-2xl px-4 py-3 text-xs font-medium shadow-xs"></div>

    {{-- Clean 2-Column Workspace --}}
    <form id="metForm" action="{{ route('app.ops.met-report.generate') }}" method="POST"
          @input="markDirty()" @change="markDirty()"
          class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        @csrf
        <input type="hidden" name="output" value="image">

        {{-- LEFT: Form Input (8 Cols) --}}
        <div class="lg:col-span-8 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/95 p-6 shadow-2xs space-y-6">

            {{-- Group 1: Identitas & Waktu --}}
            <div class="space-y-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-sky-600 dark:text-sky-400">
                    Identitas &amp; Waktu Observasi
                </h2>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="icao" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Kode ICAO
                        </label>
                        <input type="text" name="icao" id="icao" x-model="f.icao"
                               @input="f.icao = $event.target.value.toUpperCase()"
                               value="{{ $defaultIcao ?? 'WITT' }}" maxlength="4" required
                               class="w-full h-10.5 rounded-xl border border-slate-200 dark:border-slate-700/90 bg-slate-50 dark:bg-slate-950 px-3.5 uppercase font-mono text-sm font-bold tracking-wider text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-950 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-hidden transition-all">
                    </div>

                    <div>
                        <label for="report_type" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Tipe Berita
                        </label>
                        <select name="report_type" id="report_type" x-model="f.report_type"
                                class="w-full h-10.5 rounded-xl border border-slate-200 dark:border-slate-700/90 bg-slate-50 dark:bg-slate-950 px-3.5 text-sm font-semibold text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-950 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-hidden transition-all cursor-pointer">
                            <option value="MET REPORT">MET REPORT</option>
                            <option value="SPECIAL">SPECIAL</option>
                        </select>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="observed_at" class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                                Waktu Observasi (UTC)
                            </label>
                            <button type="button" @click="setNowUtc()"
                                    class="text-[11px] font-semibold text-sky-600 dark:text-sky-400 hover:underline cursor-pointer">
                                Sekarang
                            </button>
                        </div>
                        <input type="text" name="observed_at" id="observed_at" x-model="f.observed_at"
                               @input="f.observed_at = $event.target.value.toUpperCase()"
                               value="{{ now('UTC')->format('dHi') }}Z" required
                               class="w-full h-10.5 rounded-xl border border-slate-200 dark:border-slate-700/90 bg-slate-50 dark:bg-slate-950 px-3.5 font-mono text-sm font-semibold text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-950 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-hidden transition-all">
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-100 dark:border-slate-800/80"></div>

            {{-- Group 2: Parameter Cuaca --}}
            <div class="space-y-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-sky-600 dark:text-sky-400">
                    Parameter Observasi Cuaca
                </h2>

                {{-- Angin & Visibilitas --}}
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    <div>
                        <label for="wind_dir" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Arah Angin (°/VRB)
                        </label>
                        <input type="text" name="wind_dir" id="wind_dir" x-model="f.wind_dir"
                               @input="f.wind_dir = $event.target.value.toUpperCase()"
                               value="000" placeholder="000 / VRB" required
                               class="w-full h-10.5 rounded-xl border border-slate-200 dark:border-slate-700/90 bg-slate-50 dark:bg-slate-950 px-3.5 font-mono text-sm font-semibold text-slate-900 dark:text-white placeholder:text-slate-400 focus:bg-white dark:focus:bg-slate-950 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-hidden transition-all">
                    </div>

                    <div>
                        <label for="wind_speed" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Kecepatan (KT)
                        </label>
                        <input type="number" step="1" min="0" name="wind_speed" id="wind_speed" x-model="f.wind_speed"
                               value="0" required
                               class="w-full h-10.5 rounded-xl border border-slate-200 dark:border-slate-700/90 bg-slate-50 dark:bg-slate-950 px-3.5 font-mono text-sm font-semibold text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-950 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-hidden transition-all">
                    </div>

                    <div>
                        <label for="wind_gust" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Gust (KT)
                        </label>
                        <input type="number" step="1" min="0" name="wind_gust" id="wind_gust" x-model="f.wind_gust"
                               placeholder="Opsional"
                               class="w-full h-10.5 rounded-xl border border-slate-200 dark:border-slate-700/90 bg-slate-50 dark:bg-slate-950 px-3.5 font-mono text-sm font-semibold text-slate-900 dark:text-white placeholder:font-sans placeholder:font-normal placeholder:text-slate-400 focus:bg-white dark:focus:bg-slate-950 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-hidden transition-all">
                    </div>

                    <div>
                        <label for="visibility" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Visibility (meter)
                        </label>
                        <input type="number" step="50" min="0" name="visibility" id="visibility" x-model="f.visibility"
                               value="10000" required
                               class="w-full h-10.5 rounded-xl border border-slate-200 dark:border-slate-700/90 bg-slate-50 dark:bg-slate-950 px-3.5 font-mono text-sm font-semibold text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-950 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-hidden transition-all">
                    </div>
                </div>

                {{-- Cuaca & Awan --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="weather" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Cuaca (Weather)
                        </label>
                        <input type="text" name="weather" id="weather" x-model="f.weather"
                               @input="f.weather = $event.target.value.toUpperCase()"
                               value="NSW" placeholder="NSW / TSRA / -RA"
                               class="w-full h-10.5 rounded-xl border border-slate-200 dark:border-slate-700/90 bg-slate-50 dark:bg-slate-950 px-3.5 font-mono text-sm font-semibold text-slate-900 dark:text-emerald-300 placeholder:text-slate-400 focus:bg-white dark:focus:bg-slate-950 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-hidden transition-all">
                    </div>

                    <div>
                        <label for="clouds" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Awan (Clouds)
                        </label>
                        <input type="text" name="clouds" id="clouds" x-model="f.clouds"
                               @input="f.clouds = $event.target.value.toUpperCase()"
                               value="FEW018" placeholder="FEW018 SCT025"
                               class="w-full h-10.5 rounded-xl border border-slate-200 dark:border-slate-700/90 bg-slate-50 dark:bg-slate-950 px-3.5 font-mono text-sm font-semibold text-slate-900 dark:text-sky-300 placeholder:text-slate-400 focus:bg-white dark:focus:bg-slate-950 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-hidden transition-all">
                    </div>
                </div>

                {{-- Suhu & Tekanan --}}
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    <div>
                        <label for="temperature" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Suhu (°C)
                        </label>
                        <input type="number" step="0.1" name="temperature" id="temperature" x-model="f.temperature"
                               value="28.0" required
                               class="w-full h-10.5 rounded-xl border border-slate-200 dark:border-slate-700/90 bg-slate-50 dark:bg-slate-950 px-3.5 font-mono text-sm font-semibold text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-950 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-hidden transition-all">
                    </div>

                    <div>
                        <label for="dew_point" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Titik Embun (°C)
                        </label>
                        <input type="number" step="0.1" name="dew_point" id="dew_point" x-model="f.dew_point"
                               value="24.0" required
                               class="w-full h-10.5 rounded-xl border border-slate-200 dark:border-slate-700/90 bg-slate-50 dark:bg-slate-950 px-3.5 font-mono text-sm font-semibold text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-950 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-hidden transition-all">
                    </div>

                    <div>
                        <label for="qnh" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            QNH (hPa)
                        </label>
                        <input type="number" step="0.1" name="qnh" id="qnh" x-model="f.qnh"
                               value="1010.0" required
                               class="w-full h-10.5 rounded-xl border border-slate-200 dark:border-slate-700/90 bg-slate-50 dark:bg-slate-950 px-3.5 font-mono text-sm font-semibold text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-950 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-hidden transition-all">
                    </div>

                    <div>
                        <label for="qfe" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            QFE (hPa)
                        </label>
                        <input type="number" step="0.1" name="qfe" id="qfe" x-model="f.qfe"
                               placeholder="Opsional"
                               class="w-full h-10.5 rounded-xl border border-slate-200 dark:border-slate-700/90 bg-slate-50 dark:bg-slate-950 px-3.5 font-mono text-sm font-semibold text-slate-900 dark:text-white placeholder:font-sans placeholder:font-normal placeholder:text-slate-400 focus:bg-white dark:focus:bg-slate-950 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-hidden transition-all">
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-100 dark:border-slate-800/80"></div>

            {{-- Group 3: Trend & Petugas --}}
            <div class="space-y-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-sky-600 dark:text-sky-400">
                    Trend &amp; Petugas Observer
                </h2>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="trend" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Trend
                        </label>
                        <input type="text" name="trend" id="trend" x-model="f.trend"
                               @input="f.trend = $event.target.value.toUpperCase()"
                               value="NOSIG" placeholder="NOSIG / BECMG / TEMPO"
                               class="w-full h-10.5 rounded-xl border border-slate-200 dark:border-slate-700/90 bg-slate-50 dark:bg-slate-950 px-3.5 font-mono text-sm font-semibold text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-950 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-hidden transition-all">
                    </div>

                    <div>
                        <label for="supplementary" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Supplementary Info
                        </label>
                        <input type="text" name="supplementary" id="supplementary" x-model="f.supplementary"
                               placeholder="Opsional"
                               class="w-full h-10.5 rounded-xl border border-slate-200 dark:border-slate-700/90 bg-slate-50 dark:bg-slate-950 px-3.5 text-sm text-slate-900 dark:text-white placeholder:text-slate-400 focus:bg-white dark:focus:bg-slate-950 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-hidden transition-all">
                    </div>

                    <div>
                        <label for="observer_name" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Nama Observer
                        </label>
                        <input type="text" name="observer_name" id="observer_name" x-model="f.observer_name"
                               value="{{ auth()->user()->name ?? '' }}"
                               class="w-full h-10.5 rounded-xl border border-slate-200 dark:border-slate-700/90 bg-slate-50 dark:bg-slate-950 px-3.5 text-sm font-medium text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-950 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-hidden transition-all">
                    </div>
                </div>
            </div>
        </div>

        {{-- RIGHT: Single Unified Preview & Export Card (4 Cols) --}}
        <aside class="lg:col-span-4 lg:sticky lg:top-20 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/95 p-5 shadow-2xs space-y-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                    Preview Berita
                </span>
                <span :class="serverValidated
                        ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/30'
                        : 'bg-sky-500/15 text-sky-700 dark:text-sky-300 border-sky-500/25'"
                      class="px-2.5 py-0.5 rounded-full font-mono text-[10px] font-bold border"
                      x-text="serverValidated ? 'TERVALIDASI' : 'DRAFT LIVE'">
                    DRAFT LIVE
                </span>
            </div>

            {{-- Single Clean Terminal Preview --}}
            <div class="rounded-xl bg-slate-950 border border-slate-800 p-4 space-y-3">
                <pre id="previewText"
                     :class="serverValidated ? 'text-emerald-300' : 'text-sky-300'"
                     class="font-mono text-xs leading-relaxed whitespace-pre-wrap break-words m-0 min-h-[104px]"
                     x-text="activePreviewText"></pre>

                <div class="pt-2.5 border-t border-slate-800/80 flex items-center justify-between text-[11px]">
                    <span class="font-mono text-slate-500" x-text="(f.icao || 'WITT').toUpperCase() + ' · ' + (f.observed_at || '')"></span>
                    <button type="button" id="btnCopy" @click="copyActiveText()"
                            class="font-semibold text-sky-400 hover:text-sky-300 transition cursor-pointer"
                            x-text="copied ? '✓ Tersalin' : 'Salin Teks'">
                    </button>
                </div>
            </div>

            {{-- Primary & Secondary Actions --}}
            <div class="space-y-2.5">
                <button type="submit"
                        class="w-full h-11 px-4 rounded-xl bg-gradient-to-r from-sky-500 via-cyan-600 to-indigo-600 hover:from-sky-400 hover:via-cyan-500 hover:to-indigo-500 text-white text-xs font-bold inline-flex items-center justify-center gap-2 shadow-md shadow-sky-500/25 hover:-translate-y-0.5 active:scale-95 transition-all cursor-pointer">
                    <svg width="15" height="15" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    <span>Download Kartu PNG</span>
                </button>

                <button type="button" id="btnPreview"
                        class="w-full h-10 px-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 hover:border-emerald-400 hover:bg-emerald-500/10 text-slate-700 dark:text-slate-200 hover:text-emerald-600 dark:hover:text-emerald-300 text-xs font-semibold inline-flex items-center justify-center gap-2 transition-all cursor-pointer">
                    <svg width="14" height="14" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Generate &amp; Validasi Teks</span>
                </button>
            </div>
        </aside>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
    const alertEl = document.getElementById('metAlert');
    const btnAutofill = document.getElementById('btnAutofill');
    const btnPreview = document.getElementById('btnPreview');

    function showAlert(msg, type = 'info') {
        const themes = {
            error: {
                cls: 'flex items-center gap-2.5 rounded-2xl border border-rose-500/40 bg-rose-500/10 px-4 py-3 text-xs font-medium text-rose-800 dark:text-rose-200',
                badge: 'bg-rose-500',
                icon: '!'
            },
            success: {
                cls: 'flex items-center gap-2.5 rounded-2xl border border-emerald-500/40 bg-emerald-500/10 px-4 py-3 text-xs font-medium text-emerald-800 dark:text-emerald-200',
                badge: 'bg-emerald-500',
                icon: '✓'
            },
            info: {
                cls: 'flex items-center gap-2.5 rounded-2xl border border-sky-500/40 bg-sky-500/10 px-4 py-3 text-xs font-medium text-sky-800 dark:text-sky-200',
                badge: 'bg-sky-500',
                icon: 'i'
            }
        };
        const t = themes[type] || themes.info;
        alertEl.className = t.cls;
        alertEl.innerHTML = `<span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full ${t.badge} text-white text-[11px] font-bold">${t.icon}</span><span>${msg}</span>`;
        alertEl.classList.remove('hidden');
    }

    // 1. Autofill dari AWOS/Sinoptik
    btnAutofill.addEventListener('click', async () => {
        const icao = document.getElementById('icao').value.trim().toUpperCase() || 'WITT';
        btnAutofill.disabled = true;
        showAlert(`Mengambil data observasi terbaru untuk ${icao}...`, 'info');
        try {
            const res = await fetch(`{{ route('app.ops.met-report.autofill') }}?icao=${encodeURIComponent(icao)}`, {
                headers: { 'Accept': 'application/json' }
            });
            const json = await res.json();
            if (!res.ok || json.success === false || json.status === 'error') {
                throw new Error(json.message || 'Gagal mengambil data autofill.');
            }

            const d = json?.data ?? json ?? {};
            ['icao', 'report_type', 'observed_at', 'wind_dir', 'wind_speed', 'wind_gust', 'visibility', 'weather', 'clouds', 'temperature', 'dew_point', 'qnh', 'qfe', 'trend', 'supplementary']
                .forEach(key => {
                    const el = document.getElementById(key);
                    if (el && d[key] !== undefined && d[key] !== null) {
                        el.value = d[key];
                        el.dispatchEvent(new Event('input', { bubbles: true }));
                        el.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });

            const sourceLabel = d.source ? String(d.source).toUpperCase() : 'AWOS / SINOPTIK';
            showAlert(`Data berhasil diisi dari sumber: ${sourceLabel}.`, 'success');
        } catch (err) {
            showAlert(err.message, 'error');
        } finally {
            btnAutofill.disabled = false;
        }
    });

    // 2. Generate & Validasi Teks Server
    btnPreview.addEventListener('click', async () => {
        const form = document.getElementById('metForm');
        const formData = new FormData(form);
        formData.set('output', 'json');

        btnPreview.disabled = true;
        try {
            const res = await fetch('{{ route('app.ops.met-report.generate') }}', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: formData
            });
            const json = await res.json();
            if (!res.ok || json.success === false || json.status === 'error') {
                throw new Error(json.message || 'Periksa kembali input form.');
            }

            const d = json?.data ?? json ?? {};
            const formatted = d.formatted_text || '';
            window.dispatchEvent(new CustomEvent('met-validated', { detail: formatted }));
            showAlert('Teks berita berhasil divalidasi server.', 'success');
        } catch (err) {
            showAlert(err.message, 'error');
        } finally {
            btnPreview.disabled = false;
        }
    });
});
</script>
@endsection