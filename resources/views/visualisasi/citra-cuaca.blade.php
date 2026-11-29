@extends('layouts.app')

@section('title', 'Citra Cuaca')

@section('content')
<style>
    @keyframes citraFadeInUp {
        from { opacity: 0; transform: translateY(14px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes citraRunShimmer {
        0% { transform: translateX(-100%); }
        100% { transform: translateX(300%); }
    }
    .anim-fade-in {
        opacity: 0;
        animation: citraFadeInUp 0.45s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
    .anim-shimmer::after {
        content: "";
        position: absolute;
        inset: 0;
        width: 38%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.5), transparent);
        animation: citraRunShimmer 2.8s infinite linear;
    }
</style>

<div class="space-y-6 pb-10">

    {{-- Page Header Banner --}}
    <div style="animation-delay: 0ms"
         class="anim-fade-in relative overflow-hidden rounded-2xl border border-sky-200/80 dark:border-slate-800 bg-gradient-to-br from-white via-sky-50/50 to-indigo-50/60 dark:from-slate-900 dark:via-sky-950/25 dark:to-indigo-950/30 p-5 sm:p-6 shadow-xs">
        <div class="relative overflow-hidden h-1 w-full bg-gradient-to-r from-sky-500 via-cyan-400 via-emerald-400 to-indigo-500 absolute top-0 left-0 anim-shimmer"></div>
        <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-sky-500/15 blur-3xl"></div>
        <div class="pointer-events-none absolute -left-16 -bottom-16 h-48 w-48 rounded-full bg-indigo-500/15 blur-3xl"></div>

        <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="min-w-0 space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full font-mono text-[11px] font-semibold bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-500/25">
                        SATELIT &amp; RADAR
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full font-mono text-[11px] font-semibold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                        AUTO-UPDATE 15M
                    </span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-mono font-semibold bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 border border-indigo-500/25">
                        ARSIP MAKS. 30 HARI · {{ count($gallery) }} KANAL
                    </span>
                </div>

                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight bg-gradient-to-r from-slate-900 via-sky-900 to-indigo-900 dark:from-white dark:via-sky-200 dark:to-indigo-200 bg-clip-text text-transparent">
                        Citra Cuaca BMKG
                    </h1>
                    <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">
                        Pembaruan otomatis setiap <span class="font-mono font-semibold text-sky-600 dark:text-sky-400">15 menit</span> dengan arsip maksimal 30 hari dan pemutar timelapse interaktif.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button id="btn-refresh-citra" type="button"
                        class="group inline-flex items-center gap-2 whitespace-nowrap rounded-xl bg-gradient-to-r from-sky-500 via-cyan-600 to-indigo-600 hover:from-sky-400 hover:via-cyan-500 hover:to-indigo-500 px-4 py-2.5 text-xs font-semibold text-white shadow-md shadow-sky-500/25 hover:shadow-lg hover:-translate-y-0.5 active:scale-95 disabled:opacity-60 disabled:pointer-events-none transition-all duration-200 cursor-pointer">
                    <svg id="icon-refresh-citra" width="14" height="14" class="w-3.5 h-3.5 shrink-0 transition-transform duration-500 group-hover:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span id="label-refresh-citra">Refresh Citra Sekarang</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Grid Kartu Citra Cuaca --}}
    <div id="citra-grid" class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        @foreach ($gallery as $key => $item)
            @php
                $images = $item['images'];
                $latest = $images[0]['url'] ?? $item['source_url'];
                $latestName = $images[0]['name'] ?? 'Sumber langsung BMKG';
                $delayMs = 80 + ($loop->index * 90);
            @endphp
            <div style="animation-delay: {{ $delayMs }}ms"
                 class="anim-fade-in group relative overflow-hidden flex flex-col justify-between rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/95 p-4.5 shadow-2xs hover:border-sky-400/80 dark:hover:border-sky-500/60 hover:shadow-xl hover:shadow-sky-500/10 hover:-translate-y-1 transition-all duration-300"
                 data-citra-card="{{ $key }}">
                <div class="h-1 w-full bg-gradient-to-r from-sky-500 via-cyan-400 to-indigo-500 absolute top-0 left-0 opacity-80 group-hover:opacity-100 transition-opacity"></div>

                {{-- Card Header --}}
                <div class="mb-3.5 pt-1 flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded-md font-mono text-[10px] font-bold bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-500/25">
                                KANAL #{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}
                            </span>
                            <h2 class="truncate text-sm sm:text-base font-extrabold text-slate-900 dark:text-white group-hover:text-sky-600 dark:group-hover:text-sky-300 transition-colors">
                                {{ $item['label'] }}
                            </h2>
                        </div>
                        <p class="mt-1 truncate font-mono text-[11px] text-slate-500 dark:text-slate-400" data-frame-label>
                            {{ $latestName }}
                        </p>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        @if (count($images) > 1)
                            <button type="button" data-play-btn
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-sky-500/30 bg-sky-500/10 hover:bg-sky-500 text-sky-700 dark:text-sky-300 hover:text-white px-3 py-1.5 text-xs font-semibold shadow-2xs hover:shadow-sm active:scale-95 transition-all duration-200 cursor-pointer">
                                <span data-play-dot class="w-1.5 h-1.5 rounded-full bg-sky-500"></span>
                                <span data-play-text>Play</span>
                            </button>
                        @endif

                        <button type="button" data-zoom-btn
                                title="Perbesar Citra"
                                class="inline-flex items-center justify-center w-8 h-8 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 hover:border-sky-400 hover:text-sky-600 dark:hover:text-sky-300 hover:scale-105 active:scale-95 transition-all duration-200 cursor-pointer">
                            <svg width="14" height="14" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/></svg>
                        </button>
                    </div>
                </div>

                {{-- Viewport Citra --}}
                <div class="relative overflow-hidden rounded-xl border border-slate-800/80 bg-slate-950 group/img">
                    {{-- Running Timelapse Progress Line --}}
                    <div data-play-progress class="hidden relative overflow-hidden h-0.5 w-full bg-gradient-to-r from-emerald-400 via-cyan-400 to-sky-500 absolute top-0 left-0 z-10 anim-shimmer"></div>

                    <img src="{{ $latest }}" alt="{{ $item['label'] }}" data-main-img
                         class="h-80 w-full object-contain transition-all duration-300 ease-out group-hover/img:scale-[1.015] cursor-zoom-in" loading="lazy">

                    {{-- Subtle HUD Badge --}}
                    <div class="pointer-events-none absolute top-2.5 left-2.5 flex items-center gap-1.5 rounded-lg bg-slate-950/75 border border-white/10 px-2.5 py-1 text-[10px] font-mono text-slate-200 backdrop-blur-xs">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span>BMKG IMAGERY</span>
                    </div>

                    <div class="pointer-events-none absolute bottom-2.5 right-2.5 opacity-0 group-hover/img:opacity-100 transition-opacity duration-200 rounded-lg bg-slate-950/80 border border-white/10 px-2.5 py-1 text-[10px] font-mono text-sky-300 backdrop-blur-xs">
                        Klik untuk perbesar
                    </div>
                </div>

                {{-- Timeline Slider & Frame Navigation --}}
                @if (count($images) > 1)
                    <div class="mt-3.5 rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/80 dark:bg-slate-950/60 px-3 py-2.5 flex items-center gap-2.5">
                        <button type="button" data-prev-btn title="Frame Lebih Baru"
                                class="w-7 h-7 shrink-0 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:border-sky-400 hover:text-sky-600 flex items-center justify-center text-xs font-bold transition cursor-pointer">
                            &lsaquo;
                        </button>

                        <input type="range" min="0" max="{{ count($images) - 1 }}" value="0" data-slider
                               class="w-full h-1.5 rounded-lg bg-slate-200 dark:bg-slate-800 accent-sky-500 cursor-pointer">

                        <button type="button" data-next-btn title="Frame Sebelumnya"
                                class="w-7 h-7 shrink-0 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:border-sky-400 hover:text-sky-600 flex items-center justify-center text-xs font-bold transition cursor-pointer">
                            &rsaquo;
                        </button>

                        <span class="px-2 py-0.5 rounded-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 font-mono text-[11px] font-bold text-slate-600 dark:text-slate-300 whitespace-nowrap tabular-nums" data-counter>
                            1 / {{ count($images) }}
                        </span>
                    </div>
                    <script type="application/json" data-frames>@json($images)</script>
                @else
                    <div class="mt-3.5 rounded-xl border border-slate-200/70 dark:border-slate-800/80 bg-slate-50/60 dark:bg-slate-950/40 px-3 py-2 flex items-center justify-between text-[11px] font-mono text-slate-400">
                        <span>Mode tampilan tunggal (realtime feed)</span>
                        <span>1 / 1</span>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>

{{-- Modal Lightbox Zoom Citra (Smooth Fade In / Out) --}}
<div id="citraLightboxModal" onclick="if (event.target === this) closeCitraLightbox()"
     class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 backdrop-blur-xs p-4 opacity-0 pointer-events-none transition-opacity duration-200 ease-out">
    <div id="citraLightboxDialog"
         class="relative overflow-hidden w-full max-w-5xl rounded-2xl border border-slate-700/80 bg-slate-900 shadow-2xl scale-95 transition-transform duration-200 ease-out">
        <div class="h-1 w-full bg-gradient-to-r from-sky-500 via-cyan-400 to-indigo-500"></div>

        <div class="flex items-center justify-between gap-3 border-b border-slate-800 px-5 py-3.5">
            <div class="min-w-0">
                <h3 id="citraLightboxTitle" class="truncate text-sm sm:text-base font-extrabold text-white">Citra Cuaca</h3>
                <p id="citraLightboxSubtitle" class="truncate font-mono text-[11px] text-sky-300 mt-0.5">—</p>
            </div>
            <button type="button" onclick="closeCitraLightbox()"
                    class="w-8 h-8 rounded-xl border border-slate-700 bg-slate-800 text-slate-300 hover:text-rose-400 hover:border-rose-500/40 flex items-center justify-center text-base font-bold transition cursor-pointer">
                &times;
            </button>
        </div>

        <div class="bg-black p-3 flex items-center justify-center">
            <img id="citraLightboxImg" src="" alt="Preview Citra" class="max-h-[78vh] w-auto object-contain rounded-lg">
        </div>
    </div>
</div>

<script>
function openCitraLightbox(src, title, subtitle) {
    const modal = document.getElementById('citraLightboxModal');
    const dialog = document.getElementById('citraLightboxDialog');
    document.getElementById('citraLightboxImg').src = src;
    document.getElementById('citraLightboxTitle').textContent = title || 'Citra Cuaca';
    document.getElementById('citraLightboxSubtitle').textContent = subtitle || '';

    modal.classList.remove('opacity-0', 'pointer-events-none');
    modal.classList.add('opacity-100', 'pointer-events-auto');
    dialog.classList.remove('scale-95');
    dialog.classList.add('scale-100');
}

function closeCitraLightbox() {
    const modal = document.getElementById('citraLightboxModal');
    const dialog = document.getElementById('citraLightboxDialog');
    modal.classList.remove('opacity-100', 'pointer-events-auto');
    modal.classList.add('opacity-0', 'pointer-events-none');
    dialog.classList.remove('scale-100');
    dialog.classList.add('scale-95');
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeCitraLightbox();
});

document.addEventListener('DOMContentLoaded', () => {
    // Inisialisasi slider, timelapse & zoom per kartu
    document.querySelectorAll('[data-citra-card]').forEach(card => {
        const img = card.querySelector('[data-main-img]');
        const label = card.querySelector('[data-frame-label]');
        const titleEl = card.querySelector('h2');
        const zoomBtn = card.querySelector('[data-zoom-btn]');

        const openZoom = () => {
            openCitraLightbox(img?.src, titleEl?.textContent?.trim(), label?.textContent?.trim());
        };
        zoomBtn?.addEventListener('click', openZoom);
        img?.addEventListener('click', openZoom);

        const scriptTag = card.querySelector('[data-frames]');
        if (!scriptTag) return;

        const frames = JSON.parse(scriptTag.textContent || '[]');
        const slider = card.querySelector('[data-slider]');
        const counter = card.querySelector('[data-counter]');
        const playBtn = card.querySelector('[data-play-btn]');
        const playText = card.querySelector('[data-play-text]');
        const playDot = card.querySelector('[data-play-dot]');
        const playProgress = card.querySelector('[data-play-progress]');
        const prevBtn = card.querySelector('[data-prev-btn]');
        const nextBtn = card.querySelector('[data-next-btn]');
        let timer = null;

        const renderFrame = (idx) => {
            const frame = frames[idx];
            if (!frame) return;

            img.style.opacity = '0.72';
            img.onload = () => {
                img.style.opacity = '1';
            };
            img.src = frame.url;
            setTimeout(() => { img.style.opacity = '1'; }, 180);

            label.textContent = frame.name;
            slider.value = idx;
            counter.textContent = `${idx + 1} / ${frames.length}`;
        };

        slider.addEventListener('input', (e) => renderFrame(parseInt(e.target.value, 10)));

        prevBtn?.addEventListener('click', () => {
            const current = parseInt(slider.value, 10) || 0;
            const target = current <= 0 ? frames.length - 1 : current - 1;
            renderFrame(target);
        });

        nextBtn?.addEventListener('click', () => {
            const current = parseInt(slider.value, 10) || 0;
            const target = current >= frames.length - 1 ? 0 : current + 1;
            renderFrame(target);
        });

        playBtn?.addEventListener('click', () => {
            if (timer) {
                clearInterval(timer);
                timer = null;
                if (playText) playText.textContent = 'Play';
                else playBtn.textContent = 'Play';
                playBtn.classList.remove('bg-emerald-500', 'text-white', 'border-emerald-500');
                playDot?.classList.remove('bg-white', 'animate-ping');
                playDot?.classList.add('bg-sky-500');
                playProgress?.classList.add('hidden');
                return;
            }

            if (playText) playText.textContent = 'Pause';
            else playBtn.textContent = 'Pause';
            playBtn.classList.add('bg-emerald-500', 'text-white', 'border-emerald-500');
            playDot?.classList.remove('bg-sky-500');
            playDot?.classList.add('bg-white', 'animate-ping');
            playProgress?.classList.remove('hidden');

            let idx = frames.length - 1;
            renderFrame(idx);
            timer = setInterval(() => {
                idx = idx <= 0 ? frames.length - 1 : idx - 1;
                renderFrame(idx);
            }, 600);
        });
    });

    // Tombol Refresh Manual
    const refreshBtn = document.getElementById('btn-refresh-citra');
    const refreshLabel = document.getElementById('label-refresh-citra');
    const refreshIcon = document.getElementById('icon-refresh-citra');

    refreshBtn?.addEventListener('click', async () => {
        refreshBtn.disabled = true;
        refreshIcon?.classList.add('animate-spin');
        if (refreshLabel) refreshLabel.textContent = 'Mengambil citra...';
        else refreshBtn.textContent = 'Mengambil citra...';

        try {
            const res = await fetch("{{ route('app.vis.citra.refresh') }}", {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                },
            });
            if (res.ok) window.location.reload();
        } finally {
            refreshBtn.disabled = false;
            refreshIcon?.classList.remove('animate-spin');
            if (refreshLabel) refreshLabel.textContent = 'Refresh Citra Sekarang';
            else refreshBtn.textContent = 'Refresh Citra Sekarang';
        }
    });
});
</script>
@endsection