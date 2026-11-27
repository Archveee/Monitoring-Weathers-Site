@extends('layouts.app')

@section('title', 'Citra Cuaca')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800 dark:text-slate-100">Citra Cuaca BMKG</h1>
            <p class="text-sm text-slate-500">Pembaruan otomatis setiap 15 menit dengan arsip maksimal 30 hari.</p>
        </div>
        <button id="btn-refresh-citra" type="button"
            class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50">
            <span>Refresh Citra Sekarang</span>
        </button>
    </div>

    <div id="citra-grid" class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        @foreach ($gallery as $key => $item)
            @php
                $images = $item['images'];
                $latest = $images[0]['url'] ?? $item['source_url'];
                $latestName = $images[0]['name'] ?? 'Sumber langsung BMKG';
            @endphp
            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm" data-citra-card="{{ $key }}">
                <div class="mb-3 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-slate-800 dark:text-slate-100">{{ $item['label'] }}</h2>
                        <p class="text-xs text-slate-500" data-frame-label>{{ $latestName }}</p>
                    </div>
                    @if (count($images) > 1)
                        <button type="button" data-play-btn
                            class="rounded-md border border-slate-300 dark:border-slate-700 px-3 py-1 text-xs font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-100">
                            Play
                        </button>
                    @endif
                </div>

                <div class="relative overflow-hidden rounded-lg bg-slate-900">
                    <img src="{{ $latest }}" alt="{{ $item['label'] }}" data-main-img
                        class="h-80 w-full object-contain" loading="lazy">
                </div>

                @if (count($images) > 1)
                    <div class="mt-3 flex items-center gap-2">
                        <input type="range" min="0" max="{{ count($images) - 1 }}" value="0" data-slider
                            class="w-full accent-blue-600">
                        <span class="text-xs text-slate-500 whitespace-nowrap" data-counter>
                            1 / {{ count($images) }}
                        </span>
                    </div>
                    <script type="application/json" data-frames>@json($images)</script>
                @endif
            </div>
        @endforeach
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // Inisialisasi slider & timelapse per kartu
    document.querySelectorAll('[data-citra-card]').forEach(card => {
        const scriptTag = card.querySelector('[data-frames]');
        if (!scriptTag) return;

        const frames = JSON.parse(scriptTag.textContent || '[]');
        const img = card.querySelector('[data-main-img]');
        const label = card.querySelector('[data-frame-label]');
        const slider = card.querySelector('[data-slider]');
        const counter = card.querySelector('[data-counter]');
        const playBtn = card.querySelector('[data-play-btn]');
        let timer = null;

        const renderFrame = (idx) => {
            const frame = frames[idx];
            if (!frame) return;
            img.src = frame.url;
            label.textContent = frame.name;
            slider.value = idx;
            counter.textContent = `${idx + 1} / ${frames.length}`;
        };

        slider.addEventListener('input', (e) => renderFrame(parseInt(e.target.value, 10)));

        playBtn?.addEventListener('click', () => {
            if (timer) {
                clearInterval(timer);
                timer = null;
                playBtn.textContent = 'Play';
                return;
            }
            playBtn.textContent = 'Pause';
            let idx = frames.length - 1;
            timer = setInterval(() => {
                renderFrame(idx);
                idx = idx <= 0 ? frames.length - 1 : idx - 1;
            }, 600);
        });
    });

    // Tombol Refresh Manual
    const refreshBtn = document.getElementById('btn-refresh-citra');
    refreshBtn?.addEventListener('click', async () => {
        refreshBtn.disabled = true;
        refreshBtn.textContent = 'Mengambil citra...';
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
            refreshBtn.textContent = 'Refresh Citra Sekarang';
        }
    });
});
</script>
@endsection