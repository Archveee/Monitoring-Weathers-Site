@php
    $utcValue = old(
        'data_timestamp',
        $sinoptik->data_timestamp?->copy()->timezone('UTC')->format('Y-m-d\TH:00') ?? now('UTC')->format('Y-m-d\TH:00')
    );

    $initialFormState = [
        'data_timestamp' => $utcValue,
        'observer_id' => (string) old('observer_id', $sinoptik->observer_id ?? ''),
        'wind_indicator_iw' => (string) old('wind_indicator_iw', $sinoptik->wind_indicator_iw ?? '4'),
        'wind_dir_deg_dd' => (string) old('wind_dir_deg_dd', $sinoptik->wind_dir_deg_dd ?? ''),
        'wind_speed_ff' => (string) old('wind_speed_ff', $sinoptik->wind_speed_ff ?? ''),
        'visibility_vv' => (string) old('visibility_vv', $sinoptik->visibility_vv ?? ''),
        'weather_indicator_ix' => (string) old('weather_indicator_ix', $sinoptik->weather_indicator_ix ?? '1'),
        'present_weather_ww' => (string) old('present_weather_ww', $sinoptik->present_weather_ww ?? ''),
        'past_weather_w1' => (string) old('past_weather_w1', $sinoptik->past_weather_w1 ?? ''),
        'past_weather_w2' => (string) old('past_weather_w2', $sinoptik->past_weather_w2 ?? ''),
        'pressure_reading_mb' => (string) old('pressure_reading_mb', $sinoptik->pressure_reading_mb ?? ''),
        'pressure_temp_c' => (string) old('pressure_temp_c', $sinoptik->pressure_temp_c ?? ''),
        'koreksi_pressure_qfe_mb_derived' => (string) old('koreksi_pressure_qfe_mb_derived', $sinoptik->koreksi_pressure_qfe_mb_derived ?? ''),
        'koreksi_pressure_qff_mb_derived' => (string) old('koreksi_pressure_qff_mb_derived', $sinoptik->koreksi_pressure_qff_mb_derived ?? ''),
        'pressure_qfe_mb_derived' => (string) old('pressure_qfe_mb_derived', $sinoptik->pressure_qfe_mb_derived ?? ''),
        'pressure_qff_mb_derived' => (string) old('pressure_qff_mb_derived', $sinoptik->pressure_qff_mb_derived ?? ''),
        'pressure_tend_3h_mb_ppp' => (string) old('pressure_tend_3h_mb_ppp', $sinoptik->pressure_tend_3h_mb_ppp ?? ''),
        'pressure_tend_24h_mb_ppp' => (string) old('pressure_tend_24h_mb_ppp', $sinoptik->pressure_tend_24h_mb_ppp ?? ''),
        'temp_drybulb_c_tttttt' => (string) old('temp_drybulb_c_tttttt', $sinoptik->temp_drybulb_c_tttttt ?? ''),
        'temp_wetbulb_c' => (string) old('temp_wetbulb_c', $sinoptik->temp_wetbulb_c ?? ''),
        'temp_dewpoint_c_tdtdtd' => (string) old('temp_dewpoint_c_tdtdtd', $sinoptik->temp_dewpoint_c_tdtdtd ?? ''),
        'relative_humidity_pc' => (string) old('relative_humidity_pc', $sinoptik->relative_humidity_pc ?? ''),
        'temp_max_c_txtxtx' => (string) old('temp_max_c_txtxtx', $sinoptik->temp_max_c_txtxtx ?? ''),
        'temp_min_c_tntntn' => (string) old('temp_min_c_tntntn', $sinoptik->temp_min_c_tntntn ?? ''),
        'rainfall_indicator_ir' => (string) old('rainfall_indicator_ir', $sinoptik->rainfall_indicator_ir ?? '3'),
        'rainfall_last_mm' => (string) old('rainfall_last_mm', $sinoptik->rainfall_last_mm ?? ''),
        'rainfall_6h_rrr' => (string) old('rainfall_6h_rrr', $sinoptik->rainfall_6h_rrr ?? ''),
        'rainfall_24h_rrrr' => (string) old('rainfall_24h_rrrr', $sinoptik->rainfall_24h_rrrr ?? ''),
        'evaporation_eq_indicator_ie' => (string) old('evaporation_eq_indicator_ie', $sinoptik->evaporation_eq_indicator_ie ?? ''),
        'evaporation_24hours_mm_eee' => (string) old('evaporation_24hours_mm_eee', $sinoptik->evaporation_24hours_mm_eee ?? ''),
        'solar_rad_24h_jcm2_f24' => (string) old('solar_rad_24h_jcm2_f24', $sinoptik->solar_rad_24h_jcm2_f24 ?? ''),
        'sunshine_h_sss' => (string) old('sunshine_h_sss', $sinoptik->sunshine_h_sss ?? ''),
        'cloud_cover_oktas_m' => (string) old('cloud_cover_oktas_m', $sinoptik->cloud_cover_oktas_m ?? ''),
        'cloud_low_cover_oktas' => (string) old('cloud_low_cover_oktas', $sinoptik->cloud_low_cover_oktas ?? ''),
        'cloud_low_type_cl' => (string) old('cloud_low_type_cl', $sinoptik->cloud_low_type_cl ?? ''),
        'cloud_med_type_cm' => (string) old('cloud_med_type_cm', $sinoptik->cloud_med_type_cm ?? ''),
        'cloud_high_type_ch' => (string) old('cloud_high_type_ch', $sinoptik->cloud_high_type_ch ?? ''),
        'cloud_vertical_vis' => (string) old('cloud_vertical_vis', $sinoptik->cloud_vertical_vis ?? ''),
        'cloud_layer_1_type_c' => (string) old('cloud_layer_1_type_c', $sinoptik->cloud_layer_1_type_c ?? ''),
        'cloud_layer_1_height_m_hshs' => (string) old('cloud_layer_1_height_m_hshs', $sinoptik->cloud_layer_1_height_m_hshs ?? ''),
        'cloud_layer_1_amt_oktas_ns' => (string) old('cloud_layer_1_amt_oktas_ns', $sinoptik->cloud_layer_1_amt_oktas_ns ?? ''),
        'cloud_layer_2_type_c' => (string) old('cloud_layer_2_type_c', $sinoptik->cloud_layer_2_type_c ?? ''),
        'cloud_layer_2_height_m_hshs' => (string) old('cloud_layer_2_height_m_hshs', $sinoptik->cloud_layer_2_height_m_hshs ?? ''),
        'cloud_layer_2_amt_oktas_ns' => (string) old('cloud_layer_2_amt_oktas_ns', $sinoptik->cloud_layer_2_amt_oktas_ns ?? ''),
        'cloud_layer_3_type_c' => (string) old('cloud_layer_3_type_c', $sinoptik->cloud_layer_3_type_c ?? ''),
        'cloud_layer_3_height_m_hshs' => (string) old('cloud_layer_3_height_m_hshs', $sinoptik->cloud_layer_3_height_m_hshs ?? ''),
        'cloud_layer_3_amt_oktas_ns' => (string) old('cloud_layer_3_amt_oktas_ns', $sinoptik->cloud_layer_3_amt_oktas_ns ?? ''),
        'cloud_layer_4_type_c' => (string) old('cloud_layer_4_type_c', $sinoptik->cloud_layer_4_type_c ?? ''),
        'cloud_layer_4_height_m_hshs' => (string) old('cloud_layer_4_height_m_hshs', $sinoptik->cloud_layer_4_height_m_hshs ?? ''),
        'cloud_layer_4_amt_oktas_ns' => (string) old('cloud_layer_4_amt_oktas_ns', $sinoptik->cloud_layer_4_amt_oktas_ns ?? ''),
        'land_cond' => (string) old('land_cond', $sinoptik->land_cond ?? ''),
        'land_note' => (string) old('land_note', $sinoptik->land_note ?? ''),
        'encoded_synop' => (string) old('encoded_synop', $sinoptik->encoded_synop ?? ''),
    ];

    $inputClass = 'w-full rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/80 dark:bg-slate-800/75 px-3 py-2.5 text-xs font-mono text-slate-900 dark:text-white placeholder:text-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition';
    $selectClass = 'w-full rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/80 dark:bg-slate-800/75 px-3 py-2.5 text-xs text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition';
    $labelClass = 'block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5';
