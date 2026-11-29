@extends('layouts.app')

@section('title', 'TAF Verification')

@section('content')
@php
    $initialRefDate = now('UTC')->format('Y-m-d');
@endphp

<script>
    window.tafVerificationPage = function (initialIcao, initialDate) {
        const monthNames = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        const shortMonths = [
            'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
            'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
        ];
        const dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

        return {
            icaoCode: initialIcao || 'WITT',
            refDate: initialDate,
            datePickerOpen: false,
            calYear: Number((initialDate || '2026-01-01').split('-')[0]),
            calMonth: Number((initialDate || '2026-01-01').split('-')[1]) - 1,
            monthNames,
            dayNames,
            tafLines: 0,
            obsCount: 0,
            activeKpi: 0,
            kpiPaused: false,
            kpiTimer: null,

            init() {
                this.startKpiCycle();
                this.syncCounts();
            },
            startKpiCycle() {
                if (this.kpiTimer) clearInterval(this.kpiTimer);
                this.kpiTimer = setInterval(() => {
                    if (!this.kpiPaused) {
                        this.activeKpi = (this.activeKpi + 1) % 4;
                    }
                }, 1000);
            },
            get todayUtcStr() {
                const now = new Date();
                return `${now.getUTCFullYear()}-${String(now.getUTCMonth() + 1).padStart(2, '0')}-${String(now.getUTCDate()).padStart(2, '0')}`;
            },
            get formattedRefDate() {
                if (!this.refDate) return 'Pilih Tanggal';
                const [y, m, d] = this.refDate.split('-').map(Number);
                const dt = new Date(Date.UTC(y, (m || 1) - 1, d || 1));
                const dayLabel = dayNames[dt.getUTCDay()];
                return `${dayLabel}, ${String(d).padStart(2, '0')} ${shortMonths[(m || 1) - 1]} ${y}`;
            },
            get calendarDays() {
                const firstDay = new Date(Date.UTC(this.calYear, this.calMonth, 1)).getUTCDay();
                const daysInMonth = new Date(Date.UTC(this.calYear, this.calMonth + 1, 0)).getUTCDate();
                const prevMonthDays = new Date(Date.UTC(this.calYear, this.calMonth, 0)).getUTCDate();

                const cells = [];

                for (let i = firstDay - 1; i >= 0; i--) {
                    const day = prevMonthDays - i;
                    const dt = new Date(Date.UTC(this.calYear, this.calMonth - 1, day));
                    cells.push({
                        day,
                        iso: this.toIsoUtc(dt),
                        currentMonth: false
                    });
                }

                for (let d = 1; d <= daysInMonth; d++) {
                    const dt = new Date(Date.UTC(this.calYear, this.calMonth, d));
                    cells.push({
                        day: d,
                        iso: this.toIsoUtc(dt),
                        currentMonth: true
                    });
                }

                const remaining = 42 - cells.length;
                for (let d = 1; d <= remaining; d++) {
                    const dt = new Date(Date.UTC(this.calYear, this.calMonth + 1, d));
                    cells.push({
                        day: d,
                        iso: this.toIsoUtc(dt),
                        currentMonth: false
                    });
                }

                return cells;
            },
            toIsoUtc(dt) {
                return `${dt.getUTCFullYear()}-${String(dt.getUTCMonth() + 1).padStart(2, '0')}-${String(dt.getUTCDate()).padStart(2, '0')}`;
            },
            toggleDatePicker() {
                this.datePickerOpen = !this.datePickerOpen;
                if (this.datePickerOpen && this.refDate) {
                    const [y, m] = this.refDate.split('-').map(Number);
                    this.calYear = y;
                    this.calMonth = m - 1;
                }
            },
            prevMonth() {
                if (this.calMonth === 0) {
                    this.calMonth = 11;
                    this.calYear--;
                } else {
                    this.calMonth--;
                }
            },
            nextMonth() {
                if (this.calMonth === 11) {
                    this.calMonth = 0;
                    this.calYear++;
                } else {
                    this.calMonth++;
                }
            },
            selectDate(iso) {
                this.refDate = iso;
                const [y, m] = iso.split('-').map(Number);
                this.calYear = y;
                this.calMonth = m - 1;
                this.datePickerOpen = false;
            },
            stepDay(delta) {
                const [y, m, d] = (this.refDate || this.todayUtcStr).split('-').map(Number);
                const dt = new Date(Date.UTC(y, (m || 1) - 1, (d || 1) + delta));
                this.selectDate(this.toIsoUtc(dt));
            },
            setTodayUtc(offsetDays = 0) {
                const now = new Date();
                const dt = new Date(Date.UTC(now.getUTCFullYear(), now.getUTCMonth(), now.getUTCDate() + offsetDays));
                this.selectDate(this.toIsoUtc(dt));
            },
            syncCounts() {
                const tafEl = document.getElementById('tafRaw');
                const obsEl = document.getElementById('obsRaw');
                const tafVal = tafEl ? tafEl.value.trim() : '';
                const obsVal = obsEl ? obsEl.value.trim() : '';

                this.tafLines = tafVal ? tafVal.split(/\r?\n/).filter(Boolean).length : 0;
                this.obsCount = obsVal ? obsVal.split(/\r?\n/).filter(Boolean).length : 0;
            },
            clearInputs() {
                const tafEl = document.getElementById('tafRaw');
                const obsEl = document.getElementById('obsRaw');
                if (tafEl) tafEl.value = '';
                if (obsEl) obsEl.value = '';
                this.syncCounts();
            }
        };
    };
</script>

