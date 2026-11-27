<?php

namespace App\Http\Controllers;

use App\Services\BmkgsatuApiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class SettingsController extends Controller
{
    private const GROUPS = [
        'station' => [
            'station_name' => 'Stasiun Meteorologi Sabang',
            'station_icao' => 'WITN',
            'station_wmo_id' => '96001',
        ],
        'bmkgsatu' => [
            'bmkgsatu_base_url' => '',
            'bmkgsatu_username' => '',
            'bmkgsatu_password' => '',
            'gts_synop_heading' => 'SMID21',
            'gts_metar_heading' => 'SAID31',
            'gts_wxrev_heading' => 'SXID21',
            'gts_dch_heading' => 'CDID21',
        ],
        'cctv' => [
            'cctv_cam1_name' => 'CCTV Taman Alat / Runway',
            'cctv_cam1_url' => '',
            'cctv_cam2_name' => 'CCTV Pelabuhan / Laut',
            'cctv_cam2_url' => '',
            'cctv_username' => '',
            'cctv_password' => '',
        ],
    ];

    public function index(): View
    {
        $stored = Schema::hasTable('settings')
            ? DB::table('settings')->pluck('setting_value', 'setting_name')->all()
            : [];

        $settings = [];
        foreach (self::GROUPS as $fields) {
            foreach ($fields as $key => $default) {
                $settings[$key] = $stored[$key] ?? $default;
            }
        }

        return view('sistem.settings', [
            'settings' => $settings,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $allowedKeys = array_merge(...array_values(array_map('array_keys', self::GROUPS)));

        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable', 'string', 'max:500'],
        ]);

        foreach ($allowedKeys as $key) {
            if (!array_key_exists($key, $validated['settings'])) {
                continue;
            }

            $value = trim((string) ($validated['settings'][$key] ?? ''));

            // Jangan timpa password jika input dikosongkan
            if (str_ends_with($key, '_password') && $value === '') {
                continue;
            }

            DB::table('settings')->updateOrInsert(
                ['key' => $key],
                [
                    'value' => $value,
                    'updated_at' => now(),
                ]
            );
        }

        // Hapus cache token BMKG Satu agar kredensial baru langsung dipakai
        Cache::forget('bmkgsatu_bearer_token');

        return redirect()
            ->route('app.sys.settings')
            ->with('success', 'Pengaturan sistem berhasil disimpan.');
    }

    public function testBmkgsatu(BmkgsatuApiService $api): RedirectResponse
    {
        try {
            $api->login(true);

            return redirect()
                ->route('app.sys.settings')
                ->with('success', 'Koneksi & login ke BMKG Satu berhasil!');
        } catch (\Throwable $e) {
            return redirect()
                ->route('app.sys.settings')
                ->with('error', 'Gagal terhubung ke BMKG Satu: ' . $e->getMessage());
        }
    }
}