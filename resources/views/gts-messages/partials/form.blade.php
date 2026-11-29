@php
    $rawUtc = old(
        'timestamp_data',
        $gtsMessage->timestamp_data?->copy()->timezone('UTC')->format('Y-m-d H:i:s')
            ?? now('UTC')->startOfHour()->format('Y-m-d H:i:s')
    );

    try {
        $parsedUtc = \Carbon\Carbon::parse($rawUtc, 'UTC');
    } catch (\Throwable) {
        $parsedUtc = now('UTC')->startOfHour();
    }

    $initialState = [
        'type_message' => (string) old('type_message', $gtsMessage->type_message ?? '1'),
        'obs_date' => $parsedUtc->format('Y-m-d'),
        'obs_hour' => $parsedUtc->format('H'),
        'obs_minute' => $parsedUtc->format('i'),
        'sandi_gts' => (string) old('sandi_gts', $gtsMessage->sandi_gts ?? ''),
        'icao' => $station['icao'],
        'wmo_id' => $station['wmo_id'],
        'utc_diff' => (int) ($station['utc_diff'] ?? 7),
        'api_configured' => (bool) ($station['api_configured'] ?? false),
    ];

    $bulletins = [
        '1'  => ['code' => 'SYNOP',  'sub' => 'AAXX',   'title' => 'Laporan Sinoptik Permukaan (FM-12)'],
        '4'  => ['code' => 'METAR',  'sub' => 'SA',     'title' => 'Laporan Cuaca Rutin Penerbangan (FM-15)'],
        '5'  => ['code' => 'SPECI',  'sub' => 'SP',     'title' => 'Laporan Cuaca Khusus Penerbangan (FM-16)'],
        '6'  => ['code' => 'TAF',    'sub' => 'FT',     'title' => 'Prakiraan Cuaca Bandar Udara (FM-51)'],
        '8'  => ['code' => 'WXREV',  'sub' => 'WX',     'title' => 'Weather Review Harian Stasiun'],
        '53' => ['code' => 'DCH',    'sub' => 'DATA04', 'title' => 'Data Cuaca Harian Klimatologi'],
        '7'  => ['code' => 'CLIMAT', 'sub' => 'CS',     'title' => 'Laporan Klimatologi Bulanan (FM-71)'],
    ];

    $hours = [
        '00', '01', '02', '03', '04', '05',
        '06', '07', '08', '09', '10', '11',
        '12', '13', '14', '15', '16', '17',
        '18', '19', '20', '21', '22', '23',
    ];

    $minutes = ['00', '10', '15', '20', '30', '40', '45', '50'];
    $synopSlots = ['00', '03', '06', '09', '12', '15', '18', '21'];
    $errorList = $errors->all();
@endphp

<style>
    .gts-shell {
        display: flex;
        flex-direction: column;
        gap: 1rem;
        align-items: stretch;
    }
    .gts-main-pane {
        flex: 1 1 0%;
        min-width: 0;
        border-radius: 16px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        position: relative;
    }
    .gts-side-pane {
        width: 100%;
        border-radius: 16px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        position: relative;
    }
    @media (min-width: 1024px) {
        .gts-shell {
            flex-direction: row;
            align-items: stretch;
        }
        .gts-side-pane {
            width: 340px;
            flex-shrink: 0;
            position: sticky;
            top: 4.75rem;
        }
    }
    @media (min-width: 1280px) {
        .gts-side-pane {
            width: 365px;
        }
    }
    .gts-tabs {
        display: grid;
        grid-template-columns: repeat(7, minmax(0, 1fr));
        gap: 4px;
        padding: 4px;
        border-radius: 12px;
    }
    @media (max-width: 639px) {
        .gts-tabs {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }
    }
    .gts-tab-btn {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 6px 4px;
        border-radius: 9px;
        border: none;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .gts-time-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }
    .gts-notice-banner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 9px 14px;
        font-size: 12px;
        position: relative;
        overflow: hidden;
    }
    .gts-notice-progress {
        position: absolute;
        left: 0;
        bottom: 0;
        height: 2px;
        width: 100%;
        background: currentColor;
        opacity: 0.4;
        transform-origin: left center;
        animation: gtsNoticeShrink 10s linear forwards;
    }
    @keyframes gtsNoticeShrink {
        from { transform: scaleX(1); }
        to { transform: scaleX(0); }
    }
