@extends('layouts.app')

@section('title', 'Pengaturan Sistem')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800 dark:text-slate-100">Pengaturan Sistem</h1>
            <p class="text-sm text-slate-500">Konfigurasi identitas stasiun, integrasi BMKG Satu/GTS, dan kamera CCTV.</p>
        </div>

        <form action="{{ route('app.sys.settings.test-bmkgsatu') }}" method="POST">
            @csrf
            <button type="submit"
                class="rounded-lg border border-blue-600 px-4 py-2 text-sm font-semibold text-blue-600 hover:bg-blue-50">
                Tes Koneksi BMKG Satu
            </button>
        </form>
    </div>

    @if (session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ session('error') }}
        </div>
    @endif

    <form action="{{ route('app.sys.settings.update') }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        {{-- Identitas Stasiun --}}
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 shadow-sm space-y-4">
            <h2 class="text-base font-semibold text-slate-800 dark:text-slate-100 border-b pb-2">Identitas Stasiun</h2>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div class="md:col-span-1">
                    <label class="block text-xs font-medium text-slate-600 mb-1">Nama Stasiun</label>
                    <input type="text" name="settings[station_name]" value="{{ old('settings.station_name', $settings['station_name']) }}"
                        class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Kode ICAO</label>
                    <input type="text" name="settings[station_icao]" value="{{ old('settings.station_icao', $settings['station_icao']) }}"
                        class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm uppercase">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">WMO Station ID</label>
                    <input type="text" name="settings[station_wmo_id]" value="{{ old('settings.station_wmo_id', $settings['station_wmo_id']) }}"
                        class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
                </div>
            </div>
        </div>

        {{-- Integrasi BMKG Satu & GTS --}}
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 shadow-sm space-y-4">
            <h2 class="text-base font-semibold text-slate-800 dark:text-slate-100 border-b pb-2">Integrasi BMKG Satu &amp; GTS</h2>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div class="md:col-span-3">
                    <label class="block text-xs font-medium text-slate-600 mb-1">BMKG Satu Base URL</label>
                    <input type="url" name="settings[bmkgsatu_base_url]" value="{{ old('settings.bmkgsatu_base_url', $settings['bmkgsatu_base_url']) }}"
                        placeholder="https://bmkgsatu.bmkg.go.id"
                        class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Username BMKG Satu</label>
                    <input type="text" name="settings[bmkgsatu_username]" value="{{ old('settings.bmkgsatu_username', $settings['bmkgsatu_username']) }}"
                        class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-medium text-slate-600 mb-1">Password BMKG Satu (kosongkan jika tidak diubah)</label>
                    <input type="password" name="settings[bmkgsatu_password]" value=""
                        placeholder="{{ !empty($settings['bmkgsatu_password']) ? '•••••••• (tersimpan)' : 'Masukkan password' }}"
                        class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4 md:grid-cols-4 pt-2">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Heading SYNOP</label>
                    <input type="text" name="settings[gts_synop_heading]" value="{{ old('settings.gts_synop_heading', $settings['gts_synop_heading']) }}"
                        class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm uppercase">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Heading METAR</label>
                    <input type="text" name="settings[gts_metar_heading]" value="{{ old('settings.gts_metar_heading', $settings['gts_metar_heading']) }}"
                        class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm uppercase">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Heading WXREV</label>
                    <input type="text" name="settings[gts_wxrev_heading]" value="{{ old('settings.gts_wxrev_heading', $settings['gts_wxrev_heading']) }}"
                        class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm uppercase">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Heading DCH</label>
                    <input type="text" name="settings[gts_dch_heading]" value="{{ old('settings.gts_dch_heading', $settings['gts_dch_heading']) }}"
                        class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm uppercase">
                </div>
            </div>
        </div>

        {{-- Konfigurasi CCTV --}}
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 shadow-sm space-y-4">
            <h2 class="text-base font-semibold text-slate-800 dark:text-slate-100 border-b pb-2">Konfigurasi CCTV Stasiun</h2>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Nama Kamera 1</label>
                    <input type="text" name="settings[cctv_cam1_name]" value="{{ old('settings.cctv_cam1_name', $settings['cctv_cam1_name']) }}"
                        class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">URL Snapshot Kamera 1</label>
                    <input type="url" name="settings[cctv_cam1_url]" value="{{ old('settings.cctv_cam1_url', $settings['cctv_cam1_url']) }}"
                        placeholder="http://192.168.x.x/ISAPI/Streaming/channels/101/picture"
                        class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Nama Kamera 2</label>
                    <input type="text" name="settings[cctv_cam2_name]" value="{{ old('settings.cctv_cam2_name', $settings['cctv_cam2_name']) }}"
                        class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">URL Snapshot Kamera 2</label>
                    <input type="url" name="settings[cctv_cam2_url]" value="{{ old('settings.cctv_cam2_url', $settings['cctv_cam2_url']) }}"
                        placeholder="http://192.168.x.x/ISAPI/Streaming/channels/201/picture"
                        class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Username CCTV (opsional)</label>
                    <input type="text" name="settings[cctv_username]" value="{{ old('settings.cctv_username', $settings['cctv_username']) }}"
                        class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Password CCTV (kosongkan jika tidak diubah)</label>
                    <input type="password" name="settings[cctv_password]" value=""
                        placeholder="{{ !empty($settings['cctv_password']) ? '•••••••• (tersimpan)' : 'Masukkan password' }}"
                        class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit"
                class="rounded-lg bg-blue-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                Simpan Pengaturan
            </button>
        </div>
    </form>
</div>
@endsection