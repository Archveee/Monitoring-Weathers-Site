@extends('layouts.app')

@section('title', 'Pengaturan Sistem')

@section('content')
<style>
    @keyframes sysFadeInUp {
        from { opacity: 0; transform: translateY(14px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes sysShimmer {
        0% { transform: translateX(-100%); }
        100% { transform: translateX(320%); }
    }
    .anim-fade-in {
        opacity: 0;
        animation: sysFadeInUp 0.45s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
    .anim-shimmer::after {
        content: "";
        position: absolute;
        inset: 0;
        width: 35%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.8), transparent);
        animation: sysShimmer 2.6s infinite linear;
    }
</style>

<div class="space-y-6 pb-10">

    {{-- Page Header Banner (Full Width & Neon Top Accent) --}}
    <div style="animation-delay: 0ms"
         class="anim-fade-in relative overflow-hidden rounded-2xl border border-sky-200/90 dark:border-cyan-500/25 bg-gradient-to-br from-white via-sky-50/70 to-indigo-50/80 dark:from-slate-900 dark:via-slate-900/95 dark:to-indigo-950/50 p-5 sm:p-6 shadow-sm dark:shadow-[0_0_35px_-12px_rgba(14,165,233,0.3)]">
        <div class="pointer-events-none absolute inset-x-0 top-0 h-[3px] overflow-hidden bg-gradient-to-r from-cyan-400 via-sky-500 via-indigo-500 to-fuchsia-500 shadow-[0_0_16px_rgba(34,211,238,0.75)] anim-shimmer"></div>
        <div class="pointer-events-none absolute -right-20 -top-20 h-64 w-64 rounded-full bg-cyan-500/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -left-20 -bottom-20 h-56 w-56 rounded-full bg-fuchsia-500/15 blur-3xl"></div>

        <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="min-w-0 space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full font-mono text-[11px] font-bold bg-cyan-500/15 text-cyan-700 dark:text-cyan-300 border border-cyan-500/35 shadow-[0_0_12px_rgba(34,211,238,0.2)]">
                        KONFIGURASI SISTEM
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full font-mono text-[11px] font-bold bg-fuchsia-500/15 text-fuchsia-700 dark:text-fuchsia-300 border border-fuchsia-500/30">
                        <span class="w-1.5 h-1.5 rounded-full bg-fuchsia-400 animate-pulse shadow-[0_0_8px_#e879f9]"></span>
                        ADMIN PRIVILEGE
                    </span>
                </div>

                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight bg-gradient-to-r from-slate-900 via-sky-800 to-indigo-900 dark:from-white dark:via-cyan-200 dark:to-indigo-200 bg-clip-text text-transparent">
                        Pengaturan Sistem
                    </h1>
                    <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">
                        Konfigurasi identitas stasiun, integrasi BMKG Satu / GTS, serta parameter stream kamera CCTV.
                    </p>
                </div>
            </div>

            <form action="{{ route('app.sys.settings.test-bmkgsatu') }}" method="POST"
                  onsubmit="const btn = this.querySelector('button'); btn.disabled = true; btn.querySelector('[data-icon]').classList.add('animate-spin'); btn.querySelector('[data-text]').textContent = 'Menguji Koneksi...';"
                  class="shrink-0">
                @csrf
                <button type="submit"
                        class="group inline-flex items-center gap-2 whitespace-nowrap rounded-xl border border-cyan-500/45 bg-white/95 dark:bg-slate-900/95 hover:bg-gradient-to-r hover:from-cyan-500 hover:to-sky-600 text-cyan-700 dark:text-cyan-300 hover:text-white px-4 py-2.5 text-xs font-bold shadow-xs dark:shadow-[0_0_20px_-4px_rgba(34,211,238,0.3)] hover:shadow-[0_0_25px_rgba(34,211,238,0.55)] hover:-translate-y-0.5 active:scale-95 disabled:opacity-60 transition-all duration-200 cursor-pointer">
                    <svg data-icon width="14" height="14" class="w-3.5 h-3.5 shrink-0 transition-transform duration-300 group-hover:rotate-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                    <span data-text>Tes Koneksi BMKG Satu</span>
                </button>
            </form>
        </div>
    </div>

    {{-- Flash Alerts dengan Smooth Fade Out --}}
    @if (session('success'))
        <div class="anim-fade-in flex items-center justify-between gap-3 rounded-2xl border border-emerald-500/40 bg-emerald-500/12 px-4 py-3 text-xs font-semibold text-emerald-800 dark:text-emerald-300 shadow-[0_0_20px_-6px_rgba(16,185,129,0.35)] transition-all duration-300">
            <div class="flex items-center gap-2.5">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping shrink-0"></span>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="dismissAlert(this)" class="text-emerald-600 dark:text-emerald-300 hover:opacity-70 font-bold text-sm cursor-pointer">&times;</button>
        </div>
    @endif

    @if (session('error'))
        <div class="anim-fade-in flex items-center justify-between gap-3 rounded-2xl border border-rose-500/40 bg-rose-500/12 px-4 py-3 text-xs font-semibold text-rose-800 dark:text-rose-300 shadow-[0_0_20px_-6px_rgba(244,63,94,0.35)] transition-all duration-300">
            <div class="flex items-center gap-2.5">
                <span class="w-2 h-2 rounded-full bg-rose-400 animate-ping shrink-0"></span>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" onclick="dismissAlert(this)" class="text-rose-600 dark:text-rose-300 hover:opacity-70 font-bold text-sm cursor-pointer">&times;</button>
        </div>
    @endif

    <form action="{{ route('app.sys.settings.update') }}" method="POST"
          onsubmit="const btn = document.getElementById('btn-save-settings'); btn.disabled = true; btn.querySelector('[data-save-icon]').classList.add('animate-spin'); btn.querySelector('[data-save-text]').textContent = 'Menyimpan Perubahan...';"
          class="space-y-6">
        @csrf
        @method('PUT')

        {{-- Card 1: Identitas Stasiun --}}
        <div style="animation-delay: 80ms"
             class="anim-fade-in group relative overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800/90 bg-white dark:bg-slate-900/95 p-5 sm:p-6 shadow-xs hover:border-cyan-400/70 dark:hover:border-cyan-500/50 hover:shadow-[0_10px_30px_-10px_rgba(6,182,212,0.22)] transition-all duration-300 space-y-5">
            <div class="pointer-events-none absolute inset-x-0 top-0 h-[2px] bg-gradient-to-r from-cyan-400 via-sky-500 to-indigo-500 opacity-85 group-hover:opacity-100"></div>

            <div class="flex items-center justify-between border-b border-slate-200/80 dark:border-slate-800 pb-3.5">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-cyan-500/20 to-sky-500/20 border border-cyan-500/35 text-cyan-600 dark:text-cyan-300 shadow-[0_0_16px_-3px_rgba(34,211,238,0.3)] flex items-center justify-center shrink-0">
                        <svg width="18" height="18" class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">Identitas Stasiun</h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Metadata resmi stasiun untuk header sandi SYNOP, METAR, dan laporan harian.</p>
                    </div>
                </div>
                <span class="hidden sm:inline-flex px-2.5 py-1 rounded-lg font-mono text-[10px] font-bold bg-cyan-500/10 border border-cyan-500/25 text-cyan-700 dark:text-cyan-300">
                    STATION METADATA
                </span>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-6">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama Stasiun</label>
                    <input type="text" name="settings[station_name]" value="{{ old('settings.station_name', $settings['station_name']) }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700/90 bg-slate-50/70 dark:bg-slate-950/85 px-3.5 py-2.5 text-sm text-slate-900 dark:text-slate-100 focus:border-cyan-400 focus:bg-white dark:focus:bg-slate-950 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Kode ICAO</label>
                    <input type="text" name="settings[station_icao]" value="{{ old('settings.station_icao', $settings['station_icao']) }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700/90 bg-slate-50/70 dark:bg-slate-950/85 px-3.5 py-2.5 font-mono text-sm uppercase text-slate-900 dark:text-cyan-200 focus:border-cyan-400 focus:bg-white dark:focus:bg-slate-950 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">WMO Station ID</label>
                    <input type="text" name="settings[station_wmo_id]" value="{{ old('settings.station_wmo_id', $settings['station_wmo_id']) }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700/90 bg-slate-50/70 dark:bg-slate-950/85 px-3.5 py-2.5 font-mono text-sm text-slate-900 dark:text-cyan-200 focus:border-cyan-400 focus:bg-white dark:focus:bg-slate-950 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
                </div>
            </div>
        </div>

        {{-- Card 2: Integrasi BMKG Satu & GTS --}}
        <div style="animation-delay: 160ms"
             class="anim-fade-in group relative overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800/90 bg-white dark:bg-slate-900/95 p-5 sm:p-6 shadow-xs hover:border-indigo-400/70 dark:hover:border-indigo-500/50 hover:shadow-[0_10px_30px_-10px_rgba(99,102,241,0.25)] transition-all duration-300 space-y-5">
            <div class="pointer-events-none absolute inset-x-0 top-0 h-[2px] bg-gradient-to-r from-indigo-500 via-sky-500 to-fuchsia-500 opacity-85 group-hover:opacity-100"></div>

            <div class="flex items-center justify-between border-b border-slate-200/80 dark:border-slate-800 pb-3.5">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-500/20 to-fuchsia-500/20 border border-indigo-500/35 text-indigo-600 dark:text-indigo-300 shadow-[0_0_16px_-3px_rgba(99,102,241,0.35)] flex items-center justify-center shrink-0">
                        <svg width="18" height="18" class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">Integrasi BMKG Satu &amp; GTS</h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Kredensial API portal pusat dan header transmisi buletin meteorologi GTS.</p>
                    </div>
                </div>
                <span class="hidden sm:inline-flex px-2.5 py-1 rounded-lg font-mono text-[10px] font-bold bg-indigo-500/10 border border-indigo-500/25 text-indigo-600 dark:text-indigo-300">
                    API &amp; GTS ROUTING
                </span>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-6">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">BMKG Satu Base URL</label>
                    <input type="url" name="settings[bmkgsatu_base_url]" value="{{ old('settings.bmkgsatu_base_url', $settings['bmkgsatu_base_url']) }}"
                           placeholder="https://bmkgsatu.bmkg.go.id"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700/90 bg-slate-50/70 dark:bg-slate-950/85 px-3.5 py-2.5 font-mono text-sm text-slate-900 dark:text-slate-100 focus:border-cyan-400 focus:bg-white dark:focus:bg-slate-950 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Username BMKG Satu</label>
                    <input type="text" name="settings[bmkgsatu_username]" value="{{ old('settings.bmkgsatu_username', $settings['bmkgsatu_username']) }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700/90 bg-slate-50/70 dark:bg-slate-950/85 px-3.5 py-2.5 text-sm text-slate-900 dark:text-slate-100 focus:border-cyan-400 focus:bg-white dark:focus:bg-slate-950 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                        Password <span class="font-normal text-slate-400">(opsional)</span>
                    </label>
                    <div class="relative">
                        <input type="password" id="pwd-bmkgsatu" name="settings[bmkgsatu_password]" value=""
                               placeholder="{{ !empty($settings['bmkgsatu_password']) ? '•••••••• (tersimpan)' : 'Masukkan password' }}"
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-700/90 bg-slate-50/70 dark:bg-slate-950/85 px-3.5 py-2.5 pr-10 text-sm text-slate-900 dark:text-slate-100 focus:border-cyan-400 focus:bg-white dark:focus:bg-slate-950 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
                        <button type="button" onclick="togglePasswordField('pwd-bmkgsatu', this)"
                                title="Tampilkan / Sembunyikan Password"
                                class="absolute inset-y-0 right-2 my-auto h-7 w-7 rounded-lg text-slate-400 hover:text-cyan-500 dark:hover:text-cyan-300 flex items-center justify-center transition cursor-pointer">
                            <svg width="16" height="16" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200/80 dark:border-indigo-500/20 bg-slate-50/70 dark:bg-slate-950/60 p-4">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-[11px] font-mono font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-300">
                        Header Buletin GTS (WMO Abbreviated Heading)
                    </span>
                    <span class="font-mono text-[10px] text-slate-400">TTAAii CCCC</span>
                </div>
                <div class="grid grid-cols-2 gap-3.5 md:grid-cols-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Heading SYNOP</label>
                        <input type="text" name="settings[gts_synop_heading]" value="{{ old('settings.gts_synop_heading', $settings['gts_synop_heading']) }}"
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 font-mono text-sm uppercase text-slate-900 dark:text-cyan-200 focus:border-cyan-400 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Heading METAR</label>
                        <input type="text" name="settings[gts_metar_heading]" value="{{ old('settings.gts_metar_heading', $settings['gts_metar_heading']) }}"
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 font-mono text-sm uppercase text-slate-900 dark:text-cyan-200 focus:border-cyan-400 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Heading WXREV</label>
                        <input type="text" name="settings[gts_wxrev_heading]" value="{{ old('settings.gts_wxrev_heading', $settings['gts_wxrev_heading']) }}"
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 font-mono text-sm uppercase text-slate-900 dark:text-cyan-200 focus:border-cyan-400 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Heading DCH</label>
                        <input type="text" name="settings[gts_dch_heading]" value="{{ old('settings.gts_dch_heading', $settings['gts_dch_heading']) }}"
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 font-mono text-sm uppercase text-slate-900 dark:text-cyan-200 focus:border-cyan-400 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
                    </div>
                </div>
            </div>
        </div>

        {{-- Card 3: Konfigurasi CCTV Stasiun --}}
        <div style="animation-delay: 240ms"
             class="anim-fade-in group relative overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800/90 bg-white dark:bg-slate-900/95 p-5 sm:p-6 shadow-xs hover:border-emerald-400/70 dark:hover:border-emerald-500/50 hover:shadow-[0_10px_30px_-10px_rgba(16,185,129,0.22)] transition-all duration-300 space-y-5">
            <div class="pointer-events-none absolute inset-x-0 top-0 h-[2px] bg-gradient-to-r from-emerald-400 via-cyan-400 to-sky-500 opacity-85 group-hover:opacity-100"></div>

            <div class="flex items-center justify-between border-b border-slate-200/80 dark:border-slate-800 pb-3.5">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-500/20 to-cyan-500/20 border border-emerald-500/35 text-emerald-600 dark:text-emerald-300 shadow-[0_0_16px_-3px_rgba(16,185,129,0.3)] flex items-center justify-center shrink-0">
                        <svg width="18" height="18" class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">Konfigurasi CCTV Stasiun</h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Endpoint snapshot HTTP/ISAPI kamera cuaca dan autentikasi NVR/IP Cam.</p>
                    </div>
                </div>
                <span class="hidden sm:inline-flex px-2.5 py-1 rounded-lg font-mono text-[10px] font-bold bg-emerald-500/10 border border-emerald-500/25 text-emerald-600 dark:text-emerald-300">
                    VISUAL TELEMETRY
                </span>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-4">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama Kamera 1</label>
                    <input type="text" name="settings[cctv_cam1_name]" value="{{ old('settings.cctv_cam1_name', $settings['cctv_cam1_name']) }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700/90 bg-slate-50/70 dark:bg-slate-950/85 px-3.5 py-2.5 text-sm text-slate-900 dark:text-slate-100 focus:border-cyan-400 focus:bg-white dark:focus:bg-slate-950 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
                </div>
                <div class="md:col-span-8">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">URL Snapshot Kamera 1</label>
                    <input type="url" name="settings[cctv_cam1_url]" value="{{ old('settings.cctv_cam1_url', $settings['cctv_cam1_url']) }}"
                           placeholder="http://192.168.x.x/ISAPI/Streaming/channels/101/picture"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700/90 bg-slate-50/70 dark:bg-slate-950/85 px-3.5 py-2.5 font-mono text-sm text-slate-900 dark:text-slate-100 focus:border-cyan-400 focus:bg-white dark:focus:bg-slate-950 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
                </div>
                <div class="md:col-span-4">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama Kamera 2</label>
                    <input type="text" name="settings[cctv_cam2_name]" value="{{ old('settings.cctv_cam2_name', $settings['cctv_cam2_name']) }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700/90 bg-slate-50/70 dark:bg-slate-950/85 px-3.5 py-2.5 text-sm text-slate-900 dark:text-slate-100 focus:border-cyan-400 focus:bg-white dark:focus:bg-slate-950 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
                </div>
                <div class="md:col-span-8">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">URL Snapshot Kamera 2</label>
                    <input type="url" name="settings[cctv_cam2_url]" value="{{ old('settings.cctv_cam2_url', $settings['cctv_cam2_url']) }}"
                           placeholder="http://192.168.x.x/ISAPI/Streaming/channels/201/picture"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700/90 bg-slate-50/70 dark:bg-slate-950/85 px-3.5 py-2.5 font-mono text-sm text-slate-900 dark:text-slate-100 focus:border-cyan-400 focus:bg-white dark:focus:bg-slate-950 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
                </div>
                <div class="md:col-span-6">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                        Username CCTV <span class="font-normal text-slate-400">(opsional)</span>
                    </label>
                    <input type="text" name="settings[cctv_username]" value="{{ old('settings.cctv_username', $settings['cctv_username']) }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700/90 bg-slate-50/70 dark:bg-slate-950/85 px-3.5 py-2.5 text-sm text-slate-900 dark:text-slate-100 focus:border-cyan-400 focus:bg-white dark:focus:bg-slate-950 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
                </div>
                <div class="md:col-span-6">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                        Password CCTV <span class="font-normal text-slate-400">(kosongkan jika tidak diubah)</span>
                    </label>
                    <div class="relative">
                        <input type="password" id="pwd-cctv" name="settings[cctv_password]" value=""
                               placeholder="{{ !empty($settings['cctv_password']) ? '•••••••• (tersimpan aman)' : 'Masukkan password' }}"
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-700/90 bg-slate-50/70 dark:bg-slate-950/85 px-3.5 py-2.5 pr-11 text-sm text-slate-900 dark:text-slate-100 focus:border-cyan-400 focus:bg-white dark:focus:bg-slate-950 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
                        <button type="button" onclick="togglePasswordField('pwd-cctv', this)"
                                title="Tampilkan / Sembunyikan Password"
                                class="absolute inset-y-0 right-2.5 my-auto h-7 w-7 rounded-lg text-slate-400 hover:text-cyan-500 dark:hover:text-cyan-300 flex items-center justify-center transition cursor-pointer">
                            <svg width="16" height="16" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Action Bar Simpan --}}
        <div style="animation-delay: 320ms"
             class="anim-fade-in flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-sky-200/80 dark:border-cyan-500/25 bg-white/90 dark:bg-slate-900/90 backdrop-blur-xs px-5 py-4 shadow-sm dark:shadow-[0_0_25px_-10px_rgba(14,165,233,0.25)]">
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                <span class="w-2 h-2 rounded-full bg-cyan-400 shadow-[0_0_8px_#22d3ee]"></span>
                <span>Pastikan seluruh URL dan heading sudah sesuai standar operasional sebelum menyimpan.</span>
            </div>
            <button id="btn-save-settings" type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-cyan-500 via-sky-500 to-indigo-600 hover:from-cyan-400 hover:via-sky-400 hover:to-indigo-500 px-6 py-2.5 text-xs font-bold text-white shadow-[0_0_22px_rgba(14,165,233,0.45)] hover:shadow-[0_0_30px_rgba(34,211,238,0.65)] hover:-translate-y-0.5 active:scale-95 disabled:opacity-60 transition-all duration-200 cursor-pointer">
                <svg data-save-icon width="15" height="15" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>
                </svg>
                <span data-save-text>Simpan Pengaturan</span>
            </button>
        </div>
    </form>
</div>

<script>
function togglePasswordField(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;
    const isPassword = input.type === 'password';
    input.type = isPassword ? 'text' : 'password';
    btn.classList.toggle('text-cyan-500', isPassword);
    btn.classList.toggle('dark:text-cyan-300', isPassword);
}

function dismissAlert(btn) {
    const alert = btn.closest('div');
    if (!alert) return;
    alert.style.opacity = '0';
    alert.style.transform = 'translateY(-6px)';
    setTimeout(() => alert.remove(), 250);
}
</script>
@endsection