</style>

<script>
    window.gtsComposerApp = function (initial) {
        const catalogMeta = @js($bulletins);

        return {
            f: initial,
            generating: false,
            copiedHeading: false,
            copiedPacket: false,
            showRawPacket: false,
            notice: { show: false, text: '', error: false, seq: 0 },
            noticeTimer: null,

            showNotice(text, error = false) {
                if (this.noticeTimer) {
                    clearTimeout(this.noticeTimer);
                }
                this.notice = {
                    show: true,
                    text,
                    error,
                    seq: (this.notice.seq || 0) + 1
                };
                this.noticeTimer = setTimeout(() => {
                    this.notice.show = false;
                }, 10000);
            },
            closeNotice() {
                if (this.noticeTimer) {
                    clearTimeout(this.noticeTimer);
                }
                this.notice.show = false;
            },
            get activeCatalog() {
                return catalogMeta[this.f.type_message] || catalogMeta['1'];
            },
            get fullTimestampUtc() {
                const hh = String(this.f.obs_hour || '00').padStart(2, '0');
                const mm = String(this.f.obs_minute || '00').padStart(2, '0');
                return `${this.f.obs_date} ${hh}:${mm}:00`;
            },
            get readableUtcLabel() {
                if (!this.f.obs_date) return '—';
                const parts = this.f.obs_date.split('-').map(Number);
                const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                const hh = String(this.f.obs_hour || '00').padStart(2, '0');
                const mm = String(this.f.obs_minute || '00').padStart(2, '0');
                return `${String(parts[2] || 1).padStart(2, '0')} ${months[(parts[1] || 1) - 1]} ${parts[0]} · ${hh}:${mm} UTC`;
            },
            get readableLocalLabel() {
                if (!this.f.obs_date) return '';
                const parts = this.f.obs_date.split('-').map(Number);
                const dt = new Date(Date.UTC(parts[0], (parts[1] || 1) - 1, parts[2] || 1, Number(this.f.obs_hour || 0) + this.f.utc_diff, Number(this.f.obs_minute || 0)));
                const hh = String(dt.getUTCHours()).padStart(2, '0');
                const mm = String(dt.getUTCMinutes()).padStart(2, '0');
                return `${hh}:${mm} WIB`;
            },
            get expectedWmoHeading() {
                const parts = (this.f.obs_date || '').split('-');
                const dd = parts[2] || '01';
                const hh = String(this.f.obs_hour || '00').padStart(2, '0');
                const mm = String(this.f.obs_minute || '00').padStart(2, '0');
                const mapHead = {
                    '1': ['00', '06', '12', '18'].includes(hh) ? 'SMID01' : (['03', '09', '15', '21'].includes(hh) ? 'SMID02' : 'SMID03'),
                    '4': 'SAID40',
                    '5': 'SPID40',
                    '6': 'FTID01',
                    '7': 'CSID01',
                    '8': 'WXID01',
                    '53': 'DATA04'
                };
                const tt = mapHead[this.f.type_message] || 'SMID01';
                return `${tt} ${this.f.icao} ${dd}${hh}${mm}`;
            },
            get canAutoCompose() {
                return ['1', '4', '8', '53'].includes(this.f.type_message);
            },
            get hasContent() {
                return this.f.sandi_gts.trim().length > 0;
            },
            get hasTerminator() {
                return this.f.sandi_gts.trim().endsWith('=');
            },
            get hasWmoHeader() {
                const firstLine = (this.f.sandi_gts.trim().split(/\r?\n/)[0] || '').trim();
                return /^[A-Z]{4}\d{2}\s+[A-Z]{4}\s+\d{6}/.test(firstLine);
            },
            get hasStationId() {
                const upper = this.f.sandi_gts.toUpperCase();
                return upper.includes(this.f.wmo_id) || upper.includes(this.f.icao);
            },
            get codeGroupCount() {
                const clean = this.f.sandi_gts.trim().replace(/=$/, '');
                if (!clean) return 0;
                const lines = clean.split(/\r?\n/);
                const body = this.hasWmoHeader ? lines.slice(1).join(' ') : lines.join(' ');
                return body.trim().split(/\s+/).filter(Boolean).length;
            },
            get livePacketPreview() {
                const raw = this.f.sandi_gts.trim();
                if (!raw) {
                    return `ZCZC\n${this.expectedWmoHeading}\n[Isi sandi belum tersedia]\nNNNN`;
                }
                const withHeader = this.hasWmoHeader ? raw : `${this.expectedWmoHeading}\n${raw}`;
                const normalized = withHeader.endsWith('=') ? withHeader : `${withHeader}=`;
                return `ZCZC\n${normalized}\nNNNN`;
            },
            stepHour(delta) {
                const parts = (this.f.obs_date || '2026-01-01').split('-').map(Number);
                const dt = new Date(Date.UTC(parts[0], (parts[1] || 1) - 1, parts[2] || 1, Number(this.f.obs_hour || 0) + delta, Number(this.f.obs_minute || 0)));
                this.f.obs_date = `${dt.getUTCFullYear()}-${String(dt.getUTCMonth() + 1).padStart(2, '0')}-${String(dt.getUTCDate()).padStart(2, '0')}`;
                this.f.obs_hour = String(dt.getUTCHours()).padStart(2, '0');
            },
            setUtcNow() {
                const now = new Date();
                this.f.obs_date = `${now.getUTCFullYear()}-${String(now.getUTCMonth() + 1).padStart(2, '0')}-${String(now.getUTCDate()).padStart(2, '0')}`;
                this.f.obs_hour = String(now.getUTCHours()).padStart(2, '0');
                this.f.obs_minute = '00';
            },
            setSynopHour(hh) {
                this.f.obs_hour = hh;
                this.f.obs_minute = '00';
            },
            insertTemplate() {
                const parts = (this.f.obs_date || '2026-01-01').split('-');
                const dd = parts[2] || '01';
                const hh = String(this.f.obs_hour || '00').padStart(2, '0');
                const mm = String(this.f.obs_minute || '00').padStart(2, '0');
                const head = this.expectedWmoHeading;
                const wmo = this.f.wmo_id;
                const icao = this.f.icao;

                const templates = {
                    '1':  `${head}\nAAXX ${dd}${hh}4\n${wmo} 32997 70908 10284 20246 40098 58004 87230=`,
                    '4':  `${head}\nMETAR ${icao} ${dd}${hh}${mm}Z 09008KT 9999 FEW018 SCT120 28/25 Q1010 NOSIG=`,
                    '5':  `${head}\nSPECI ${icao} ${dd}${hh}${mm}Z 11015G25KT 3000 TSRA FEW015CB BKN020 26/24 Q1009=`,
                    '6':  `${head}\nTAF ${icao} ${dd}${hh}00Z ${dd}06/${dd}24 09010KT 9999 FEW018 SCT120=`,
                    '8':  `${head}\nWXREV ${wmo} ${dd}${hh}00\nTT MAX 31.2 MIN 24.5 RR 0.0 PP 1010.2=`,
                    '53': `${head}\nDCH ${wmo} ${dd}${hh}00\nRR 0000 TT 284 PP 10102 RH 082 DD 090 FF 08=`,
                    '7':  `${head}\nCLIMAT ${parts[1] || '01'}${parts[0] || '2026'}\n111 ${wmo} 10102 20281 30242 40315 60120=`
                };

                this.f.sandi_gts = templates[this.f.type_message] || templates['1'];
                this.showNotice(`Contoh format ${this.activeCatalog.code} (${icao}) diterapkan.`, false);
            },
            applyWmoWrapper() {
                const header = this.expectedWmoHeading;
                let lines = this.f.sandi_gts.trim().split(/\r?\n/);

                if (lines.length > 0 && /^[A-Z]{4}\d{2}\s+[A-Z]{4}\s+\d{6}/.test(lines[0].trim())) {
                    lines[0] = header;
                } else {
                    const body = this.f.sandi_gts.trim();
                    lines = body ? [header, body] : [header, ''];
                }

                let merged = lines.join('\n').trim();
                if (merged && !merged.endsWith('=')) {
                    merged += '=';
                }
                this.f.sandi_gts = merged;
            },
            async copyText(text, flag) {
                try {
                    await navigator.clipboard.writeText(text);
                    this[flag] = true;
                    setTimeout(() => this[flag] = false, 2000);
                } catch (e) {}
            },
            async autoCompose() {
                if (this.generating || !this.canAutoCompose) return;
                this.generating = true;
                this.closeNotice();

                try {
                    const res = await fetch('{{ route('app.ops.gts.compose-auto') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                        },
                        body: JSON.stringify({
                            type_message: this.f.type_message,
                            timestamp_data: this.fullTimestampUtc
                        })
                    });
                    const json = await res.json();
                    if (!res.ok) throw new Error(json.message || 'Gagal membentuk sandi otomatis.');

                    this.f.sandi_gts = json.sandi_gts;
                    this.showNotice(json.message, false);
                } catch (e) {
                    this.showNotice(e.message, true);
                } finally {
                    this.generating = false;
                }
            }
        };
    };
