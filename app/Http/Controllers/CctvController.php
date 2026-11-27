<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class CctvController extends Controller
{
    public function index(): View
    {
        return view('visualisasi.cctv', [
            'cameras' => $this->getCameras(),
            'weather' => $this->getLatestWeather(),
        ]);
    }

    /**
     * Proxy snapshot CCTV agar URL/kredensial kamera internal tidak terekspos ke browser.
     */
    public function snapshot(int $channel): Response
    {
        $cameras = $this->getCameras();
        $camera = $cameras[$channel] ?? null;

        if (!$camera || empty($camera['url'])) {
            abort(404, 'Kamera tidak dikonfigurasi.');
        }

        try {
            $client = Http::timeout(8);
            if (!empty($camera['username'])) {
                $client = $client->withBasicAuth($camera['username'], $camera['password'] ?? '');
            }

            $res = $client->get($camera['url']);

            if (!$res->successful()) {
                return response('Kamera tidak merespons', 502);
            }

            return response($res->body(), 200, [
                'Content-Type' => $res->header('Content-Type') ?: 'image/jpeg',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
            ]);
        } catch (\Throwable $e) {
            return response('Gagal terhubung ke kamera', 504);
        }
    }

    /**
     * Endpoint JSON untuk memperbarui overlay cuaca secara berkala.
     */
    public function weatherOverlay(): JsonResponse
    {
        return response()->json($this->getLatestWeather());
    }

    private function getCameras(): array
    {
        $cam1 = $this->getSetting('cctv_cam1_url', config('services.cctv.cam1_url', ''));
        $cam2 = $this->getSetting('cctv_cam2_url', config('services.cctv.cam2_url', ''));
        $user = $this->getSetting('cctv_username', config('services.cctv.username', ''));
        $pass = $this->getSetting('cctv_password', config('services.cctv.password', ''));

        return [
            1 => [
                'id' => 1,
                'name' => $this->getSetting('cctv_cam1_name', 'CCTV Taman Alat / Runway'),
                'url' => $cam1,
                'username' => $user,
                'password' => $pass,
            ],
            2 => [
                'id' => 2,
                'name' => $this->getSetting('cctv_cam2_name', 'CCTV Pelabuhan / Laut'),
                'url' => $cam2,
                'username' => $user,
                'password' => $pass,
            ],
        ];
    }

    private function getLatestWeather(): array
    {
        $row = null;
        if (Schema::hasTable('data_awos')) {
            $row = DB::table('data_awos')->orderByDesc('id')->first();
        }
        if (!$row && Schema::hasTable('data_sinoptik')) {
            $row = DB::table('data_sinoptik')->orderByDesc('id')->first();
        }

        return [
            'temperature' => $row->temperature ?? $row->suhu ?? '-',
            'humidity' => $row->humidity ?? $row->kelembapan ?? '-',
            'wind_dir' => $row->wind_dir ?? $row->arah_angin ?? '-',
            'wind_speed' => $row->wind_speed ?? $row->kecepatan_angin ?? '-',
            'qnh' => $row->qnh ?? $row->tekanan_qnh ?? '-',
            'updated_utc' => now('UTC')->format('H:i:s') . ' UTC',
            'updated_wib' => now('Asia/Jakarta')->format('H:i:s') . ' WIB',
        ];
    }

    private function getSetting(string $key, string $fallback = ''): string
    {
        if (Schema::hasTable('settings')) {
            $val = DB::table('settings')->where('setting_name', $key)->value('setting_value');
            if (!empty($val)) {
                return trim((string) $val);
            }
        }

        return $fallback;
    }
}