<div x-data="tafVerificationPage(@js(strtoupper($defaultIcao ?? 'WITT')), @js($initialRefDate))" class="space-y-6 pb-10">

    {{-- Page Header Banner --}}
    <div class="relative z-20 rounded-2xl border border-sky-200/80 dark:border-slate-800 bg-gradient-to-br from-white via-sky-50/50 to-indigo-50/60 dark:from-slate-900 dark:via-sky-950/25 dark:to-indigo-950/30 p-5 sm:p-6 shadow-xs">
        {{-- Decorative Background Layer --}}
        <div class="pointer-events-none absolute inset-0 overflow-hidden rounded-2xl">
            <div class="h-1 w-full bg-gradient-to-r from-sky-500 via-cyan-400 via-emerald-400 to-indigo-500 absolute top-0 left-0"></div>
            <div class="absolute -right-16 -top-16 h-56 w-56 rounded-full bg-sky-500/15 blur-3xl"></div>
            <div class="absolute -left-16 -bottom-16 h-48 w-48 rounded-full bg-indigo-500/15 blur-3xl"></div>
        </div>

        <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="min-w-0 space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full font-mono text-[11px] font-semibold bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-500/25"
                          x-text="'STASIUN · ' + (icaoCode || 'WITT')">
                        STASIUN · {{ strtoupper($defaultIcao ?? 'WITT') }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full font-mono text-[11px] font-semibold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        7 PARAMETER ICAO
                    </span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-mono font-semibold bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 border border-indigo-500/25">
                        FM-51 TAF / FM-15 METAR
                    </span>
                </div>

                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight bg-gradient-to-r from-slate-900 via-sky-900 to-indigo-900 dark:from-white dark:via-sky-200 dark:to-indigo-200 bg-clip-text text-transparent">
                        TAF Verification
                    </h1>
                    <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">
                        Verifikasi akurasi prakiraan cuaca bandar udara (TAF) terhadap observasi aktual METAR/SPECI <span class="font-mono font-semibold text-sky-600 dark:text-sky-400 whitespace-nowrap">(UTC)</span>
                    </p>
                </div>
            </div>

            {{-- Scrape Controls --}}
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <div class="inline-flex items-center rounded-xl border border-sky-200 dark:border-slate-700 bg-white/95 dark:bg-slate-800/90 px-3 py-1.5 shadow-2xs focus-within:border-sky-500 focus-within:ring-2 focus-within:ring-sky-500/20 transition-all">
                    <span class="text-[10px] font-mono font-bold uppercase tracking-wider text-slate-400 mr-2">ICAO</span>
                    <input type="text" id="icaoInput" value="{{ $defaultIcao ?? 'WITT' }}" maxlength="4"
                           @input="icaoCode = $event.target.value.toUpperCase()"
                           class="w-16 bg-transparent border-0 p-0 uppercase font-mono text-sm font-extrabold tracking-widest text-sky-700 dark:text-sky-300 placeholder:text-slate-400 focus:outline-hidden focus:ring-0"
                           placeholder="WITT">
                </div>

                <button type="button" id="btnScrape"
                        class="group inline-flex items-center gap-2 whitespace-nowrap rounded-xl bg-gradient-to-r from-sky-500 via-cyan-600 to-indigo-600 hover:from-sky-400 hover:via-cyan-500 hover:to-indigo-500 disabled:opacity-60 px-4 py-2.5 text-xs font-semibold text-white shadow-md shadow-sky-500/30 hover:shadow-lg hover:shadow-indigo-500/35 hover:-translate-y-0.5 active:scale-95 transition-all duration-200 cursor-pointer">
                    <svg width="14" height="14" class="w-3.5 h-3.5 shrink-0 transition-transform duration-300 group-hover:translate-y-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10"/></svg>
                    <span>Ambil Data BMKG</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Alert Status --}}
    <div id="alertBox" class="hidden rounded-2xl px-4 py-3 text-xs font-medium shadow-xs transition-all"></div>

    {{-- Form Input Workbench --}}
    <form id="verifyForm" action="{{ route('app.ops.taf.export') }}" method="POST"
          class="relative z-10 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/95 shadow-2xs">
        @csrf
        <input type="hidden" name="icao" id="formIcao" value="{{ $defaultIcao ?? 'WITT' }}">
        <input type="hidden" name="reference_date" id="refDate" :value="refDate">

        <div class="h-1 w-full rounded-t-2xl bg-gradient-to-r from-sky-500 via-cyan-400 to-indigo-500"></div>

        {{-- Form Toolbar Header --}}
        <div class="px-5 py-3.5 border-b border-slate-200/80 dark:border-slate-800/80 bg-gradient-to-r from-slate-50/80 via-white to-sky-50/40 dark:from-slate-900 dark:via-slate-900 dark:to-sky-950/20 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                <span class="text-xs font-bold text-slate-800 dark:text-slate-100">
                    Input Sandi Bulletin (TAF &amp; Observasi Aktual)
                </span>
            </div>

            <div class="flex items-center gap-2 text-[11px] font-mono">
                <span class="px-2.5 py-0.5 rounded-lg bg-sky-500/10 text-sky-700 dark:text-sky-300 border border-sky-500/20">
                    TAF: <strong x-text="tafLines">0</strong> baris
                </span>
                <span class="px-2.5 py-0.5 rounded-lg bg-indigo-500/10 text-indigo-700 dark:text-indigo-300 border border-indigo-500/20">
                    METAR/SPECI: <strong x-text="obsCount">0</strong> berita
                </span>
                <button type="button" x-show="tafLines > 0 || obsCount > 0" @click="clearInputs()" style="display: none;"
                        class="px-2 py-0.5 rounded-lg text-rose-600 dark:text-rose-400 hover:bg-rose-500/10 font-sans font-semibold transition cursor-pointer">
                    Bersihkan
                </button>
            </div>
        </div>

        <div class="p-5 space-y-4">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                {{-- Raw TAF --}}
                <div class="lg:col-span-2 flex flex-col">
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="tafRaw" class="text-xs font-bold text-slate-700 dark:text-slate-200">
                            Raw TAF (Terminal Aerodrome Forecast)
                        </label>
                        <span class="font-mono text-[10px] font-semibold text-sky-600 dark:text-sky-400">FM-51</span>
                    </div>
                    <textarea name="taf_raw" id="tafRaw" rows="4" required spellcheck="false"
                              @input="syncCounts()"
                              class="w-full flex-1 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/90 dark:bg-slate-950/90 p-3 font-mono text-xs leading-relaxed text-slate-900 dark:text-emerald-300 placeholder:text-slate-400 dark:placeholder:text-slate-600 hover:border-sky-400 focus:bg-white dark:focus:bg-slate-950 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-hidden transition-all"
                              placeholder="TAF WITT 270500Z 2706/2806 24010KT 9999 FEW018 ..."></textarea>
                </div>

                {{-- Custom UTC Date Picker Card --}}
                <div class="relative rounded-xl border border-sky-200/80 dark:border-slate-700/90 bg-gradient-to-br from-slate-50/90 via-white to-sky-50/50 dark:from-slate-950/80 dark:via-slate-900 dark:to-sky-950/25 p-3.5 flex flex-col justify-between"
                     @click.outside="datePickerOpen = false">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-bold text-slate-700 dark:text-slate-200">
                                Tanggal Referensi
                            </span>
                            <span class="px-2 py-0.5 rounded-full font-mono text-[10px] font-bold bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-500/25">
                                UTC
                            </span>
                        </div>

                        {{-- Interactive Date Trigger + Day Stepper --}}
                        <div class="flex items-center gap-1.5">
                            <button type="button" @click="stepDay(-1)" title="Mundur 1 Hari"
                                    class="w-9 h-10 shrink-0 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/90 text-slate-600 dark:text-slate-300 hover:border-sky-400 hover:bg-sky-50 dark:hover:bg-sky-950/50 hover:text-sky-600 dark:hover:text-sky-300 font-bold text-sm transition-all cursor-pointer">
                                &lsaquo;
                            </button>

                            <button type="button" @click="toggleDatePicker()"
                                    :class="datePickerOpen ? 'border-sky-500 ring-2 ring-sky-500/25' : 'border-slate-200 dark:border-slate-700 hover:border-sky-400'"
                                    class="flex-1 min-w-0 h-10 rounded-xl border bg-white dark:bg-slate-950 px-2.5 flex items-center justify-between gap-2 text-left shadow-2xs transition-all cursor-pointer">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-6 h-6 rounded-lg bg-sky-500/15 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                                        <svg width="13" height="13" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    </span>
                                    <div class="min-w-0 leading-tight">
                                        <div class="font-mono text-xs font-extrabold text-slate-900 dark:text-white truncate" x-text="formattedRefDate"></div>
                                        <div class="font-mono text-[10px] text-sky-600 dark:text-sky-400" x-text="refDate"></div>
                                    </div>
                                </div>
                                <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform duration-200" :class="datePickerOpen ? 'rotate-180 text-sky-500' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>

                            <button type="button" @click="stepDay(1)" title="Maju 1 Hari"
                                    class="w-9 h-10 shrink-0 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/90 text-slate-600 dark:text-slate-300 hover:border-sky-400 hover:bg-sky-50 dark:hover:bg-sky-950/50 hover:text-sky-600 dark:hover:text-sky-300 font-bold text-sm transition-all cursor-pointer">
                                &rsaquo;
                            </button>
                        </div>

                        {{-- Quick Date Presets --}}
                        <div class="mt-2 flex items-center gap-1.5">
                            <button type="button" @click="setTodayUtc(-1)"
                                    class="flex-1 py-1 rounded-lg border border-slate-200 dark:border-slate-700/80 bg-white/80 dark:bg-slate-800/70 hover:border-sky-400 hover:text-sky-600 dark:hover:text-sky-300 font-mono text-[10.5px] font-semibold text-slate-600 dark:text-slate-300 transition cursor-pointer">
                                Kemarin
                            </button>
                            <button type="button" @click="setTodayUtc(0)"
                                    :class="refDate === todayUtcStr
                                        ? 'bg-gradient-to-r from-sky-500 to-cyan-500 text-white border-transparent shadow-2xs'
                                        : 'bg-sky-500/10 text-sky-700 dark:text-sky-300 border-sky-500/25 hover:bg-sky-500 hover:text-white'"
                                    class="flex-1 py-1 rounded-lg border font-mono text-[10.5px] font-bold transition cursor-pointer">
                                Hari Ini
                            </button>
                            <button type="button" @click="setTodayUtc(1)"
                                    class="flex-1 py-1 rounded-lg border border-slate-200 dark:border-slate-700/80 bg-white/80 dark:bg-slate-800/70 hover:border-sky-400 hover:text-sky-600 dark:hover:text-sky-300 font-mono text-[10.5px] font-semibold text-slate-600 dark:text-slate-300 transition cursor-pointer">
                                Besok
                            </button>
                        </div>
                    </div>

                    <p class="text-[10.5px] text-slate-500 dark:text-slate-400 mt-2.5 leading-relaxed">
                        Resolusi tanggal validitas lintas bulan (<code class="font-mono text-sky-600 dark:text-sky-400">DDHH/DDHH</code>).
                    </p>

                    {{-- Custom Calendar Dropdown Popover --}}
                    <div x-show="datePickerOpen" x-transition.origin.top.right style="display: none;"
                         class="absolute right-0 top-full mt-2 w-72 rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-3.5 shadow-2xl shadow-slate-950/50 z-50">
                        <div class="h-1 w-full bg-gradient-to-r from-sky-500 via-cyan-400 to-indigo-500 rounded-full mb-3"></div>

                        {{-- Month / Year Header --}}
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <button type="button" @click="prevMonth()"
                                    class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:border-sky-400 hover:text-sky-600 dark:hover:text-sky-300 flex items-center justify-center font-bold transition cursor-pointer">
                                &lsaquo;
                            </button>

                            <div class="font-mono text-xs font-extrabold text-slate-900 dark:text-white tracking-tight">
                                <span x-text="monthNames[calMonth]"></span> <span class="text-sky-600 dark:text-sky-400" x-text="calYear"></span>
                            </div>

                            <button type="button" @click="nextMonth()"
                                    class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:border-sky-400 hover:text-sky-600 dark:hover:text-sky-300 flex items-center justify-center font-bold transition cursor-pointer">
                                &rsaquo;
                            </button>
                        </div>

                        {{-- Weekday Labels --}}
                        <div class="grid grid-cols-7 gap-1 text-center mb-1.5">
                            <template x-for="dName in dayNames" :key="dName">
                                <span class="font-mono text-[10px] font-bold uppercase text-slate-400" x-text="dName"></span>
                            </template>
                        </div>

                        {{-- Days Grid --}}
                        <div class="grid grid-cols-7 gap-1 text-center">
                            <template x-for="(cell, idx) in calendarDays" :key="idx">
                                <button type="button"
                                        @click="selectDate(cell.iso)"
                                        :class="{
                                            'bg-gradient-to-r from-sky-500 to-cyan-500 text-white font-extrabold shadow-sm': cell.iso === refDate,
                                            'ring-1 ring-emerald-500/60 text-emerald-600 dark:text-emerald-400 font-bold': cell.iso === todayUtcStr && cell.iso !== refDate,
                                            'text-slate-700 dark:text-slate-200 hover:bg-sky-500/15 hover:text-sky-600 dark:hover:text-sky-300 font-semibold': cell.currentMonth && cell.iso !== refDate && cell.iso !== todayUtcStr,
                                            'text-slate-400/60 dark:text-slate-600 hover:bg-slate-100 dark:hover:bg-slate-800': !cell.currentMonth && cell.iso !== refDate
                                        }"
                                        class="h-8 rounded-lg font-mono text-[11px] flex items-center justify-center transition-all cursor-pointer"
                                        x-text="cell.day">
                                </button>
                            </template>
                        </div>

                        {{-- Popover Footer --}}
                        <div class="mt-3 pt-2.5 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between">
                            <button type="button" @click="setTodayUtc(0)"
                                    class="text-[11px] font-mono font-bold text-sky-600 dark:text-sky-400 hover:underline cursor-pointer">
                                Hari Ini (UTC)
                            </button>
                            <button type="button" @click="datePickerOpen = false"
                                    class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-[11px] font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700 transition cursor-pointer">
                                Tutup
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Raw METAR / SPECI --}}
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="obsRaw" class="text-xs font-bold text-slate-700 dark:text-slate-200">
                        Raw METAR / SPECI (1 baris per berita observasi)
                    </label>
                    <span class="font-mono text-[10px] font-semibold text-indigo-600 dark:text-indigo-400">FM-15 / FM-16</span>
                </div>
                <textarea name="observations_raw" id="obsRaw" rows="6" required spellcheck="false"
                          @input="syncCounts()"
                          class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/90 dark:bg-slate-950/90 p-3 font-mono text-xs leading-relaxed text-slate-900 dark:text-sky-300 placeholder:text-slate-400 dark:placeholder:text-slate-600 hover:border-sky-400 focus:bg-white dark:focus:bg-slate-950 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-hidden transition-all"
                          placeholder="METAR WITT 270600Z 24008KT 9999 FEW018 30/24 Q1010=&#10;SPECI WITT 270630Z 25012KT 6000 TSRA FEW016CB BKN020 27/24 Q1009="></textarea>
            </div>
        </div>

        {{-- Action Footer --}}
        <div class="rounded-b-2xl px-5 py-3.5 border-t border-slate-200/80 dark:border-slate-800/80 bg-gradient-to-r from-slate-50/80 via-sky-50/30 to-indigo-50/30 dark:from-slate-950/60 dark:via-sky-950/15 dark:to-indigo-950/15 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5">
                <button type="button" id="btnVerify"
                        class="group inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-400 hover:to-teal-500 disabled:opacity-60 px-5 py-2.5 text-xs font-bold text-white shadow-md shadow-emerald-500/25 hover:shadow-lg hover:shadow-teal-500/30 hover:-translate-y-0.5 active:scale-95 transition-all duration-200 cursor-pointer">
                    <svg width="14" height="14" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Jalankan Verifikasi</span>
                </button>

                <button type="submit" id="btnExport"
                        class="group inline-flex items-center gap-2 rounded-xl border border-indigo-200 dark:border-indigo-800/70 bg-white dark:bg-slate-800 hover:border-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-950/50 hover:text-indigo-700 dark:hover:text-indigo-300 hover:shadow-md hover:-translate-y-0.5 active:scale-95 px-4 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200 shadow-2xs transition-all duration-200 cursor-pointer">
                    <svg width="14" height="14" class="w-3.5 h-3.5 text-indigo-500 shrink-0 transition-transform duration-200 group-hover:translate-y-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Export Excel (.xlsx)</span>
                </button>
            </div>

            <span class="text-[11px] font-mono text-slate-400">
                Skor: 1 (Sesuai) · 0 (Deviasi) · N/A
            </span>
        </div>
    </form>

    {{-- Hasil Verifikasi --}}
    <div id="resultSection" class="hidden space-y-6">

        {{-- 4 Harmonized Colorful KPI Cards (Presisi Sejajar + Auto-Hover Cycle 1 Detik) --}}
        <div @mouseenter="kpiPaused = true" @mouseleave="kpiPaused = false"
             class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 items-stretch">

            {{-- KPI 1 (Index 0): Akurasi Keseluruhan — Emerald / Teal Theme --}}
            <div @mouseenter="activeKpi = 0"
                 :class="activeKpi === 0
                    ? 'border-emerald-400 dark:border-emerald-500/70 -translate-y-1 shadow-lg shadow-emerald-500/15'
                    : 'border-emerald-200/80 dark:border-emerald-900/50 shadow-2xs'"
                 class="group relative overflow-hidden rounded-2xl border bg-gradient-to-br from-white via-white to-emerald-50/70 dark:from-slate-900 dark:via-slate-900 dark:to-emerald-950/30 p-4 transition-all duration-300 flex flex-col justify-between">
                <div :class="activeKpi === 0 ? 'opacity-100' : 'opacity-75'"
                     class="h-1 w-full bg-gradient-to-r from-emerald-400 to-teal-600 absolute top-0 left-0 transition-opacity duration-300"></div>

                <div class="flex items-center justify-between gap-2 pt-0.5 min-w-0">
                    <div class="flex items-center gap-2 min-w-0">
                        <span :class="activeKpi === 0 ? 'bg-emerald-500 text-white scale-105' : 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'"
                              class="w-6 h-6 rounded-lg shrink-0 flex items-center justify-center transition-all duration-300">
                            <svg width="13" height="13" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 truncate">
                            Akurasi Total
                        </span>
                    </div>
                    <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/20 whitespace-nowrap">
                        OVERALL
                    </span>
                </div>

                <div class="my-3 min-h-8 flex items-baseline justify-between gap-2 tabular-nums whitespace-nowrap overflow-hidden">
                    <div id="statOverall"
                         :class="activeKpi === 0 ? 'scale-105' : ''"
                         class="text-2xl font-extrabold font-mono tracking-tight text-emerald-600 dark:text-emerald-400 origin-left transition-transform duration-300">
                        0%
                    </div>
                    <span class="text-[11px] font-mono text-emerald-700/80 dark:text-emerald-300/80 truncate">skor ICAO</span>
                </div>

                <div class="space-y-2">
                    <div class="w-full h-1.5 rounded-full bg-emerald-100 dark:bg-slate-800 overflow-hidden">
                        <div id="statOverallBar" class="h-full rounded-full bg-gradient-to-r from-emerald-400 to-teal-500 transition-all duration-500" style="width: 0%"></div>
                    </div>
                    <div class="flex items-center justify-between gap-2 text-[11px] text-slate-500 dark:text-slate-400 tabular-nums whitespace-nowrap">
                        <span class="shrink-0">Ambang Target</span>
                        <strong class="font-mono font-semibold text-emerald-700 dark:text-emerald-300 shrink-0">&ge; 80.0%</strong>
                    </div>
                </div>
            </div>

            {{-- KPI 2 (Index 1): Total Slot Observasi — Sky / Cyan Theme --}}
            <div @mouseenter="activeKpi = 1"
                 :class="activeKpi === 1
                    ? 'border-sky-400 dark:border-sky-500/70 -translate-y-1 shadow-lg shadow-sky-500/15'
                    : 'border-sky-200/80 dark:border-sky-900/50 shadow-2xs'"
                 class="group relative overflow-hidden rounded-2xl border bg-gradient-to-br from-white via-white to-sky-50/70 dark:from-slate-900 dark:via-slate-900 dark:to-sky-950/30 p-4 transition-all duration-300 flex flex-col justify-between">
                <div :class="activeKpi === 1 ? 'opacity-100' : 'opacity-75'"
                     class="h-1 w-full bg-gradient-to-r from-sky-400 to-cyan-600 absolute top-0 left-0 transition-opacity duration-300"></div>

                <div class="flex items-center justify-between gap-2 pt-0.5 min-w-0">
                    <div class="flex items-center gap-2 min-w-0">
                        <span :class="activeKpi === 1 ? 'bg-sky-500 text-white scale-105' : 'bg-sky-500/15 text-sky-600 dark:text-sky-400'"
                              class="w-6 h-6 rounded-lg shrink-0 flex items-center justify-center transition-all duration-300">
                            <svg width="13" height="13" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                        </span>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 truncate">
                            Slot Observasi
                        </span>
                    </div>
                    <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-500/20 whitespace-nowrap">
                        METAR/SPECI
                    </span>
                </div>

                <div class="my-3 min-h-8 flex items-baseline justify-between gap-2 tabular-nums whitespace-nowrap overflow-hidden">
                    <div class="flex items-baseline gap-1.5">
                        <span id="statSlots"
                              :class="activeKpi === 1 ? 'scale-105' : ''"
                              class="text-2xl font-extrabold font-mono tracking-tight text-sky-600 dark:text-sky-400 origin-left transition-transform duration-300">
                            0
                        </span>
                        <span class="text-xs font-mono font-medium text-slate-500 dark:text-slate-400">slot</span>
                    </div>
                    <span class="text-[11px] font-mono text-sky-700/80 dark:text-sky-300/80 truncate">terverifikasi</span>
                </div>

                <div class="pt-2.5 border-t border-sky-100 dark:border-slate-800/80 flex items-center justify-between gap-2 text-[11px] tabular-nums whitespace-nowrap">
                    <span class="text-slate-500 dark:text-slate-400 shrink-0">Matriks Evaluasi</span>
                    <strong class="font-mono font-semibold text-sky-700 dark:text-sky-300 shrink-0">7 Param / Slot</strong>
                </div>
            </div>

            {{-- KPI 3 (Index 2): Periode Validitas TAF — Indigo / Purple Theme --}}
            <div @mouseenter="activeKpi = 2"
                 :class="activeKpi === 2
                    ? 'border-indigo-400 dark:border-indigo-500/70 -translate-y-1 shadow-lg shadow-indigo-500/15'
                    : 'border-indigo-200/80 dark:border-indigo-900/50 shadow-2xs'"
                 class="group relative overflow-hidden rounded-2xl border bg-gradient-to-br from-white via-white to-indigo-50/70 dark:from-slate-900 dark:via-slate-900 dark:to-indigo-950/30 p-4 transition-all duration-300 flex flex-col justify-between">
                <div :class="activeKpi === 2 ? 'opacity-100' : 'opacity-75'"
                     class="h-1 w-full bg-gradient-to-r from-indigo-500 to-purple-600 absolute top-0 left-0 transition-opacity duration-300"></div>

                <div class="flex items-center justify-between gap-2 pt-0.5 min-w-0">
                    <div class="flex items-center gap-2 min-w-0">
                        <span :class="activeKpi === 2 ? 'bg-indigo-500 text-white scale-105' : 'bg-indigo-500/15 text-indigo-600 dark:text-indigo-400'"
                              class="w-6 h-6 rounded-lg shrink-0 flex items-center justify-center transition-all duration-300">
                            <svg width="13" height="13" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 truncate">
                            Validitas TAF
                        </span>
                    </div>
                    <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 border border-indigo-500/20 whitespace-nowrap">
                        UTC
                    </span>
                </div>

                <div class="my-3 min-h-8 flex items-center justify-between gap-2 overflow-hidden">
                    <div id="statPeriod"
                         :class="activeKpi === 2 ? 'scale-[1.01]' : ''"
                         class="font-mono text-xs sm:text-[13px] font-extrabold text-indigo-700 dark:text-indigo-300 origin-left transition-transform duration-300 leading-snug">
                        -
                    </div>
                </div>

                <div class="pt-2.5 border-t border-indigo-100 dark:border-slate-800/80 flex items-center justify-between gap-2 text-[11px] tabular-nums whitespace-nowrap">
                    <span class="text-slate-500 dark:text-slate-400 shrink-0">Rentang Prakiraan</span>
                    <strong class="font-mono font-semibold text-indigo-700 dark:text-indigo-300 shrink-0">FM-51 Window</strong>
                </div>
            </div>

            {{-- KPI 4 (Index 3): Parameter Tertinggi — Amber / Orange Theme --}}
            <div @mouseenter="activeKpi = 3"
                 :class="activeKpi === 3
                    ? 'border-amber-400 dark:border-amber-500/70 -translate-y-1 shadow-lg shadow-amber-500/15'
                    : 'border-amber-200/80 dark:border-amber-900/50 shadow-2xs'"
                 class="group relative overflow-hidden rounded-2xl border bg-gradient-to-br from-white via-white to-amber-50/70 dark:from-slate-900 dark:via-slate-900 dark:to-amber-950/30 p-4 transition-all duration-300 flex flex-col justify-between">
                <div :class="activeKpi === 3 ? 'opacity-100' : 'opacity-75'"
                     class="h-1 w-full bg-gradient-to-r from-amber-400 to-orange-500 absolute top-0 left-0 transition-opacity duration-300"></div>

                <div class="flex items-center justify-between gap-2 pt-0.5 min-w-0">
                    <div class="flex items-center gap-2 min-w-0">
                        <span :class="activeKpi === 3 ? 'bg-amber-500 text-white scale-105' : 'bg-amber-500/15 text-amber-600 dark:text-amber-400'"
                              class="w-6 h-6 rounded-lg shrink-0 flex items-center justify-center transition-all duration-300">
                            <svg width="13" height="13" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                        </span>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 truncate">
                            Performa Terbaik
                        </span>
                    </div>
                    <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/20 whitespace-nowrap">
                        TOP PARAM
                    </span>
                </div>

                <div class="my-3 min-h-8 flex items-baseline justify-between gap-2 tabular-nums whitespace-nowrap overflow-hidden">
                    <div id="statBestParam"
                         :class="activeKpi === 3 ? 'scale-105' : ''"
                         class="text-xl font-extrabold font-mono tracking-tight text-amber-600 dark:text-amber-400 origin-left transition-transform duration-300 truncate">
                        —
                    </div>
                    <span id="statBestVal" class="text-xs font-mono font-bold text-amber-700 dark:text-amber-300 shrink-0">0%</span>
                </div>

                <div class="pt-2.5 border-t border-amber-100 dark:border-slate-800/80 flex items-center justify-between gap-2 text-[11px] tabular-nums whitespace-nowrap">
                    <span class="text-slate-500 dark:text-slate-400 shrink-0">Standar Evaluasi</span>
                    <strong class="font-mono font-semibold text-amber-700 dark:text-amber-300 shrink-0">ICAO Annex 3</strong>
                </div>
            </div>
        </div>

        {{-- Chart Akurasi 7 Parameter --}}
        <div class="relative overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/95 p-5 shadow-2xs">
            <div class="h-1 w-full bg-gradient-to-r from-sky-500 via-emerald-400 to-indigo-500 absolute top-0 left-0"></div>

            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">Akurasi per Parameter Meteorologi (%)</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Perbandingan tingkat kesesuaian TAF terhadap observasi untuk masing-masing unsur cuaca</p>
                </div>
                <span class="px-2.5 py-0.5 rounded-full font-mono text-[10px] font-semibold bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-500/20">
                    DIR · SPD · GUST · VIS · WX · CLD · CEIL
                </span>
            </div>

            <div class="h-64">
                <canvas id="accuracyChart"></canvas>
            </div>
        </div>

        {{-- Tabel Detail per Slot --}}
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 overflow-hidden shadow-2xs">
            <div class="px-5 py-3.5 border-b border-slate-200/80 dark:border-slate-800/80 bg-gradient-to-r from-slate-50/80 via-white to-sky-50/40 dark:from-slate-900 dark:via-slate-900 dark:to-sky-950/20 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span class="font-bold text-slate-900 dark:text-white text-xs">
                        Detail Skor per Slot Observasi
                    </span>
                </div>
                <div class="flex items-center gap-2 text-[10px] font-mono">
                    <span class="px-2 py-0.5 rounded bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 font-bold">1 = Sesuai</span>
                    <span class="px-2 py-0.5 rounded bg-rose-500/15 text-rose-700 dark:text-rose-300 font-bold">0 = Deviasi</span>
                    <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400">N/A = Tidak Diuji</span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-xs text-left border-collapse tabular-nums">
                    <thead>
                        <tr class="bg-gradient-to-r from-slate-100/90 via-sky-50/70 to-indigo-50/70 dark:from-slate-950/80 dark:via-sky-950/30 dark:to-indigo-950/30 text-slate-600 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800 text-[11px] uppercase tracking-wider font-bold">
                            <th class="px-4 py-3 whitespace-nowrap text-sky-700 dark:text-sky-300">Waktu (UTC)</th>
                            <th class="px-3 py-3 whitespace-nowrap">Tipe</th>
                            <th class="px-3 py-3 min-w-[260px]">Raw Observasi</th>
                            <th class="px-2.5 py-3 text-center whitespace-nowrap">Dir</th>
                            <th class="px-2.5 py-3 text-center whitespace-nowrap">Spd</th>
                            <th class="px-2.5 py-3 text-center whitespace-nowrap">Gust</th>
                            <th class="px-2.5 py-3 text-center whitespace-nowrap">Vis</th>
                            <th class="px-2.5 py-3 text-center whitespace-nowrap">Wx</th>
                            <th class="px-2.5 py-3 text-center whitespace-nowrap">Cld</th>
                            <th class="px-3 py-3 text-center whitespace-nowrap">Ceil</th>
                        </tr>
                    </thead>
                    <tbody id="slotsTableBody" class="divide-y divide-slate-200/70 dark:divide-slate-800/70"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
    const icaoInput = document.getElementById('icaoInput');
    const formIcao = document.getElementById('formIcao');
    const alertBox = document.getElementById('alertBox');
    const btnScrape = document.getElementById('btnScrape');
    const btnVerify = document.getElementById('btnVerify');
    let chartInstance = null;

    icaoInput.addEventListener('input', () => {
        formIcao.value = icaoInput.value.toUpperCase();
    });

    function showAlert(msg, type = 'info') {
        const themes = {
            error: {
                cls: 'flex items-center gap-2.5 rounded-2xl border border-rose-500/40 bg-gradient-to-r from-rose-500/15 to-orange-500/10 px-4 py-3 text-xs font-medium text-rose-800 dark:text-rose-200 shadow-xs',
                badge: 'bg-rose-500',
                icon: '!'
            },
            success: {
                cls: 'flex items-center gap-2.5 rounded-2xl border border-emerald-500/40 bg-gradient-to-r from-emerald-500/15 to-teal-500/10 px-4 py-3 text-xs font-medium text-emerald-800 dark:text-emerald-200 shadow-xs',
                badge: 'bg-emerald-500',
                icon: '✓'
            },
            info: {
                cls: 'flex items-center gap-2.5 rounded-2xl border border-sky-500/40 bg-gradient-to-r from-sky-500/15 to-cyan-500/10 px-4 py-3 text-xs font-medium text-sky-800 dark:text-sky-200 shadow-xs',
                badge: 'bg-sky-500',
                icon: 'i'
            }
        };
        const t = themes[type] || themes.info;
        alertBox.className = t.cls;
        alertBox.innerHTML = `<span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full ${t.badge} text-white text-[11px] font-bold shadow-xs">${t.icon}</span><span>${msg}</span>`;
        alertBox.classList.remove('hidden');
    }

    function badgeScore(val) {
        if (val === 1) {
            return '<span class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30 font-mono text-[11px] font-bold">1</span>';
        }
        if (val === 0) {
            return '<span class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-500/30 font-mono text-[11px] font-bold">0</span>';
        }
        return '<span class="font-mono text-[10.5px] text-slate-400">N/A</span>';
    }

    // 1. Scrape BMKG Aviation
    btnScrape.addEventListener('click', async () => {
        const icao = icaoInput.value.trim().toUpperCase();
        if (icao.length !== 4) return showAlert('Kode ICAO harus 4 huruf (misal: WITT).', 'error');

        btnScrape.disabled = true;
        showAlert(`Mengambil data TAF & METAR/SPECI terbaru untuk ${icao} dari BMKG Aviation...`, 'info');
        try {
            const res = await fetch('{{ route('app.ops.taf.scrape') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ icao })
            });
            const json = await res.json();
            if (!res.ok || json.success === false || json.status === 'error') {
                throw new Error(json.message || 'Gagal mengambil data.');
            }

            const payloadData = json?.data ?? json ?? {};
            const tafs = Array.isArray(payloadData.tafs)
                ? payloadData.tafs
                : (payloadData.taf ? [payloadData.taf] : []);
            const observations = Array.isArray(payloadData.observations)
                ? payloadData.observations
                : [];

            if (tafs.length) {
                const tafEl = document.getElementById('tafRaw');
                tafEl.value = tafs[0];
                tafEl.dispatchEvent(new Event('input'));
            }
            if (observations.length) {
                const obsEl = document.getElementById('obsRaw');
                obsEl.value = observations.join('\n');
                obsEl.dispatchEvent(new Event('input'));
            }

            if (!tafs.length && !observations.length) {
                showAlert(`Tidak ditemukan data TAF atau METAR/SPECI aktif untuk ${icao}.`, 'error');
            } else {
                showAlert(`Berhasil mengambil ${tafs.length} TAF dan ${observations.length} METAR/SPECI untuk ${icao}.`, 'success');
            }
        } catch (err) {
            showAlert(err.message, 'error');
        } finally {
            btnScrape.disabled = false;
        }
    });

    // 2. Jalankan Verifikasi
    btnVerify.addEventListener('click', async () => {
        const payload = {
            icao: icaoInput.value.trim().toUpperCase(),
            taf_raw: document.getElementById('tafRaw').value,
            observations_raw: document.getElementById('obsRaw').value,
            reference_date: document.getElementById('refDate').value
        };

        btnVerify.disabled = true;
        showAlert('Menghitung skor verifikasi 7 parameter ICAO...', 'info');
        try {
            const res = await fetch('{{ route('app.ops.taf.verify') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify(payload)
            });
            const json = await res.json();
            if (!res.ok || json.success === false || json.status === 'error') {
                throw new Error(json.message || 'Validasi gagal.');
            }

            const d = json?.data ?? json;
            const overall = Number(d.summary.overall_accuracy ?? 0);
            document.getElementById('resultSection').classList.remove('hidden');
            document.getElementById('statOverall').textContent = `${overall}%`;
            document.getElementById('statOverallBar').style.width = `${Math.min(100, Math.max(0, overall))}%`;
            document.getElementById('statSlots').textContent = d.summary.total_slots;
            document.getElementById('statPeriod').textContent = `${d.taf.valid_from} s/d ${d.taf.valid_to}`;

            // Render Tabel
            const tbody = document.getElementById('slotsTableBody');
            tbody.innerHTML = d.slots.map(s => {
                const typeBadge = s.obs_type === 'SPECI'
                    ? 'bg-amber-500/15 text-amber-700 dark:text-amber-300 border-amber-500/30'
                    : 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/30';

                return `
                    <tr class="group hover:bg-gradient-to-r hover:from-sky-500/10 hover:via-cyan-500/5 hover:to-transparent dark:hover:from-sky-500/15 dark:hover:via-cyan-500/10 dark:hover:to-transparent transition-all duration-150">
                        <td class="px-4 py-3 whitespace-nowrap font-mono font-bold text-slate-900 dark:text-white border-l-2 border-transparent group-hover:border-sky-500 group-hover:text-sky-600 dark:group-hover:text-sky-300 transition-colors">
                            ${s.observed_at}
                        </td>
                        <td class="px-3 py-3 whitespace-nowrap">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md font-mono text-[10px] font-bold border ${typeBadge}">
                                ${s.obs_type}
                            </span>
                            ${s.is_correction ? '<span class="ml-1 px-1.5 py-0.5 rounded bg-amber-500/20 text-amber-700 dark:text-amber-300 font-mono text-[9.5px] font-bold">COR</span>' : ''}
                        </td>
                        <td class="px-3 py-3">
                            <code class="block font-mono text-[11px] leading-relaxed text-slate-800 dark:text-slate-200 bg-slate-100/90 dark:bg-slate-950/90 border border-slate-200/80 dark:border-slate-800 group-hover:border-sky-500/30 rounded-lg px-2.5 py-1 break-all transition-colors">
                                ${s.obs_raw}
                            </code>
                        </td>
                        <td class="px-2.5 py-3 text-center">${badgeScore(s.scores.wind_dir)}</td>
                        <td class="px-2.5 py-3 text-center">${badgeScore(s.scores.wind_speed)}</td>
                        <td class="px-2.5 py-3 text-center">${badgeScore(s.scores.wind_gust)}</td>
                        <td class="px-2.5 py-3 text-center">${badgeScore(s.scores.visibility)}</td>
                        <td class="px-2.5 py-3 text-center">${badgeScore(s.scores.precipitation)}</td>
                        <td class="px-2.5 py-3 text-center">${badgeScore(s.scores.cloud)}</td>
                        <td class="px-3 py-3 text-center">${badgeScore(s.scores.ceiling)}</td>
                    </tr>
                `;
            }).join('');

            // Hitung Parameter Terbaik untuk KPI ke-4
            const labels = ['Wind Dir', 'Wind Spd', 'Wind Gust', 'Visibility', 'Precip', 'Cloud', 'Ceiling'];
            const keys = ['wind_dir', 'wind_speed', 'wind_gust', 'visibility', 'precipitation', 'cloud', 'ceiling'];
            const values = keys.map(k => d.summary.parameter_accuracy[k] ?? 0);

            let bestIdx = 0;
            values.forEach((v, idx) => {
                if (v > values[bestIdx]) bestIdx = idx;
            });
            document.getElementById('statBestParam').textContent = labels[bestIdx] || '—';
            document.getElementById('statBestVal').textContent = `${values[bestIdx] ?? 0}%`;

            // Render Chart.js (Dark/Light Mode Adaptive)
            const isDark = document.documentElement.classList.contains('dark');
            const tickColor = isDark ? '#94a3b8' : '#475569';
            const gridColor = isDark ? 'rgba(148, 163, 184, 0.12)' : 'rgba(148, 163, 184, 0.2)';

            if (chartInstance) chartInstance.destroy();
            chartInstance = new Chart(document.getElementById('accuracyChart'), {
                type: 'bar',
                data: {
                    labels,
                    datasets: [{
                        label: 'Akurasi (%)',
                        data: values,
                        backgroundColor: [
                            'rgba(14, 165, 233, 0.85)',
                            'rgba(6, 182, 212, 0.85)',
                            'rgba(99, 102, 241, 0.85)',
                            'rgba(16, 185, 129, 0.85)',
                            'rgba(20, 184, 166, 0.85)',
                            'rgba(245, 158, 11, 0.85)',
                            'rgba(139, 92, 246, 0.85)'
                        ],
                        borderRadius: 8,
                        maxBarThickness: 46
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => ` Akurasi: ${ctx.parsed.y}%`
                            }
                        }
                    },
                    scales: {
                        x: {
                            ticks: { color: tickColor, font: { family: 'monospace', weight: 'bold', size: 11 } },
                            grid: { display: false }
                        },
                        y: {
                            beginAtZero: true,
                            max: 100,
                            ticks: { color: tickColor, font: { family: 'monospace', size: 11 }, callback: (v) => v + '%' },
                            grid: { color: gridColor }
                        }
                    }
                }
            });

            showAlert('Verifikasi TAF selesai dijalankan.', 'success');
        } catch (err) {
            showAlert(err.message, 'error');
        } finally {
            btnVerify.disabled = false;
        }
    });
});
</script>
@endsection