</script>

@if (count($errorList) > 0)
    <div class="flex items-center gap-2.5 rounded-2xl border border-rose-500/40 bg-gradient-to-r from-rose-500/15 to-orange-500/10 text-rose-800 dark:text-rose-200 px-4 py-3 mb-3 text-xs shadow-xs">
        <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-rose-500 text-white text-[11px] font-bold">!</span>
        <div><strong>Validasi Gagal:</strong> {{ implode(' ', $errorList) }}</div>
    </div>
@endif

<div x-data="gtsComposerApp(@js($initialState))" class="flex flex-col gap-3">
    <input type="hidden" name="type_message" :value="f.type_message">
    <input type="hidden" name="timestamp_data" :value="fullTimestampUtc">

    {{-- Auto-Close Toast Banner (10 Detik) --}}
    <div x-show="notice.show" x-transition.opacity.duration.200ms style="display: none;"
         :class="notice.error
            ? 'border-rose-500/40 bg-gradient-to-r from-rose-500/15 to-orange-500/10 text-rose-800 dark:text-rose-200'
            : 'border-emerald-500/40 bg-gradient-to-r from-emerald-500/15 to-teal-500/10 text-emerald-800 dark:text-emerald-200'"
         class="gts-notice-banner rounded-2xl border font-medium shadow-xs">
        <span x-text="notice.text"></span>
        <button type="button" @click="closeNotice()"
                class="bg-transparent border-0 text-[11px] font-semibold opacity-75 hover:opacity-100 cursor-pointer text-inherit shrink-0">
            Tutup
        </button>
        <template x-if="notice.show">
            <span :key="notice.seq" class="gts-notice-progress"></span>
        </template>
    </div>

    <div class="gts-shell">

        {{-- WORKSPACE UTAMA (KIRI): Kontrol Bulletin, Waktu UTC, & Editor Sandi --}}
        <div class="gts-main-pane border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/95 shadow-2xs">
            <div class="h-1 w-full bg-gradient-to-r from-sky-500 via-cyan-400 to-indigo-500"></div>

            {{-- Bagian 1: Segmented Bulletin Tabs + Kontrol Waktu UTC --}}
            <div class="border-b border-slate-200/80 dark:border-slate-800 p-4 flex flex-col gap-3">
                <div class="gts-tabs bg-slate-100/90 dark:bg-slate-950 border border-slate-200/80 dark:border-slate-800">
                    @foreach ($bulletins as $code => $meta)
                        <button type="button"
                                @click="f.type_message = '{{ $code }}'"
                                :class="f.type_message === '{{ $code }}'
                                    ? 'bg-gradient-to-r from-sky-500 to-cyan-500 text-white shadow-sm font-bold'
                                    : 'bg-transparent text-slate-600 dark:text-slate-400 hover:bg-white dark:hover:bg-slate-800 hover:text-sky-600 dark:hover:text-sky-300 font-medium'"
                                class="gts-tab-btn">
                            <span class="font-mono text-[11.5px] leading-tight">{{ $meta['code'] }}</span>
                            <span class="font-mono text-[9.5px] opacity-75 mt-0.5">{{ $meta['sub'] }}</span>
                        </button>
                    @endforeach
                </div>

                <div class="gts-time-bar">
                    <div class="flex flex-wrap items-center gap-1.5">
                        {{-- Stepper Waktu UTC / WIB --}}
                        <div class="inline-flex items-center rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 p-0.5">
                            <button type="button" @click="stepHour(-1)" title="Mundur 1 Jam"
                                    class="w-7 h-7 rounded-lg border-0 bg-transparent text-slate-500 hover:text-sky-600 dark:text-slate-300 dark:hover:text-sky-400 hover:bg-white dark:hover:bg-slate-800 font-bold transition cursor-pointer">
                                &minus;
                            </button>
                            <div class="px-2.5 text-center leading-tight">
                                <div class="font-mono text-slate-900 dark:text-white text-[11px] font-bold" x-text="readableUtcLabel"></div>
                                <div class="font-mono text-sky-600 dark:text-sky-400 text-[9.5px]" x-text="readableLocalLabel"></div>
                            </div>
                            <button type="button" @click="stepHour(1)" title="Maju 1 Jam"
                                    class="w-7 h-7 rounded-lg border-0 bg-transparent text-slate-500 hover:text-sky-600 dark:text-slate-300 dark:hover:text-sky-400 hover:bg-white dark:hover:bg-slate-800 font-bold transition cursor-pointer">
                                +
                            </button>
                        </div>

                        <input type="date" x-model="f.obs_date" aria-label="Tanggal UTC"
                               class="h-8 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 font-mono text-[11.5px] px-2.5 hover:border-sky-400 focus:outline-hidden focus:border-sky-500 transition-colors">

                        <div class="h-8 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 font-mono text-[11.5px] px-2 inline-flex items-center">
                            <select x-model="f.obs_hour" aria-label="Jam UTC"
                                    class="bg-transparent text-slate-800 dark:text-slate-100 font-semibold border-0 focus:outline-hidden cursor-pointer">
                                @foreach ($hours as $hhStr)
                                    <option value="{{ $hhStr }}" class="bg-white dark:bg-slate-900">{{ $hhStr }}</option>
                                @endforeach
                            </select>
                            <span class="text-slate-400 mx-0.5">:</span>
                            <select x-model="f.obs_minute" aria-label="Menit UTC"
                                    class="bg-transparent text-slate-800 dark:text-slate-100 font-semibold border-0 focus:outline-hidden cursor-pointer">
                                @foreach ($minutes as $mmStr)
                                    <option value="{{ $mmStr }}" class="bg-white dark:bg-slate-900">{{ $mmStr }}</option>
                                @endforeach
                            </select>
                            <span class="text-sky-600 dark:text-sky-400 text-[10px] font-bold ml-1.5">UTC</span>
                        </div>
                    </div>

                    {{-- Quick Synoptic Slots --}}
                    <div class="flex flex-wrap items-center gap-1">
                        <button type="button" @click="setUtcNow()"
                                class="h-6.5 px-2 rounded-lg border-0 bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-500 hover:text-white font-mono text-[10.5px] font-semibold transition cursor-pointer">
                            Sekarang
                        </button>
                        @foreach ($synopSlots as $synHour)
                            <button type="button"
                                    @click="setSynopHour('{{ $synHour }}')"
                                    :class="f.obs_hour === '{{ $synHour }}' && f.obs_minute === '00'
                                        ? 'bg-gradient-to-r from-sky-500 to-cyan-500 text-white shadow-2xs'
                                        : 'bg-slate-100 dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 hover:bg-sky-500/15 hover:text-sky-600 dark:hover:text-sky-300'"
                                    class="h-6.5 px-2 rounded-lg border-0 font-mono text-[10.5px] font-semibold transition cursor-pointer">
                                {{ $synHour }}Z
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Bagian 2: Toolbar Editor --}}
            <div class="border-b border-slate-200/80 dark:border-slate-800 bg-gradient-to-r from-slate-50/80 via-sky-50/30 to-indigo-50/30 dark:from-slate-950/60 dark:via-sky-950/15 dark:to-indigo-950/15 px-4 py-2.5 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                    <span class="text-slate-700 dark:text-slate-200 text-xs font-bold" x-text="activeCatalog.title"></span>
                </div>

                <div class="flex items-center gap-1.5">
                    <button type="button"
                            @click="autoCompose()"
                            :disabled="generating || !canAutoCompose"
                            class="h-7.5 px-3 rounded-xl border-0 bg-gradient-to-r from-sky-500 to-cyan-500 hover:from-sky-400 hover:to-cyan-400 disabled:opacity-40 text-white text-[11.5px] font-semibold inline-flex items-center gap-1.5 shadow-2xs hover:shadow-sm hover:-translate-y-0.5 active:scale-95 transition-all cursor-pointer">
                        <span x-text="generating ? 'Mengambil...' : '⚡ Auto-Generate'"></span>
                    </button>

                    <button type="button"
                            @click="insertTemplate()"
                            class="h-7.5 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:border-sky-400 hover:bg-sky-50 dark:hover:bg-sky-950/40 hover:text-sky-700 dark:hover:text-sky-300 text-[11.5px] font-semibold inline-flex items-center transition-all cursor-pointer">
                        Template
                    </button>

                    <button type="button"
                            @click="applyWmoWrapper()"
                            x-show="hasContent"
                            class="h-7.5 px-3 rounded-xl border border-indigo-200 dark:border-indigo-800/70 bg-indigo-50/70 dark:bg-indigo-950/30 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-500 hover:text-white hover:border-indigo-500 text-[11.5px] font-semibold inline-flex items-center transition-all cursor-pointer">
                        Rapikan
                    </button>
                </div>
            </div>

            {{-- Bagian 3: Canvas Editor Sandi --}}
            <div class="bg-slate-50/70 dark:bg-slate-950/85 flex-1 flex flex-col">
                <textarea name="sandi_gts" rows="9" x-model="f.sandi_gts" required spellcheck="false"
                          placeholder="Ketik sandi bulletin WMO di sini..."
                          class="w-full flex-1 bg-transparent border-0 p-4 font-mono text-[13px] leading-relaxed text-slate-900 dark:text-emerald-300 placeholder:text-slate-400 dark:placeholder:text-slate-600 focus:outline-hidden resize-y"></textarea>

                <div x-show="!hasContent" class="px-4 pb-3.5 flex flex-wrap items-center gap-2 text-[11.5px]">
                    <span class="text-slate-400">Mulai cepat:</span>
                    <button type="button" x-show="canAutoCompose" @click="autoCompose()"
                            class="px-2.5 py-1 rounded-lg border border-sky-500/25 bg-sky-500/10 text-sky-700 dark:text-sky-300 hover:bg-sky-500 hover:text-white font-semibold transition cursor-pointer">
                        Ambil dari Data Observasi Stasiun
                    </button>
                    <button type="button" @click="insertTemplate()"
                            class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:border-sky-400 hover:text-sky-600 dark:hover:text-sky-300 font-medium transition cursor-pointer">
                        Isi Contoh Format <span class="font-mono font-bold" x-text="activeCatalog.code"></span>
                    </button>
                </div>
            </div>

            {{-- Footer Status Editor --}}
            <div class="border-t border-slate-200/80 dark:border-slate-800 bg-white/80 dark:bg-slate-900/80 px-4 py-2 text-[11px] text-slate-500 dark:text-slate-400 font-mono flex items-center justify-between">
                <span x-text="codeGroupCount + ' grup sandi · ' + f.sandi_gts.trim().length + ' karakter'"></span>
                <button type="button" x-show="hasContent" @click="f.sandi_gts = ''"
                        class="bg-transparent border-0 text-rose-500 hover:text-rose-400 font-sans text-[11px] font-semibold cursor-pointer">
                    Bersihkan
                </button>
            </div>
        </div>

        {{-- RIGHT SIDEBAR (KANAN): Ringkasan, Validasi, & Tombol Eksekusi --}}
        <aside class="gts-side-pane border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/95 shadow-2xs">
            <div class="h-1 w-full bg-gradient-to-r from-indigo-500 via-sky-500 to-emerald-400"></div>

            <div class="p-4 flex flex-col gap-3.5">

                {{-- Header Sidebar & Status API --}}
                <div class="flex items-center justify-between">
                    <span class="text-slate-600 dark:text-slate-300 text-[11px] font-bold uppercase tracking-wider">
                        Ringkasan &amp; Validasi
                    </span>
                    <span class="font-mono px-2.5 py-0.5 rounded-full text-[10px] font-semibold inline-flex items-center gap-1.5 border {{ $station['api_configured'] ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/25' : 'bg-amber-500/15 text-amber-700 dark:text-amber-300 border-amber-500/25' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $station['api_configured'] ? 'bg-emerald-500 animate-pulse' : 'bg-amber-500' }}"></span>
                        {{ $station['api_configured'] ? 'API Ready' : 'API Belum Diatur' }}
                    </span>
                </div>

                {{-- WMO Routing Heading Box --}}
                <div class="rounded-xl border border-sky-200/80 dark:border-sky-900/50 bg-gradient-to-br from-sky-50/70 via-white to-indigo-50/60 dark:from-slate-950 dark:via-sky-950/25 dark:to-indigo-950/25 p-3 flex items-center justify-between gap-2">
                    <div>
                        <div class="text-slate-500 dark:text-slate-400 text-[9.5px] font-bold uppercase tracking-wider">Header Routing WMO</div>
                        <div class="font-mono text-sky-600 dark:text-sky-400 text-sm font-extrabold mt-0.5" x-text="expectedWmoHeading"></div>
                    </div>
                    <button type="button"
                            @click="copyText(expectedWmoHeading, 'copiedHeading')"
                            class="px-2.5 py-1 rounded-lg border border-sky-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:border-sky-400 hover:text-sky-600 dark:hover:text-sky-300 text-[11px] font-semibold transition cursor-pointer"
                            x-text="copiedHeading ? '✓ Tersalin' : 'Salin'"></button>
                </div>

                {{-- Checklist Kesiapan Sandi --}}
                <div class="flex flex-col gap-2 text-[11.5px]">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500 dark:text-slate-400">Isi Sandi Observasi</span>
                        <span :class="hasContent ? 'text-emerald-600 dark:text-emerald-400 font-semibold' : 'text-amber-500 font-medium'"
                              x-text="hasContent ? codeGroupCount + ' grup siap' : 'Menunggu input'"></span>
                    </div>

                    <div class="flex items-center justify-between">
                        <span class="text-slate-500 dark:text-slate-400">Identitas Stasiun</span>
                        <span :class="hasStationId ? 'text-emerald-600 dark:text-emerald-400 font-semibold' : 'text-slate-400'"
                              x-text="hasStationId ? f.wmo_id + ' / ' + f.icao : 'Belum terdeteksi'"></span>
                    </div>

                    <div class="flex items-center justify-between">
                        <span class="text-slate-500 dark:text-slate-400">Header WMO</span>
                        <span :class="hasWmoHeader ? 'text-emerald-600 dark:text-emerald-400 font-semibold' : 'text-sky-600 dark:text-sky-400'"
                              x-text="hasWmoHeader ? 'Terpasang' : 'Otomatis saat simpan'"></span>
                    </div>

                    <div class="flex items-center justify-between">
                        <span class="text-slate-500 dark:text-slate-400">Tanda Akhir (=)</span>
                        <span :class="hasTerminator ? 'text-emerald-600 dark:text-emerald-400 font-semibold' : 'text-sky-600 dark:text-sky-400'"
                              x-text="hasTerminator ? 'Valid (=)' : 'Otomatis saat simpan'"></span>
                    </div>
                </div>

                {{-- Toggle Pratinjau Paket Transmisi ZCZC --}}
                <div class="border-t border-slate-100 dark:border-slate-800 pt-2.5">
                    <button type="button"
                            @click="showRawPacket = !showRawPacket"
                            class="w-full bg-transparent border-0 p-0 text-slate-600 dark:text-slate-300 hover:text-sky-600 dark:hover:text-sky-400 text-[11px] font-semibold flex items-center justify-between transition cursor-pointer">
                        <span>Pratinjau Paket Transmisi (ZCZC)</span>
                        <span class="text-sky-600 dark:text-sky-400" x-text="showRawPacket ? 'Sembunyikan' : 'Lihat'"></span>
                    </button>

                    <div x-show="showRawPacket" style="display: none;" class="mt-2">
                        <pre class="bg-slate-950 border border-slate-800 font-mono text-sky-300 p-2.5 rounded-xl text-[10.5px] leading-relaxed whitespace-pre-wrap break-all m-0"
                             x-text="livePacketPreview"></pre>
                        <div class="text-right mt-1">
                            <button type="button"
                                    @click="copyText(livePacketPreview, 'copiedPacket')"
                                    class="bg-transparent border-0 p-0 text-sky-600 dark:text-sky-400 hover:underline text-[11px] font-semibold cursor-pointer"
                                    x-text="copiedPacket ? '✓ Paket disalin' : 'Salin Paket Lengkap'"></button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Footer Aksi Transmisi --}}
            <div class="border-t border-slate-200/80 dark:border-slate-800 bg-gradient-to-r from-slate-50/80 via-sky-50/30 to-indigo-50/30 dark:from-slate-950/70 dark:via-sky-950/20 dark:to-indigo-950/20 p-3.5 flex flex-col gap-2">
                <button type="submit" name="send_immediately" value="1"
                        class="w-full h-9.5 px-3.5 rounded-xl border-0 bg-gradient-to-r from-sky-500 via-cyan-600 to-indigo-600 hover:from-sky-400 hover:via-cyan-500 hover:to-indigo-500 text-white text-xs font-bold inline-flex items-center justify-center gap-2 shadow-md shadow-sky-500/25 hover:shadow-lg hover:shadow-indigo-500/30 hover:-translate-y-0.5 active:scale-95 transition-all cursor-pointer">
                    <span>{{ $isEdit ? 'Simpan & Kirim Ulang' : 'Simpan & Kirim ke BMKG Satu' }}</span>
                </button>

                <div class="grid grid-cols-[1fr_auto] gap-2">
                    <button type="submit" name="send_immediately" value="0"
                            class="h-8.5 px-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:border-sky-400 hover:bg-sky-50 dark:hover:bg-slate-700 text-[11.5px] font-semibold inline-flex items-center justify-center transition-all cursor-pointer">
                        {{ $isEdit ? 'Simpan Saja' : 'Simpan ke Antrian' }}
                    </button>

                    <a href="{{ route('app.ops.gts') }}"
                       class="h-8.5 px-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/70 dark:bg-slate-900 text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-700 dark:hover:text-slate-200 text-[11.5px] font-semibold inline-flex items-center justify-center no-underline transition-all">
                        Batal
                    </a>
                </div>
            </div>
        </aside>

    </div>
</div>