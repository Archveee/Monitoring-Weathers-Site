@extends('layouts.app')

@section('title', 'CCTV Stasiun')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800 dark:text-slate-100">CCTV Stasiun</h1>
            <p class="text-sm text-slate-500">Pemantauan visual cuaca langsung dengan overlay parameter sensor.</p>
        </div>
        <div class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-mono text-emerald-400" id="cctv-clock">
            {{ $weather['updated_utc'] }} | {{ $weather['updated_wib'] }}
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        @foreach ($cameras as $cam)
            <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-950 shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-800 px-4 py-2.5 text-white">
                    <span class="text-sm font-semibold">{{ $cam['name'] }}</span>
                    <span class="inline-flex items-center gap-1.5 text-xs text-emerald-400">
                        <span class="h-2 w-2 rounded-full bg-emerald-400 animate-pulse"></span> LIVE
                    </span>
                </div>

                <div class="relative aspect-video bg-black flex items-center justify-center">
                    @if (!empty($cam['url']))
                        <img src="{{ route('app.vis.cctv.snapshot', $cam['id']) }}"
                            data-cctv-feed="{{ route('app.vis.cctv.snapshot', $cam['id']) }}"
                            alt="{{ $cam['name'] }}"
                            class="h-full w-full object-cover">
                    @else
                        <div class="p-6 text-center text-sm text-slate-400">
                            URL kamera belum dikonfigurasi di menu <strong>Pengaturan Sistem</strong> (key: <code>cctv_cam{{ $cam['id'] }}_url</code>).
                        </div>
                    @endif

                    {{-- Live Weather HUD Overlay --}}
                    <div class="absolute bottom-3 left-3 right-3 flex flex-wrap items-center justify-between gap-2 rounded-lg bg-slate-900/75 px-3 py-2 text-xs text-white backdrop-blur-sm">
                        <span>Suhu: <strong data-wx="temperature">{{ $weather['temperature'] }}</strong> °C</span>
                        <span>RH: <strong data-wx="humidity">{{ $weather['humidity'] }}</strong> %</span>
                        <span>Angin: <strong data-wx="wind_dir">{{ $weather['wind_dir'] }}</strong>° / <strong data-wx="wind_speed">{{ $weather['wind_speed'] }}</strong> kt</span>
                        <span>QNH: <strong data-wx="qnh">{{ $weather['qnh'] }}</strong> hPa</span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // Refresh snapshot CCTV tiap 5 detik
    setInterval(() => {
        document.querySelectorAll('[data-cctv-feed]').forEach(img => {
            img.src = `${img.dataset.cctvFeed}?t=${Date.now()}`;
        });
    }, 5000);

    // Refresh overlay cuaca tiap 30 detik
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
            const clock = document.getElementById('cctv-clock');
            if (clock) clock.textContent = `${data.updated_utc} | ${data.updated_wib}`;
        } catch (_) {}
    }, 30000);
});
</script>
@endsection