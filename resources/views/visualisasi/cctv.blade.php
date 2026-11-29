@extends('layouts.app')

@section('title', 'CCTV Stasiun')

@section('content')
<style>
    @keyframes cctvFadeInUp {
        from { opacity: 0; transform: translateY(14px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes cctvRunSweep {
        0% { transform: translateX(-100%); }
        100% { transform: translateX(300%); }
    }
    @keyframes cctvHeartbeat5s {
        0% { width: 0%; }
        100% { width: 100%; }
    }
    .anim-fade-in {
        opacity: 0;
        animation: cctvFadeInUp 0.45s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
    .anim-sweep::after {
        content: "";
        position: absolute;
        inset: 0;
        width: 38%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.5), transparent);
        animation: cctvRunSweep 2.8s infinite linear;
    }
    .anim-heartbeat-5s {
        animation: cctvHeartbeat5s 5s linear infinite;
    }
</style>

<div class="space-y-6 pb-10">

    {{-- Page Header Banner --}}
    <div style="animation-delay: 0ms"
         class="anim-fade-in relative overflow-hidden rounded-2xl border border-sky-200/80 dark:border-slate-800 bg-gradient-to-br from-white via-sky-50/50 to-indigo-50/60 dark:from-slate-900 dark:via-sky-950/25 dark:to-indigo-950/30 p-5 sm:p-6 shadow-xs">
        <div class="relative overflow-hidden h-1 w-full bg-gradient-to-r from-sky-500 via-cyan-400 via-emerald-400 to-indigo-500 absolute top-0 left-0 anim-sweep"></div>
        <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-sky-500/15 blur-3xl"></div>
        <div class="pointer-events-none absolute -left-16 -bottom-16 h-48 w-48 rounded-full bg-indigo-500/15 blur-3xl"></div>

        <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="min-w-0 space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full font-mono text-[11px] font-semibold bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-500/25">
                        VISUAL TELEMETRY
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full font-mono text-[11px] font-semibold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                        SNAPSHOT 5S · AWS 30S
                    </span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-mono font-semibold bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 border border-indigo-500/25">
                        {{ count($cameras) }} KAMERA AKTIF
                    </span>
                </div>

                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight bg-gradient-to-r from-slate-900 via-sky-900 to-indigo-900 dark:from-white dark:via-sky-200 dark:to-indigo-200 bg-clip-text text-transparent">
                        CCTV Stasiun
                    </h1>
                    <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">
                        Pemantauan visual cuaca langsung dengan overlay parameter sensor AWS secara real-time.
                    </p>
                </div>
            </div>

            {{-- Live Telemetry Clock & Running 5s Pulse Bar --}}
            <div class="shrink-0">
                <div class="relative overflow-hidden rounded-xl border border-slate-800 bg-slate-950 px-4 py-2.5 shadow-md">
                    <div class="flex items-center gap-2.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping shrink-0"></span>
                        <div class="font-mono text-xs font-bold text-emerald-400 tracking-wide" id="cctv-clock">
                            {{ $weather['updated_utc'] }} | {{ $weather['updated_wib'] }}
                        </div>
                    </div>
                    <div class="mt-2 h-0.5 w-full rounded-full bg-slate-800 overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-emerald-400 via-cyan-400 to-sky-500 anim-heartbeat-5s"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Grid Kamera CCTV --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        @foreach ($cameras as $cam)
            @php
                $delayMs = 80 + ($loop->index * 100);
                $isConfigured = !empty($cam['url']);
            @endphp
            <div style="animation-delay: {{ $delayMs }}ms"
                 class="anim-fade-in group relative overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-950 shadow-sm hover:border-sky-400/80 dark:hover:border-sky-500/60 hover:shadow-xl hover:shadow-sky-500/10 hover:-translate-y-1 transition-all duration-300">
                <div class="h-1 w-full bg-gradient-to-r {{ $isConfigured ? 'from-emerald-400 via-cyan-400 to-sky-500' : 'from-slate-600 to-slate-700' }} absolute top-0 left-0 z-10"></div>

                {{-- Camera Top Bar --}}
                <div class="flex items-center justify-between gap-3 border-b border-slate-800/90 bg-slate-900/95 px-4 py-3 text-white pt-3.5">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="px-2 py-0.5 rounded-md font-mono text-[10px] font-bold bg-sky-500/15 text-sky-300 border border-sky-500/25 shrink-0">
                            CAM-{{ str_pad((string) $cam['id'], 2, '0', STR_PAD_LEFT) }}
                        </span>
                        <span class="truncate text-sm font-extrabold tracking-tight group-hover:text-sky-300 transition-colors">
                            {{ $cam['name'] }}
                        </span>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        @if ($isConfigured)
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/30 bg-emerald-500/15 px-2.5 py-0.5 font-mono text-[10.5px] font-bold text-emerald-400">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 animate-ping"></span>
                                LIVE
                            </span>
                            <button type="button"
                                    onclick="openCctvFullscreen(this)"
                                    title="Perbesar Tampilan Kamera"
                                    class="w-7 h-7 rounded-lg border border-slate-700 bg-slate-800/80 text-slate-300 hover:border-sky-400 hover:text-sky-300 flex items-center justify-center transition cursor-pointer">
                                <svg width="13" height="13" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/></svg>
                            </button>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-700 bg-slate-800 px-2.5 py-0.5 font-mono text-[10.5px] font-bold text-slate-400">
                                <span class="h-1.5 w-1.5 rounded-full bg-slate-500"></span>
                                OFFLINE
                            </span>
                        @endif
                    </div>
                </div>

                {{-- Viewport 16:9 --}}
                <div class="relative aspect-video bg-black flex items-center justify-center overflow-hidden group/feed">
                    @if ($isConfigured)
                        <img src="{{ route('app.vis.cctv.snapshot', $cam['id']) }}"
                             data-cctv-feed="{{ route('app.vis.cctv.snapshot', $cam['id']) }}"
                             data-cam-name="{{ $cam['name'] }}"
                             alt="{{ $cam['name'] }}"
                             class="h-full w-full object-cover transition-all duration-300 ease-out group-hover/feed:scale-[1.015]">

                        {{-- Viewfinder Corner Reticles on Hover --}}
                        <div class="pointer-events-none absolute top-3 left-3 w-4 h-4 border-t-2 border-l-2 border-sky-400/60 opacity-0 group-hover/feed:opacity-100 transition-opacity duration-300"></div>
                        <div class="pointer-events-none absolute top-3 right-3 w-4 h-4 border-t-2 border-r-2 border-sky-400/60 opacity-0 group-hover/feed:opacity-100 transition-opacity duration-300"></div>
                    @else
                        <div class="p-6 text-center max-w-md space-y-2.5">
                            <div class="w-11 h-11 rounded-2xl bg-slate-900 border border-slate-800 text-slate-400 flex items-center justify-center mx-auto">
                                <svg width="20" height="20" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                            </div>
                            <div class="text-xs font-semibold text-slate-300">
                                URL Kamera Belum Dikonfigurasi
                            </div>
                            <p class="text-[11px] leading-relaxed text-slate-400">
                                Atur alamat stream/snapshot di menu <strong class="text-slate-200">Pengaturan Sistem</strong> dengan key
                                <code class="px-1.5 py-0.5 rounded bg-slate-900 border border-slate-700 font-mono text-sky-300">cctv_cam{{ $cam['id'] }}_url</code>.
                            </p>
                        </div>
                    @endif

                    {{-- Live Weather HUD Overlay --}}
                    <div data-hud-bar
                         class="absolute bottom-3 left-3 right-3 grid grid-cols-2 sm:grid-cols-4 gap-2 rounded-xl border border-white/10 bg-slate-950/80 px-3 py-2 text-[11px] text-white backdrop-blur-md shadow-lg transition-all duration-300 group-hover:border-sky-400/30">
                        <div class="flex items-center justify-between sm:justify-start gap-1.5 rounded-lg bg-white/[0.04] px-2 py-1">
                            <span class="text-slate-400">Suhu:</span>
                            <span class="font-mono font-bold text-amber-300">
                                <strong data-wx="temperature">{{ $weather['temperature'] }}</strong> °C
                            </span>
                        </div>

                        <div class="flex items-center justify-between sm:justify-start gap-1.5 rounded-lg bg-white/[0.04] px-2 py-1">
                            <span class="text-slate-400">RH:</span>
                            <span class="font-mono font-bold text-sky-300">
                                <strong data-wx="humidity">{{ $weather['humidity'] }}</strong> %
                            </span>
                        </div>

                        <div class="flex items-center justify-between sm:justify-start gap-1.5 rounded-lg bg-white/[0.04] px-2 py-1">
                            <span class="text-slate-400">Angin:</span>
                            <span class="font-mono font-bold text-emerald-300">
                                <strong data-wx="wind_dir">{{ $weather['wind_dir'] }}</strong>°/<strong data-wx="wind_speed">{{ $weather['wind_speed'] }}</strong>kt
                            </span>
                        </div>

                        <div class="flex items-center justify-between sm:justify-start gap-1.5 rounded-lg bg-white/[0.04] px-2 py-1">
                            <span class="text-slate-400">QNH:</span>
                            <span class="font-mono font-bold text-indigo-300">
                                <strong data-wx="qnh">{{ $weather['qnh'] }}</strong> hPa
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

{{-- Modal Fullscreen CCTV (Smooth Fade In / Out) --}}
<div id="cctvFullscreenModal" onclick="if (event.target === this) closeCctvFullscreen()"
     class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/85 backdrop-blur-xs p-4 opacity-0 pointer-events-none transition-opacity duration-200 ease-out">
    <div id="cctvFullscreenDialog"
         class="relative overflow-hidden w-full max-w-5xl rounded-2xl border border-slate-700/80 bg-slate-950 shadow-2xl scale-95 transition-transform duration-200 ease-out">
        <div class="h-1 w-full bg-gradient-to-r from-emerald-400 via-cyan-400 to-sky-500"></div>

        <div class="flex items-center justify-between gap-3 border-b border-slate-800 px-5 py-3.5">
            <div class="flex items-center gap-2.5">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                <h3 id="cctvFullscreenTitle" class="text-sm sm:text-base font-extrabold text-white">CCTV Stasiun</h3>
            </div>
            <button type="button" onclick="closeCctvFullscreen()"
                    class="w-8 h-8 rounded-xl border border-slate-700 bg-slate-800 text-slate-300 hover:text-rose-400 hover:border-rose-500/40 flex items-center justify-center text-base font-bold transition cursor-pointer">
                &times;
            </button>
        </div>

        <div class="bg-black flex items-center justify-center">
            <img id="cctvFullscreenImg" src="" alt="CCTV Fullscreen" class="max-h-[80vh] w-full object-contain">
        </div>
    </div>
</div>

<script>
let activeFullscreenFeed = null;

function openCctvFullscreen(btn) {
    const card = btn.closest('.group');
    const img = card?.querySelector('[data-cctv-feed]');
    if (!img) return;

    activeFullscreenFeed = img.dataset.cctvFeed;
    document.getElementById('cctvFullscreenTitle').textContent = img.dataset.camName || 'CCTV Stasiun';
    document.getElementById('cctvFullscreenImg').src = img.src;

    const modal = document.getElementById('cctvFullscreenModal');
    const dialog = document.getElementById('cctvFullscreenDialog');
    modal.classList.remove('opacity-0', 'pointer-events-none');
    modal.classList.add('opacity-100', 'pointer-events-auto');
    dialog.classList.remove('scale-95');
    dialog.classList.add('scale-100');
}

function closeCctvFullscreen() {
    activeFullscreenFeed = null;
    const modal = document.getElementById('cctvFullscreenModal');
    const dialog = document.getElementById('cctvFullscreenDialog');
    modal.classList.remove('opacity-100', 'pointer-events-auto');
    modal.classList.add('opacity-0', 'pointer-events-none');
    dialog.classList.remove('scale-100');
    dialog.classList.add('scale-95');
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeCctvFullscreen();
});

document.addEventListener('DOMContentLoaded', () => {
    // Refresh snapshot CCTV tiap 5 detik dengan smooth crossfade
    setInterval(() => {
        const ts = Date.now();
        document.querySelectorAll('[data-cctv-feed]').forEach(img => {
            const nextUrl = `${img.dataset.cctvFeed}?t=${ts}`;
            const preloader = new Image();
            preloader.onload = () => {
                img.style.opacity = '0.82';
                img.src = nextUrl;
                requestAnimationFrame(() => {
                    img.style.opacity = '1';
                });
            };
            preloader.src = nextUrl;
        });

        if (activeFullscreenFeed) {
            const fsImg = document.getElementById('cctvFullscreenImg');
            if (fsImg) fsImg.src = `${activeFullscreenFeed}?t=${ts}`;
        }
    }, 5000);

    // Refresh overlay cuaca tiap 30 detik dengan efek pulse pada HUD
    setInterval(async () => {
        try {
            const res = await fetch("{{ route('app.vis.cctv.weather') }}");
            if (!res.ok) return;
            const data = await res.json();
            ['temperature', 'humidity', 'wind_dir', 'wind_speed', 'qnh'].forEach(key => {
                document.querySelectorAll(`[data-wx="${key}"]`).forEach(el => {
                    el.textContent = data[key] ?? '-';
                });
            });

            document.querySelectorAll('[data-hud-bar]').forEach(hud => {
                hud.classList.add('ring-2', 'ring-sky-400/60');
                setTimeout(() => hud.classList.remove('ring-2', 'ring-sky-400/60'), 700);
            });

            const clock = document.getElementById('cctv-clock');
            if (clock) clock.textContent = `${data.updated_utc} | ${data.updated_wib}`;
        } catch (_) {}
    }, 30000);
});
</script>
@endsection