@endphp

<script>
    window.sinoptikFormPage = function (config) {
        return {
            wmoId: config.wmoId,
            elevation: config.elevation,
            autoSynop: config.autoSynop,
            showLayers: false,
            showCloudDetails: false,
            copied: false,
            f: config.initial,
            stepField(field, delta, step = 0.1, min = -999, max = 9999, decimals = 1) {
                const current = parseFloat(this.f[field]);
                const base = isNaN(current) ? 0 : current;
                const move = delta * step;
                let next = base + move;
                if (min !== null && next < min) next = min;
                if (max !== null && next > max) next = max;
                const factor = Math.pow(10, decimals);
                next = Math.round(next * factor) / factor;
                this.f[field] = decimals > 0 ? next.toFixed(decimals) : String(Math.round(next));

                if (['temp_drybulb_c_tttttt', 'temp_wetbulb_c'].includes(field)) {
                    this.calcPsychrometric();
                } else if (field === 'pressure_qfe_mb_derived') {
                    this.calcQff();
                } else {
                    this.refreshSynop();
                }
            },
            get utcHour() {
                if (!this.f.data_timestamp || this.f.data_timestamp.length < 13) return null;
                return parseInt(this.f.data_timestamp.slice(11, 13), 10);
            },
            get isMainHour() {
                return [0, 3, 6, 9, 12, 15, 18, 21].includes(this.utcHour);
            },
            get wibDisplay() {
                if (!this.f.data_timestamp) return '-';
                const d = new Date(this.f.data_timestamp + ':00Z');
                if (isNaN(d.getTime())) return '-';
                return d.toLocaleString('id-ID', { timeZone: 'Asia/Jakarta', day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit', hour12: false }) + ' WIB';
            },
            get hourGuidance() {
                const h = this.utcHour;
                if (h === 0) return '00 UTC (Jam Utama): Wajib isi TN (Suhu Min), RRRR (Hujan 24j), EEE (Penguapan), dan SSS (Penyinaran).';
                if (h === 12) return '12 UTC (Jam Utama): Wajib isi TX (Suhu Maksimum).';
                if ([6, 18].includes(h)) return String(h).padStart(2, '0') + ' UTC (Jam Utama): Pastikan grup hujan 6-jaman (RRR) terisi bila terjadi hujan.';
                if ([3, 9, 15, 21].includes(h)) return String(h).padStart(2, '0') + ' UTC (Jam Utama 3-Jaman): Lengkapi pengamatan tekanan, suhu, angin, cuaca, dan awan.';
                return 'Jam Antara (Hourly): Pengamatan sinoptik per jam.';
            },
            copySynop() {
                if (!this.f.encoded_synop) return;
                navigator.clipboard?.writeText(this.f.encoded_synop);
                this.copied = true;
                setTimeout(() => this.copied = false, 1800);
            },
            calcPsychrometric() {
                const tt = parseFloat(this.f.temp_drybulb_c_tttttt);
                const tw = parseFloat(this.f.temp_wetbulb_c);
                if (isNaN(tt) || isNaN(tw) || tt <= -237.3 || tw <= -237.3) return;
                const esDry = 6.11 * Math.pow(10, (7.5 * tt) / (237.3 + tt));
                const esWet = 6.11 * Math.pow(10, (7.5 * tw) / (237.3 + tw));
                const e = Math.max(0.05, esWet - (0.7947 * (tt - tw)));
                const rh = Math.max(0, Math.min(100, Math.round((e / esDry) * 100)));
                const ratio = Math.log10(e / 6.11);
                const td = ((237.3 * ratio) / (7.5 - ratio)).toFixed(1);
                this.f.relative_humidity_pc = String(rh);
                this.f.temp_dewpoint_c_tdtdtd = String(td);
                this.refreshSynop();
            },
            calcQff() {
                const qfe = parseFloat(this.f.pressure_qfe_mb_derived);
                const tt = parseFloat(this.f.temp_drybulb_c_tttttt);
                if (isNaN(qfe) || isNaN(tt) || qfe <= 0 || tt <= -273.15) return;
                const factor = 1 + ((0.0065 * this.elevation) / (tt + 273.15));
                this.f.pressure_qff_mb_derived = (qfe * Math.pow(factor, 5.257)).toFixed(1);
                this.refreshSynop();
            },
            signedTenths(val) {
                const num = parseFloat(val);
                if (isNaN(num)) return null;
                const sn = num < 0 ? '1' : '0';
                const tenths = Math.min(999, Math.round(Math.abs(num) * 10));
                return sn + String(tenths).padStart(3, '0');
            },
            pressureTenths(val) {
                const num = parseFloat(val);
                if (isNaN(num)) return null;
                return String(Math.round(num * 10) % 10000).padStart(4, '0');
            },
            buildSynopPreview() {
                const ts = this.f.data_timestamp || '';
                const yy = ts.length >= 10 ? ts.slice(8, 10) : '00';
                const gg = ts.length >= 13 ? ts.slice(11, 13) : '00';
                const iw = this.f.wind_indicator_iw || '4';
                const ir = this.f.rainfall_indicator_ir || '3';
                const ix = this.f.weather_indicator_ix || '1';
                const hBase = parseInt(this.f.cloud_layer_1_height_m_hshs, 10);
                let hCode = '/';
                if (!isNaN(hBase)) {
                    if (hBase < 50) hCode = '0';
                    else if (hBase < 100) hCode = '1';
                    else if (hBase < 200) hCode = '2';
                    else if (hBase < 300) hCode = '3';
                    else if (hBase < 600) hCode = '4';
                    else if (hBase < 1000) hCode = '5';
                    else if (hBase < 1500) hCode = '6';
                    else if (hBase < 2000) hCode = '7';
                    else if (hBase < 2500) hCode = '8';
                    else hCode = '9';
                }
                const vv = this.f.visibility_vv !== '' ? String(this.f.visibility_vv).padStart(2, '0') : '//';
                const n = this.f.cloud_cover_oktas_m !== '' ? String(this.f.cloud_cover_oktas_m).slice(0, 1) : '/';
                const ffNum = parseFloat(this.f.wind_speed_ff);
                let dd = '//', ff = '//';
                if (!isNaN(ffNum)) {
                    const ffInt = Math.round(ffNum);
                    if (ffInt === 0) { dd = '00'; ff = '00'; }
                    else {
                        const ddNum = parseInt(this.f.wind_dir_deg_dd, 10);
                        if (!isNaN(ddNum)) {
                            dd = (ddNum === 990 || ddNum === 99) ? '99' : String(Math.max(1, Math.min(36, Math.round(ddNum / 10) || 36))).padStart(2, '0');
                        }
                        ff = String(Math.min(99, ffInt)).padStart(2, '0');
                    }
                }
                const sec1 = [`${ir}${ix}${hCode}${vv}`, `${n}${dd}${ff}`];
                const t1 = this.signedTenths(this.f.temp_drybulb_c_tttttt);
                if (t1) sec1.push('1' + t1);
                const t2 = this.signedTenths(this.f.temp_dewpoint_c_tdtdtd);
                if (t2) sec1.push('2' + t2);
                const p3 = this.pressureTenths(this.f.pressure_qfe_mb_derived);
                if (p3) sec1.push('3' + p3);
                const p4 = this.pressureTenths(this.f.pressure_qff_mb_derived);
                if (p4) sec1.push('4' + p4);
                const tend = parseFloat(this.f.pressure_tend_3h_mb_ppp);
                if (!isNaN(tend)) {
                    const a = tend > 0 ? '2' : (tend < 0 ? '7' : '4');
                    sec1.push(`5${a}` + String(Math.min(999, Math.round(Math.abs(tend) * 10))).padStart(3, '0'));
                }
                if (ix === '1' && this.f.present_weather_ww !== '') {
                    const ww = String(this.f.present_weather_ww).padStart(2, '0');
                    const w1 = this.f.past_weather_w1 !== '' ? this.f.past_weather_w1 : '/';
                    const w2 = this.f.past_weather_w2 !== '' ? this.f.past_weather_w2 : '/';
                    sec1.push(`7${ww}${w1}${w2}`);
                }
                if (this.f.cloud_low_cover_oktas !== '' || this.f.cloud_low_type_cl !== '' || this.f.cloud_med_type_cm !== '' || this.f.cloud_high_type_ch !== '') {
                    sec1.push(`8${this.f.cloud_low_cover_oktas || '/'}${this.f.cloud_low_type_cl || '/'}${this.f.cloud_med_type_cm || '/'}${this.f.cloud_high_type_ch || '/'}`);
                }
                const sec3 = [];
                const tx = this.signedTenths(this.f.temp_max_c_txtxtx);
                if (tx) sec3.push('1' + tx);
                const tn = this.signedTenths(this.f.temp_min_c_tntntn);
                if (tn) sec3.push('2' + tn);
                if (this.f.evaporation_24hours_mm_eee !== '') {
                    const eee = String(Math.min(999, Math.round(parseFloat(this.f.evaporation_24hours_mm_eee) * 10))).padStart(3, '0');
                    sec3.push(`5${eee}${this.f.evaporation_eq_indicator_ie || '/'}`);
                }
                if (this.f.sunshine_h_sss !== '') {
                    sec3.push('55' + String(Math.min(240, Math.round(parseFloat(this.f.sunshine_h_sss) * 10))).padStart(3, '0'));
                }
                if (this.f.rainfall_24h_rrrr !== '') {
                    const r24 = parseFloat(this.f.rainfall_24h_rrrr);
                    const rCode = r24 === 8888 ? '9999' : (r24 === 9999 || r24 <= 0 ? '0000' : String(Math.min(9998, Math.round(r24 * 10))).padStart(4, '0'));
                    sec3.push('7' + rCode);
                }
                let out = `AAXX ${yy}${gg}${iw} ${this.wmoId}\n${sec1.join(' ')}`;
                if (sec3.length > 0) out += `\n333 ${sec3.join(' ')}`;
                return out + '=';
            },
            refreshSynop() {
                if (this.autoSynop) {
                    this.f.encoded_synop = this.buildSynopPreview();
                }
            }
        };
    };
</script>

{{-- Alert Validasi --}}
@if ($errors->any())
    <div class="mb-5 rounded-2xl border border-rose-300/70 dark:border-rose-500/30 bg-rose-50 dark:bg-rose-500/10 p-4 text-xs text-rose-700 dark:text-rose-300 shadow-xs">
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

{{-- Alert Sensor Sync --}}
@if (!empty($sensorSource))
    <div class="mb-5 rounded-2xl border border-sky-300/70 dark:border-sky-500/30 bg-gradient-to-r from-sky-50 to-cyan-50 dark:from-sky-500/10 dark:to-cyan-500/10 px-4 py-3 text-xs text-sky-800 dark:text-sky-300 flex flex-wrap items-center justify-between gap-2 shadow-xs">
        <div class="flex items-center gap-2">
            <span class="h-2 w-2 rounded-full bg-sky-500 animate-pulse"></span>
            <span>Data awal terisi otomatis dari <strong>{{ $sensorSource }}</strong>. Silakan verifikasi sebelum menyimpan.</span>
        </div>
        <span class="rounded-full bg-sky-500 px-2.5 py-0.5 font-mono text-[10px] font-bold tracking-wider text-white">SENSOR SYNC</span>
    </div>
@endif

<div x-data="sinoptikFormPage({
        wmoId: '{{ $station['wmo_id'] }}',
        elevation: {{ (float) $station['elevation'] }},
        autoSynop: {{ $isEdit && !empty($sinoptik->encoded_synop) ? 'false' : 'true' }},
        initial: @js($initialFormState)
    })"
    x-init="if (autoSynop && !f.encoded_synop) refreshSynop()"
    class="space-y-6">

    {{-- Live Preview Bar (Sticky Command Bar) --}}
    <div class="sticky top-16 z-20 rounded-2xl border border-slate-200/90 dark:border-slate-800 bg-white/95 dark:bg-slate-900/95 backdrop-blur-md p-4 shadow-md shadow-slate-900/5">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
            <div class="flex flex-wrap items-center gap-2">
                <span :class="isMainHour ? 'bg-gradient-to-r from-sky-500 to-indigo-500 text-white shadow-xs shadow-sky-500/30' : 'bg-fuchsia-500/15 text-fuchsia-600 dark:text-fuchsia-300'"
                      class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider"
                      x-text="isMainHour ? 'Jam Utama SYNOP' : 'Jam Antara'"></span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 dark:bg-slate-800/90 px-3 py-1 text-xs font-mono text-slate-600 dark:text-slate-300">
                    <span class="text-slate-400">Lokal:</span>
                    <strong class="text-slate-900 dark:text-white" x-text="wibDisplay"></strong>
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                <label class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 dark:border-slate-700 px-3 py-1.5 cursor-pointer text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                    <input type="checkbox" x-model="autoSynop" @change="refreshSynop()" class="rounded border-slate-300 dark:border-slate-600 text-sky-500 focus:ring-sky-500">
                    <span class="font-medium">Auto-AAXX</span>
                </label>
                <button type="button" @click="f.encoded_synop = buildSynopPreview()"
                        class="px-3 py-1.5 rounded-xl bg-sky-500/15 text-sky-600 dark:text-sky-300 font-semibold hover:bg-sky-500/25 transition cursor-pointer">
                    Regenerate
                </button>
                <button type="button" @click="copySynop()"
                        :class="copied ? 'bg-emerald-500 text-white' : 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-500/25'"
                        class="px-3 py-1.5 rounded-xl font-semibold transition cursor-pointer"
                        x-text="copied ? '✓ Tersalin' : 'Salin Sandi'">
                </button>
            </div>
        </div>

        <pre class="px-4 py-3 rounded-xl bg-slate-950 text-emerald-400 font-mono text-xs leading-relaxed whitespace-pre-wrap break-all border border-slate-800 shadow-inner"
             x-text="f.encoded_synop"></pre>

        <div class="mt-2.5 rounded-xl bg-gradient-to-r from-amber-500/10 via-orange-500/10 to-amber-500/10 border border-amber-400/25 px-3.5 py-2 text-[11px] font-medium text-amber-800 dark:text-amber-200 flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-amber-400 shrink-0"></span>
            <span x-text="hourGuidance"></span>
        </div>
    </div>

    {{-- Section 1: Waktu & Identitas --}}
    <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-5 sm:p-6 shadow-xs space-y-5">
        <div class="flex items-center gap-3 border-b border-slate-100 dark:border-slate-800 pb-3.5">
            <div class="w-9 h-9 rounded-2xl bg-gradient-to-br from-sky-500 to-blue-600 text-white font-mono text-xs font-bold flex items-center justify-center shadow-sm shadow-sky-500/30 shrink-0">01</div>
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Waktu Pengamatan &amp; Identitas Observer</h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Pengaturan jam UTC, petugas jaga, serta indikator angin &amp; cuaca</p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="{{ $labelClass }}">
                    Jam Pengamatan (UTC) <span class="text-rose-500">*</span>
                </label>
                <input type="datetime-local" name="data_timestamp" step="3600"
                       x-model="f.data_timestamp" @change="refreshSynop()"
                       {{ $isEdit ? 'readonly' : 'required' }}
                       class="{{ $inputClass }} {{ $isEdit ? 'opacity-70 cursor-not-allowed' : '' }}">
            </div>

            <div>
                <label class="{{ $labelClass }}">Observer On Duty</label>
                <select name="observer_id" x-model="f.observer_id" class="{{ $selectClass }}">
                    <option value="">-- Pilih Observer --</option>
                    @foreach ($observers as $obsId => $obsName)
                        <option value="{{ $obsId }}">{{ $obsName }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="{{ $labelClass }}">Indikator Angin (i<sub>w</sub>)</label>
                <select name="wind_indicator_iw" x-model="f.wind_indicator_iw" @change="refreshSynop()" class="{{ $selectClass }}">
                    <option value="4">4 — Knot (Anemometer)</option>
                    <option value="3">3 — Knot (Estimasi)</option>
                    <option value="1">1 — m/s (Anemometer)</option>
                    <option value="0">0 — m/s (Estimasi)</option>
                </select>
            </div>

            <div>
                <label class="{{ $labelClass }}">Indikator Cuaca (i<sub>x</sub>)</label>
                <select name="weather_indicator_ix" x-model="f.weather_indicator_ix" @change="refreshSynop()" class="{{ $selectClass }}">
                    <option value="1">1 — Grup 7wwW1W2 disertakan</option>
                    <option value="2">2 — Cuaca signifikan nihil</option>
                    <option value="3">3 — Cuaca tidak diamati</option>
                </select>
            </div>
        </div>
    </div>

    {{-- Section 2: Angin, Visibilitas & Cuaca --}}
    <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-5 sm:p-6 shadow-xs space-y-5">
        <div class="flex items-center gap-3 border-b border-slate-100 dark:border-slate-800 pb-3.5">
            <div class="w-9 h-9 rounded-2xl bg-gradient-to-br from-teal-400 to-emerald-600 text-white font-mono text-xs font-bold flex items-center justify-center shadow-sm shadow-teal-500/30 shrink-0">02</div>
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Angin, Jarak Pandang (VV) &amp; Keadaan Cuaca</h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Parameter angin permukaan, visibilitas horizontal, serta sandi cuaca ww/W1/W2</p>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
            <div>
                <label class="{{ $labelClass }}">Arah Angin dd</label>
                <div class="flex items-center rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/80 dark:bg-slate-800/75 p-1 focus-within:border-teal-500 focus-within:ring-2 focus-within:ring-teal-500/20 focus-within:bg-white dark:focus-within:bg-slate-900 transition">
                    <button type="button" @click="stepField('wind_dir_deg_dd', -1, 10, 0, 360, 0)"
                            class="w-7 h-7 rounded-lg bg-teal-500/15 hover:bg-teal-500 hover:text-white text-teal-600 dark:text-teal-300 font-bold text-sm flex items-center justify-center transition cursor-pointer shrink-0">−</button>
                    <input type="number" name="wind_dir_deg_dd" min="0" max="990" placeholder="0–360"
                           x-model="f.wind_dir_deg_dd" @input="refreshSynop()"
                           class="w-full min-w-0 bg-transparent px-1.5 py-1 text-center text-xs font-mono text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none">
                    <button type="button" @click="stepField('wind_dir_deg_dd', 1, 10, 0, 360, 0)"
                            class="w-7 h-7 rounded-lg bg-teal-500/15 hover:bg-teal-500 hover:text-white text-teal-600 dark:text-teal-300 font-bold text-sm flex items-center justify-center transition cursor-pointer shrink-0">+</button>
                </div>
            </div>

            <div>
                <label class="{{ $labelClass }}">Kecepatan ff</label>
                <div class="flex items-center rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/80 dark:bg-slate-800/75 p-1 focus-within:border-teal-500 focus-within:ring-2 focus-within:ring-teal-500/20 focus-within:bg-white dark:focus-within:bg-slate-900 transition">
                    <button type="button" @click="stepField('wind_speed_ff', -1, 1, 0, 250, 0)"
                            class="w-7 h-7 rounded-lg bg-teal-500/15 hover:bg-teal-500 hover:text-white text-teal-600 dark:text-teal-300 font-bold text-sm flex items-center justify-center transition cursor-pointer shrink-0">−</button>
                    <input type="number" step="0.1" name="wind_speed_ff" min="0" max="250" placeholder="kt"
                           x-model="f.wind_speed_ff" @input="refreshSynop()"
                           class="w-full min-w-0 bg-transparent px-1.5 py-1 text-center text-xs font-mono text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none">
                    <button type="button" @click="stepField('wind_speed_ff', 1, 1, 0, 250, 0)"
                            class="w-7 h-7 rounded-lg bg-teal-500/15 hover:bg-teal-500 hover:text-white text-teal-600 dark:text-teal-300 font-bold text-sm flex items-center justify-center transition cursor-pointer shrink-0">+</button>
                </div>
            </div>

            <div>
                <label class="{{ $labelClass }}">Visibilitas (VV)</label>
                <div class="flex items-center rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/80 dark:bg-slate-800/75 p-1 focus-within:border-teal-500 focus-within:ring-2 focus-within:ring-teal-500/20 focus-within:bg-white dark:focus-within:bg-slate-900 transition">
                    <button type="button" @click="stepField('visibility_vv', -1, 1, 0, 99, 0)"
                            class="w-7 h-7 rounded-lg bg-teal-500/15 hover:bg-teal-500 hover:text-white text-teal-600 dark:text-teal-300 font-bold text-sm flex items-center justify-center transition cursor-pointer shrink-0">−</button>
                    <input type="number" name="visibility_vv" min="0" max="99" placeholder="59"
                           x-model="f.visibility_vv" @input="refreshSynop()"
                           class="w-full min-w-0 bg-transparent px-1.5 py-1 text-center text-xs font-mono text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none">
                    <button type="button" @click="stepField('visibility_vv', 1, 1, 0, 99, 0)"
                            class="w-7 h-7 rounded-lg bg-teal-500/15 hover:bg-teal-500 hover:text-white text-teal-600 dark:text-teal-300 font-bold text-sm flex items-center justify-center transition cursor-pointer shrink-0">+</button>
                </div>
            </div>

            <div>
                <label class="{{ $labelClass }}">Cuaca Kini (ww)</label>
                <div class="flex items-center rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/80 dark:bg-slate-800/75 p-1 focus-within:border-teal-500 focus-within:ring-2 focus-within:ring-teal-500/20 focus-within:bg-white dark:focus-within:bg-slate-900 transition">
                    <button type="button" @click="stepField('present_weather_ww', -1, 1, 0, 99, 0)"
                            class="w-7 h-7 rounded-lg bg-teal-500/15 hover:bg-teal-500 hover:text-white text-teal-600 dark:text-teal-300 font-bold text-sm flex items-center justify-center transition cursor-pointer shrink-0">−</button>
                    <input type="number" name="present_weather_ww" min="0" max="99" placeholder="00–99"
                           x-model="f.present_weather_ww" @input="refreshSynop()"
                           class="w-full min-w-0 bg-transparent px-1.5 py-1 text-center text-xs font-mono text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none">
                    <button type="button" @click="stepField('present_weather_ww', 1, 1, 0, 99, 0)"
                            class="w-7 h-7 rounded-lg bg-teal-500/15 hover:bg-teal-500 hover:text-white text-teal-600 dark:text-teal-300 font-bold text-sm flex items-center justify-center transition cursor-pointer shrink-0">+</button>
                </div>
            </div>

            <div>
                <label class="{{ $labelClass }}">Cuaca Lalu 1 (W1)</label>
                <div class="flex items-center rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/80 dark:bg-slate-800/75 p-1 focus-within:border-teal-500 focus-within:ring-2 focus-within:ring-teal-500/20 focus-within:bg-white dark:focus-within:bg-slate-900 transition">
                    <button type="button" @click="stepField('past_weather_w1', -1, 1, 0, 9, 0)"
                            class="w-7 h-7 rounded-lg bg-teal-500/15 hover:bg-teal-500 hover:text-white text-teal-600 dark:text-teal-300 font-bold text-sm flex items-center justify-center transition cursor-pointer shrink-0">−</button>
                    <input type="number" name="past_weather_w1" min="0" max="9" placeholder="0–9"
                           x-model="f.past_weather_w1" @input="refreshSynop()"
                           class="w-full min-w-0 bg-transparent px-1.5 py-1 text-center text-xs font-mono text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none">
                    <button type="button" @click="stepField('past_weather_w1', 1, 1, 0, 9, 0)"
                            class="w-7 h-7 rounded-lg bg-teal-500/15 hover:bg-teal-500 hover:text-white text-teal-600 dark:text-teal-300 font-bold text-sm flex items-center justify-center transition cursor-pointer shrink-0">+</button>
                </div>
            </div>

            <div>
                <label class="{{ $labelClass }}">Cuaca Lalu 2 (W2)</label>
                <div class="flex items-center rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/80 dark:bg-slate-800/75 p-1 focus-within:border-teal-500 focus-within:ring-2 focus-within:ring-teal-500/20 focus-within:bg-white dark:focus-within:bg-slate-900 transition">
                    <button type="button" @click="stepField('past_weather_w2', -1, 1, 0, 9, 0)"
                            class="w-7 h-7 rounded-lg bg-teal-500/15 hover:bg-teal-500 hover:text-white text-teal-600 dark:text-teal-300 font-bold text-sm flex items-center justify-center transition cursor-pointer shrink-0">−</button>
                    <input type="number" name="past_weather_w2" min="0" max="9" placeholder="0–9"
                           x-model="f.past_weather_w2" @input="refreshSynop()"
                           class="w-full min-w-0 bg-transparent px-1.5 py-1 text-center text-xs font-mono text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none">
                    <button type="button" @click="stepField('past_weather_w2', 1, 1, 0, 9, 0)"
                            class="w-7 h-7 rounded-lg bg-teal-500/15 hover:bg-teal-500 hover:text-white text-teal-600 dark:text-teal-300 font-bold text-sm flex items-center justify-center transition cursor-pointer shrink-0">+</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Section 3 & 4: Suhu Udara & Tekanan --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Section 3: Suhu Udara --}}
        <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-5 sm:p-6 shadow-xs space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-3.5">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 text-white font-mono text-xs font-bold flex items-center justify-center shadow-sm shadow-amber-500/30 shrink-0">03</div>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">Suhu Udara &amp; Kelembapan</h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Psikrometrik otomatis dari TT &amp; Tw</p>
                    </div>
                </div>
                <button type="button" @click="calcPsychrometric()"
                        class="px-3 py-1.5 rounded-xl text-[11px] font-semibold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-500/25 transition cursor-pointer">
                    Hitung Td &amp; RH
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                @foreach ([
                    ['field' => 'temp_drybulb_c_tttttt', 'label' => 'Bola Kering TT', 'unit' => '°C', 'step' => 0.1, 'min' => -40, 'max' => 60, 'dec' => 1],
                    ['field' => 'temp_wetbulb_c', 'label' => 'Bola Basah Tw', 'unit' => '°C', 'step' => 0.1, 'min' => -40, 'max' => 60, 'dec' => 1],
                    ['field' => 'temp_dewpoint_c_tdtdtd', 'label' => 'Titik Embun Td', 'unit' => '°C', 'step' => 0.1, 'min' => -40, 'max' => 60, 'dec' => 1],
                    ['field' => 'relative_humidity_pc', 'label' => 'Kelembapan RH', 'unit' => '%', 'step' => 1, 'min' => 0, 'max' => 100, 'dec' => 0],
                    ['field' => 'temp_max_c_txtxtx', 'label' => 'Maks TX (12Z)', 'unit' => '°C', 'step' => 0.1, 'min' => -40, 'max' => 60, 'dec' => 1],
                    ['field' => 'temp_min_c_tntntn', 'label' => 'Min TN (00Z)', 'unit' => '°C', 'step' => 0.1, 'min' => -40, 'max' => 60, 'dec' => 1],
                ] as $item)
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ $item['label'] }}</label>
                            <span class="rounded-md bg-amber-500/15 px-1.5 py-0.5 font-mono text-[10px] font-bold text-amber-600 dark:text-amber-300">{{ $item['unit'] }}</span>
                        </div>
                        <div class="flex items-center rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/80 dark:bg-slate-800/75 p-1 focus-within:border-amber-500 focus-within:ring-2 focus-within:ring-amber-500/20 focus-within:bg-white dark:focus-within:bg-slate-900 transition">
                            <button type="button" @click="stepField('{{ $item['field'] }}', -1, {{ $item['step'] }}, {{ $item['min'] }}, {{ $item['max'] }}, {{ $item['dec'] }})"
                                    class="w-7 h-7 rounded-lg bg-amber-500/15 hover:bg-amber-500 hover:text-white text-amber-600 dark:text-amber-300 font-bold text-sm flex items-center justify-center transition cursor-pointer shrink-0">−</button>
                            <input type="number" step="{{ $item['step'] }}" name="{{ $item['field'] }}"
                                   x-model="f.{{ $item['field'] }}" @input="calcPsychrometric(); refreshSynop()"
                                   class="w-full min-w-0 bg-transparent px-1.5 py-1 text-center text-xs font-mono text-slate-900 dark:text-white focus:outline-none">
                            <button type="button" @click="stepField('{{ $item['field'] }}', 1, {{ $item['step'] }}, {{ $item['min'] }}, {{ $item['max'] }}, {{ $item['dec'] }})"
                                    class="w-7 h-7 rounded-lg bg-amber-500/15 hover:bg-amber-500 hover:text-white text-amber-600 dark:text-amber-300 font-bold text-sm flex items-center justify-center transition cursor-pointer shrink-0">+</button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Section 4: Tekanan Udara --}}
        <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-5 sm:p-6 shadow-xs space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-3.5">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 text-white font-mono text-xs font-bold flex items-center justify-center shadow-sm shadow-indigo-500/30 shrink-0">04</div>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">Tekanan Udara (QFE &amp; QFF)</h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Pembacaan barometer, koreksi &amp; tendensi</p>
                    </div>
                </div>
                <button type="button" @click="calcQff()"
                        class="px-3 py-1.5 rounded-xl text-[11px] font-semibold bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-500/25 transition cursor-pointer">
                    Reduksi QFF ({{ $station['elevation'] }}m)
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                @foreach ([
                    ['field' => 'pressure_reading_mb', 'label' => 'Barometer', 'unit' => 'mb', 'step' => 0.1, 'min' => 500, 'max' => 1100, 'dec' => 1, 'ph' => 'mb'],
                    ['field' => 'pressure_temp_c', 'label' => 'Suhu Baro', 'unit' => '°C', 'step' => 0.1, 'min' => -20, 'max' => 60, 'dec' => 1, 'ph' => '°C'],
                    ['field' => 'pressure_qfe_mb_derived', 'label' => 'QFE', 'unit' => 'mb', 'step' => 0.1, 'min' => 500, 'max' => 1100, 'dec' => 1, 'ph' => ''],
                    ['field' => 'pressure_qff_mb_derived', 'label' => 'QFF', 'unit' => 'mb', 'step' => 0.1, 'min' => 500, 'max' => 1100, 'dec' => 1, 'ph' => ''],
                    ['field' => 'koreksi_pressure_qfe_mb_derived', 'label' => 'Kor. QFE', 'unit' => 'mb', 'step' => 0.1, 'min' => -50, 'max' => 50, 'dec' => 1, 'ph' => ''],
                    ['field' => 'koreksi_pressure_qff_mb_derived', 'label' => 'Kor. QFF', 'unit' => 'mb', 'step' => 0.1, 'min' => -50, 'max' => 50, 'dec' => 1, 'ph' => ''],
                    ['field' => 'pressure_tend_3h_mb_ppp', 'label' => 'Tend. 3j', 'unit' => 'mb', 'step' => 0.1, 'min' => -50, 'max' => 50, 'dec' => 1, 'ph' => '-1.2'],
                    ['field' => 'pressure_tend_24h_mb_ppp', 'label' => 'Tend. 24j', 'unit' => 'mb', 'step' => 0.1, 'min' => -50, 'max' => 50, 'dec' => 1, 'ph' => ''],
                ] as $item)
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ $item['label'] }}</label>
                            <span class="rounded-md bg-indigo-500/15 px-1.5 py-0.5 font-mono text-[10px] font-bold text-indigo-600 dark:text-indigo-300">{{ $item['unit'] }}</span>
                        </div>
                        <div class="flex items-center rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/80 dark:bg-slate-800/75 p-1 focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500/20 focus-within:bg-white dark:focus-within:bg-slate-900 transition">
                            <button type="button" @click="stepField('{{ $item['field'] }}', -1, {{ $item['step'] }}, {{ $item['min'] }}, {{ $item['max'] }}, {{ $item['dec'] }})"
                                    class="w-7 h-7 rounded-lg bg-indigo-500/15 hover:bg-indigo-500 hover:text-white text-indigo-600 dark:text-indigo-300 font-bold text-sm flex items-center justify-center transition cursor-pointer shrink-0">−</button>
                            <input type="number" step="{{ $item['step'] }}" name="{{ $item['field'] }}" placeholder="{{ $item['ph'] }}"
                                   x-model="f.{{ $item['field'] }}" @input="calcQff(); refreshSynop()"
                                   class="w-full min-w-0 bg-transparent px-1.5 py-1 text-center text-xs font-mono text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none">
                            <button type="button" @click="stepField('{{ $item['field'] }}', 1, {{ $item['step'] }}, {{ $item['min'] }}, {{ $item['max'] }}, {{ $item['dec'] }})"
                                    class="w-7 h-7 rounded-lg bg-indigo-500/15 hover:bg-indigo-500 hover:text-white text-indigo-600 dark:text-indigo-300 font-bold text-sm flex items-center justify-center transition cursor-pointer shrink-0">+</button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Section 5: Endapan, Penguapan & Penyinaran --}}
    <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-5 sm:p-6 shadow-xs space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-3.5">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-2xl bg-gradient-to-br from-cyan-400 to-sky-600 text-white font-mono text-xs font-bold flex items-center justify-center shadow-sm shadow-cyan-500/30 shrink-0">05</div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Endapan, Penguapan (EEE) &amp; Penyinaran Matahari (SSS)</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Curah hujan, evaporasi 24 jam, lama penyinaran &amp; radiasi surya</p>
                </div>
            </div>

            <div class="flex items-center gap-2 text-[11px]">
                <span class="text-slate-400 font-medium">Isi Cepat Sentinel:</span>
                <button type="button" @click="f.rainfall_last_mm = '8888'; f.rainfall_indicator_ir = '1'; refreshSynop()"
                        class="px-2.5 py-1 rounded-xl bg-amber-500/15 text-amber-700 dark:text-amber-300 font-mono font-semibold hover:bg-amber-500/25 transition cursor-pointer">
                    8888 (TTU)
                </button>
                <button type="button" @click="f.rainfall_last_mm = '9999'; f.rainfall_indicator_ir = '4'; refreshSynop()"
                        class="px-2.5 py-1 rounded-xl bg-slate-200/80 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-mono font-semibold hover:bg-slate-300 dark:hover:bg-slate-700 transition cursor-pointer">
                    9999 (N/A)
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="{{ $labelClass }}">Indikator Hujan (i<sub>R</sub>)</label>
                <select name="rainfall_indicator_ir" x-model="f.rainfall_indicator_ir" @change="refreshSynop()" class="{{ $selectClass }}">
                    <option value="3">3 — Tidak ada hujan</option>
                    <option value="1">1 — Ada hujan (Sec 1)</option>
                    <option value="2">2 — Ada hujan (Sec 3)</option>
                    <option value="4">4 — Tidak diukur</option>
                </select>
            </div>

            @foreach ([
                ['field' => 'rainfall_last_mm', 'label' => 'Hujan Takaran Terakhir', 'unit' => 'mm', 'step' => 0.1, 'min' => 0, 'max' => 9999, 'dec' => 1],
                ['field' => 'rainfall_6h_rrr', 'label' => 'Hujan 6 Jam (RRR)', 'unit' => 'mm', 'step' => 0.1, 'min' => 0, 'max' => 9999, 'dec' => 1],
                ['field' => 'rainfall_24h_rrrr', 'label' => 'Hujan 24 Jam (RRRR · 00Z)', 'unit' => 'mm', 'step' => 0.1, 'min' => 0, 'max' => 9999, 'dec' => 1],
                ['field' => 'evaporation_24hours_mm_eee', 'label' => 'Penguapan 24j (EEE)', 'unit' => 'mm', 'step' => 0.1, 'min' => 0, 'max' => 999, 'dec' => 1],
                ['field' => 'sunshine_h_sss', 'label' => 'Penyinaran (SSS)', 'unit' => 'jam', 'step' => 0.1, 'min' => 0, 'max' => 24, 'dec' => 1],
                ['field' => 'solar_rad_24h_jcm2_f24', 'label' => 'Radiasi Surya 24j', 'unit' => 'J/cm²', 'step' => 1, 'min' => 0, 'max' => 9999, 'dec' => 0],
            ] as $item)
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ $item['label'] }}</label>
                        <span class="rounded-md bg-cyan-500/15 px-1.5 py-0.5 font-mono text-[10px] font-bold text-cyan-600 dark:text-cyan-300">{{ $item['unit'] }}</span>
                    </div>
                    <div class="flex items-center rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/80 dark:bg-slate-800/75 p-1 focus-within:border-cyan-500 focus-within:ring-2 focus-within:ring-cyan-500/20 focus-within:bg-white dark:focus-within:bg-slate-900 transition">
                        <button type="button" @click="stepField('{{ $item['field'] }}', -1, {{ $item['step'] }}, {{ $item['min'] }}, {{ $item['max'] }}, {{ $item['dec'] }})"
                                class="w-7 h-7 rounded-lg bg-cyan-500/15 hover:bg-cyan-500 hover:text-white text-cyan-600 dark:text-cyan-300 font-bold text-sm flex items-center justify-center transition cursor-pointer shrink-0">−</button>
                        <input type="number" step="{{ $item['step'] }}" name="{{ $item['field'] }}"
                               x-model="f.{{ $item['field'] }}" @input="refreshSynop()"
                               class="w-full min-w-0 bg-transparent px-1.5 py-1 text-center text-xs font-mono text-slate-900 dark:text-white focus:outline-none">
                        <button type="button" @click="stepField('{{ $item['field'] }}', 1, {{ $item['step'] }}, {{ $item['min'] }}, {{ $item['max'] }}, {{ $item['dec'] }})"
                                class="w-7 h-7 rounded-lg bg-cyan-500/15 hover:bg-cyan-500 hover:text-white text-cyan-600 dark:text-cyan-300 font-bold text-sm flex items-center justify-center transition cursor-pointer shrink-0">+</button>
                    </div>
                </div>
            @endforeach

            <div>
                <label class="{{ $labelClass }}">Indikator Penguapan (i<sub>E</sub>)</label>
                <div class="flex items-center rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/80 dark:bg-slate-800/75 p-1 focus-within:border-cyan-500 focus-within:ring-2 focus-within:ring-cyan-500/20 focus-within:bg-white dark:focus-within:bg-slate-900 transition">
                    <button type="button" @click="stepField('evaporation_eq_indicator_ie', -1, 1, 0, 9, 0)"
                            class="w-7 h-7 rounded-lg bg-cyan-500/15 hover:bg-cyan-500 hover:text-white text-cyan-600 dark:text-cyan-300 font-bold text-sm flex items-center justify-center transition cursor-pointer shrink-0">−</button>
                    <input type="number" name="evaporation_eq_indicator_ie" min="0" max="9"
                           x-model="f.evaporation_eq_indicator_ie" @input="refreshSynop()"
                           class="w-full min-w-0 bg-transparent px-1.5 py-1 text-center text-xs font-mono text-slate-900 dark:text-white focus:outline-none">
                    <button type="button" @click="stepField('evaporation_eq_indicator_ie', 1, 1, 0, 9, 0)"
                            class="w-7 h-7 rounded-lg bg-cyan-500/15 hover:bg-cyan-500 hover:text-white text-cyan-600 dark:text-cyan-300 font-bold text-sm flex items-center justify-center transition cursor-pointer shrink-0">+</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Section 6: Perawanan --}}
    <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-5 sm:p-6 shadow-xs space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-3.5">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-2xl bg-gradient-to-br from-violet-500 to-fuchsia-600 text-white font-mono text-xs font-bold flex items-center justify-center shadow-sm shadow-violet-500/30 shrink-0">06</div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Perawanan (N, N<sub>h</sub>, C<sub>L</sub>, C<sub>M</sub>, C<sub>H</sub>)</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Tutupan awan total, jenis awan, serta opsi lapisan 8NsChshs</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                <button type="button" @click="showLayers = !showLayers"
                        :class="showLayers ? 'bg-violet-500 text-white shadow-xs shadow-violet-500/30' : 'bg-violet-500/15 text-violet-700 dark:text-violet-300 hover:bg-violet-500/25'"
                        class="px-3 py-1.5 rounded-xl font-semibold transition cursor-pointer"
                        x-text="showLayers ? 'Tutup Lapisan 8NsChshs' : '+ Lapisan 8NsChshs'"></button>
                <button type="button" @click="showCloudDetails = !showCloudDetails"
                        :class="showCloudDetails ? 'bg-fuchsia-500 text-white shadow-xs shadow-fuchsia-500/30' : 'bg-fuchsia-500/15 text-fuchsia-700 dark:text-fuchsia-300 hover:bg-fuchsia-500/25'"
                        class="px-3 py-1.5 rounded-xl font-semibold transition cursor-pointer"
                        x-text="showCloudDetails ? 'Tutup Rincian L/M/H' : '+ Rincian L/M/H'"></button>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
            <div>
                <label class="{{ $labelClass }}">Tutupan Total N</label>
                <input type="text" name="cloud_cover_oktas_m" maxlength="2" placeholder="0–8 / 9"
                       x-model="f.cloud_cover_oktas_m" @input="refreshSynop()" class="{{ $inputClass }}">
            </div>

            <div>
                <label class="{{ $labelClass }}">Tutupan N<sub>h</sub></label>
                <input type="text" name="cloud_low_cover_oktas" maxlength="2" placeholder="0–8"
                       x-model="f.cloud_low_cover_oktas" @input="refreshSynop()" class="{{ $inputClass }}">
            </div>

            <div>
                <label class="{{ $labelClass }}">Awan Rendah C<sub>L</sub></label>
                <input type="text" name="cloud_low_type_cl" maxlength="2" placeholder="0–9 / /"
                       x-model="f.cloud_low_type_cl" @input="refreshSynop()" class="{{ $inputClass }}">
            </div>

            <div>
                <label class="{{ $labelClass }}">Awan Menengah C<sub>M</sub></label>
                <input type="text" name="cloud_med_type_cm" maxlength="2" placeholder="0–9 / /"
                       x-model="f.cloud_med_type_cm" @input="refreshSynop()" class="{{ $inputClass }}">
            </div>

            <div>
                <label class="{{ $labelClass }}">Awan Tinggi C<sub>H</sub></label>
                <input type="text" name="cloud_high_type_ch" maxlength="2" placeholder="0–9 / /"
                       x-model="f.cloud_high_type_ch" @input="refreshSynop()" class="{{ $inputClass }}">
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Vis. Vertikal</label>
                    <span class="rounded-md bg-violet-500/15 px-1.5 py-0.5 font-mono text-[10px] font-bold text-violet-600 dark:text-violet-300">m</span>
                </div>
                <div class="flex items-center rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/80 dark:bg-slate-800/75 p-1 focus-within:border-violet-500 focus-within:ring-2 focus-within:ring-violet-500/20 focus-within:bg-white dark:focus-within:bg-slate-900 transition">
                    <button type="button" @click="stepField('cloud_vertical_vis', -1, 50, 0, 9999, 0)"
                            class="w-7 h-7 rounded-lg bg-violet-500/15 hover:bg-violet-500 hover:text-white text-violet-600 dark:text-violet-300 font-bold text-sm flex items-center justify-center transition cursor-pointer shrink-0">−</button>
                    <input type="number" name="cloud_vertical_vis" min="0"
                           x-model="f.cloud_vertical_vis"
                           class="w-full min-w-0 bg-transparent px-1.5 py-1 text-center text-xs font-mono text-slate-900 dark:text-white focus:outline-none">
                    <button type="button" @click="stepField('cloud_vertical_vis', 1, 50, 0, 9999, 0)"
                            class="w-7 h-7 rounded-lg bg-violet-500/15 hover:bg-violet-500 hover:text-white text-violet-600 dark:text-violet-300 font-bold text-sm flex items-center justify-center transition cursor-pointer shrink-0">+</button>
                </div>
            </div>
        </div>

        {{-- Lapisan Awan 1-4 (Collapsible) --}}
        <div x-show="showLayers" x-transition x-cloak class="pt-4 border-t border-slate-100 dark:border-slate-800">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                @for ($i = 1; $i <= 4; $i++)
                    <div class="rounded-xl border border-violet-200/60 dark:border-violet-500/20 bg-violet-50/40 dark:bg-violet-500/5 p-3.5 space-y-2.5">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-violet-600 dark:text-violet-300">Lapisan Awan {{ $i }}</div>
                        <div class="grid grid-cols-3 gap-2">
                            <div>
                                <label class="block text-[10px] font-medium text-slate-400 mb-1">Jenis</label>
                                <input type="text" name="cloud_layer_{{ $i }}_type_c" placeholder="CU/CB"
                                       x-model="f.cloud_layer_{{ $i }}_type_c" @input="refreshSynop()"
                                       class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2 py-1.5 text-xs font-mono text-slate-900 dark:text-white">
                            </div>
                            <div>
                                <label class="block text-[10px] font-medium text-slate-400 mb-1">Tinggi (m)</label>
                                <input type="number" name="cloud_layer_{{ $i }}_height_m_hshs" placeholder="450"
                                       x-model="f.cloud_layer_{{ $i }}_height_m_hshs" @input="refreshSynop()"
                                       class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2 py-1.5 text-xs font-mono text-slate-900 dark:text-white">
                            </div>
                            <div>
                                <label class="block text-[10px] font-medium text-slate-400 mb-1">Oktas</label>
                                <input type="number" name="cloud_layer_{{ $i }}_amt_oktas_ns" min="0" max="9" placeholder="2"
                                       x-model="f.cloud_layer_{{ $i }}_amt_oktas_ns" @input="refreshSynop()"
                                       class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2 py-1.5 text-xs font-mono text-slate-900 dark:text-white">
                            </div>
                        </div>
                    </div>
                @endfor
            </div>
        </div>

        {{-- Detail Awan L/M/H (Collapsible) --}}
        <div x-show="showCloudDetails" x-transition x-cloak class="pt-4 border-t border-slate-100 dark:border-slate-800">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                @foreach (['low' => 'Awan Rendah (1–3)', 'med' => 'Awan Menengah (1–2)', 'high' => 'Awan Tinggi (1–2)'] as $lvl => $lvlLabel)
                    <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/30 p-3.5 space-y-2.5">
                        <div class="text-xs font-bold text-slate-700 dark:text-slate-200">{{ $lvlLabel }}</div>
                        @for ($j = 1; $j <= ($lvl === 'low' ? 3 : 2); $j++)
                            <div class="grid grid-cols-4 gap-1.5">
                                <input type="text" name="cloud_{{ $lvl }}_type_{{ $j }}" value="{{ old("cloud_{$lvl}_type_{$j}", $sinoptik->{"cloud_{$lvl}_type_{$j}"}) }}" placeholder="Tipe" class="rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2 py-1.5 text-[11px] font-mono text-slate-900 dark:text-white">
                                <input type="number" name="cloud_{{ $lvl }}_base_{{ $j }}" value="{{ old("cloud_{$lvl}_base_{$j}", $sinoptik->{"cloud_{$lvl}_base_{$j}"}) }}" placeholder="Dasar" class="rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2 py-1.5 text-[11px] font-mono text-slate-900 dark:text-white">
                                <input type="number" name="cloud_{{ $lvl }}_cover_{{ $j }}" value="{{ old("cloud_{$lvl}_cover_{$j}", $sinoptik->{"cloud_{$lvl}_cover_{$j}"}) }}" placeholder="Oktas" class="rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2 py-1.5 text-[11px] font-mono text-slate-900 dark:text-white">
                                <input type="number" name="cloud_{{ $lvl }}_dir_{{ $j }}" value="{{ old("cloud_{$lvl}_dir_{$j}", $sinoptik->{"cloud_{$lvl}_dir_{$j}"}) }}" placeholder="Arah°" class="rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2 py-1.5 text-[11px] font-mono text-slate-900 dark:text-white">
                            </div>
                        @endfor
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Section 7: Keadaan Tanah, Catatan & Sandi Final --}}
    <div class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900/90 p-5 sm:p-6 shadow-xs space-y-5">
        <div class="flex items-center gap-3 border-b border-slate-100 dark:border-slate-800 pb-3.5">
            <div class="w-9 h-9 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white font-mono text-xs font-bold flex items-center justify-center shadow-sm shadow-emerald-500/30 shrink-0">07</div>
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Keadaan Tanah, Catatan &amp; Sandi SYNOP Final</h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Verifikasi akhir sandi AAXX sebelum dikirim ke database &amp; antrean GTS</p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
            <div class="sm:col-span-3">
                <label class="{{ $labelClass }}">Keadaan Tanah (E)</label>
                <div class="flex items-center rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/80 dark:bg-slate-800/75 p-1 focus-within:border-emerald-500 focus-within:ring-2 focus-within:ring-emerald-500/20 focus-within:bg-white dark:focus-within:bg-slate-900 transition">
                    <button type="button" @click="stepField('land_cond', -1, 1, 0, 9, 0)"
                            class="w-7 h-7 rounded-lg bg-emerald-500/15 hover:bg-emerald-500 hover:text-white text-emerald-600 dark:text-emerald-300 font-bold text-sm flex items-center justify-center transition cursor-pointer shrink-0">−</button>
                    <input type="number" name="land_cond" min="0" max="9" placeholder="0–9"
                           x-model="f.land_cond"
                           class="w-full min-w-0 bg-transparent px-1.5 py-1 text-center text-xs font-mono text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none">
                    <button type="button" @click="stepField('land_cond', 1, 1, 0, 9, 0)"
                            class="w-7 h-7 rounded-lg bg-emerald-500/15 hover:bg-emerald-500 hover:text-white text-emerald-600 dark:text-emerald-300 font-bold text-sm flex items-center justify-center transition cursor-pointer shrink-0">+</button>
                </div>
            </div>

            <div class="sm:col-span-9">
                <label class="{{ $labelClass }}">Catatan Pengamatan</label>
                <input type="text" name="land_note" placeholder="Keterangan fenomena cuaca / kondisi alat..."
                       x-model="f.land_note"
                       class="w-full rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/80 dark:bg-slate-800/75 px-3 py-2.5 text-xs text-slate-900 dark:text-white placeholder:text-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none transition">
            </div>
        </div>

        <div>
            <label class="{{ $labelClass }}">Sandi SYNOP (AAXX) — Otomatis atau koreksi manual</label>
            <textarea name="encoded_synop" rows="3" x-model="f.encoded_synop" @input="autoSynop = false"
                      class="w-full rounded-xl border border-slate-800 bg-slate-950 text-emerald-400 p-4 font-mono text-xs leading-relaxed focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none shadow-inner"></textarea>
        </div>

        {{-- Action Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-4 border-t border-slate-100 dark:border-slate-800">
            <label class="inline-flex items-center gap-2.5 text-xs font-medium text-slate-700 dark:text-slate-300 cursor-pointer">
                <input type="checkbox" name="also_generate_gts" value="1" checked
                       class="h-4 w-4 rounded border-slate-300 dark:border-slate-600 text-emerald-500 focus:ring-emerald-500">
                <span>Sekaligus perbarui antrean <strong class="text-slate-900 dark:text-white">GTS Messages</strong></span>
            </label>

            <div class="flex items-center justify-end gap-2.5">
                <a href="{{ route('app.weather.sinoptik') }}"
                   class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-5 py-2.5 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                    Batal
                </a>
                <button type="submit"
                        class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-sky-500 via-blue-500 to-indigo-500 hover:from-sky-400 hover:to-indigo-400 px-6 py-2.5 text-xs font-semibold text-white shadow-md shadow-sky-500/25 transition cursor-pointer">
                    <span>✓</span>
                    <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Pengamatan' }}</span>
                </button>
            </div>
        </div>
    </div>
</div>