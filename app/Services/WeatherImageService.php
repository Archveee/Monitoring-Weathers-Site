<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class WeatherImageService
{
    public const SOURCES = [
        'radar' => [
            'label' => 'Radar Aceh',
            'url' => 'https://radar.bmkg.go.id/IMAGE/CMAX_Aceh.png',
            'ext' => 'png',
            'limit' => 18,
        ],
        'satelit' => [
            'label' => 'Citra Satelit Aceh',
            'url' => 'https://inderaja.bmkg.go.id/IMAGE/HIMA/H08_EH_Aceh.png',
            'ext' => 'png',
            'limit' => 18,
        ],
        'himawari' => [
            'label' => 'Himawari Indonesia',
            'url' => 'https://inderaja.bmkg.go.id/IMAGE/HIMA/H08_EH_Indonesia.png',
            'ext' => 'png',
            'limit' => 18,
        ],
        'cloud' => [
            'label' => 'Cloud Type',
            'url' => 'https://inderaja.bmkg.go.id/IMAGE/HCAI/CLC/HCAI_CLC_Indonesia.png',
            'ext' => 'png',
            'limit' => 18,
        ],
        'streamline' => [
            'label' => 'Streamline Angin',
            'url' => 'https://dataweb.bmkg.go.id/cuaca/angin/streamline-d10.jpg',
            'ext' => 'jpg',
            'limit' => 7,
        ],
        'seawave' => [
            'label' => 'Gelombang Laut',
            'url' => 'https://dataweb.bmkg.go.id/maritim/gelombang-maritim.png',
            'ext' => 'png',
            'limit' => 7,
        ],
    ];

    /**
     * Ambil semua citra terbaru dari BMKG dan simpan jika ada perubahan (berdasarkan hash).
     */
    public function fetchAll(): array
    {
        $summary = [];

        foreach (self::SOURCES as $key => $cfg) {
            try {
                $client = Http::timeout(20);
                if ($caBundle = config('services.bmkg.ca_bundle')) {
                    $client = $client->withOptions(['verify' => $caBundle]);
                }

                $response = $client->get($cfg['url']);
                if (!$response->successful()) {
                    $summary[$key] = 'failed_http_' . $response->status();
                    continue;
                }

                $binary = $response->body();
                $newHash = md5($binary);
                $dir = "weather/{$key}";

                $latestFile = $this->getLatestFile($dir);
                if ($latestFile && md5(Storage::disk('public')->get($latestFile)) === $newHash) {
                    $summary[$key] = 'unchanged';
                    continue;
                }

                $filename = now('UTC')->format('Ymd_His') . '.' . $cfg['ext'];
                Storage::disk('public')->put("{$dir}/{$filename}", $binary);
                $summary[$key] = 'saved';
            } catch (\Throwable $e) {
                Log::warning("Gagal mengambil citra {$key}: {$e->getMessage()}");
                $summary[$key] = 'error';
            }
        }

        return $summary;
    }

    /**
     * Ambil daftar URL gambar terbaru untuk ditampilkan di halaman Citra Cuaca.
     */
    public function getGallery(): array
    {
        $gallery = [];

        foreach (self::SOURCES as $key => $cfg) {
            $files = collect(Storage::disk('public')->files("weather/{$key}"))
                ->sortDesc()
                ->take($cfg['limit'])
                ->values()
                ->map(fn (string $path) => [
                    'url' => Storage::disk('public')->url($path),
                    'name' => basename($path),
                ])
                ->all();

            $gallery[$key] = [
                'label' => $cfg['label'],
                'source_url' => $cfg['url'],
                'images' => $files,
            ];
        }

        return $gallery;
    }

    /**
     * Hapus arsip citra yang lebih tua dari $days hari (default 30 hari).
     */
    public function deleteOlderThan(int $days = 30): int
    {
        $cutoff = now()->subDays($days)->timestamp;
        $deleted = 0;

        foreach (array_keys(self::SOURCES) as $key) {
            foreach (Storage::disk('public')->files("weather/{$key}") as $file) {
                if (Storage::disk('public')->lastModified($file) < $cutoff) {
                    Storage::disk('public')->delete($file);
                    $deleted++;
                }
            }
        }

        return $deleted;
    }

    private function getLatestFile(string $dir): ?string
    {
        return collect(Storage::disk('public')->files($dir))->sortDesc()->first();
    }
}