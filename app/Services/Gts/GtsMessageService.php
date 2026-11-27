<?php

namespace App\Services\Gts;

use App\Helpers\GtsMessageHelper;
use App\Jobs\FetchGtsMessagesJob;
use App\Jobs\SendGtsMessageJob;
use App\Models\GtsMessage;
use App\Services\BmkgsatuApiService;
use App\Services\DchComposer;
use App\Services\MetarComposer;
use App\Services\SinoptikComposer;
use App\Services\WxrevComposer;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class GtsMessageService
{
    public const BULLETIN_TYPES = [
        '1' => 'SINOPTIK (AAXX)',
        '4' => 'METAR (SA)',
        '5' => 'SPECI (SP)',
        '6' => 'TAF (FT)',
        '7' => 'CLIMAT (CS)',
        '8' => 'WXREV (WX)',
        '53' => 'DCH (DATA04)',
    ];

    public function stationMeta(): array
    {
        $baseUrl = trim((string) $this->readSetting('bmkgsatu_base_url', ''));
        $username = trim((string) $this->readSetting('bmkgsatu_username', ''));

        return [
            'wmo_id' => (string) $this->readSetting('station_wmo_id', config('services.bmkg.wmo_id', '96001')),
            'icao' => (string) $this->readSetting('station_icao_id', config('services.bmkg.icao', 'WITT')),
            'utc_diff' => (int) config('services.bmkg.utc_diff', 7),
            'api_configured' => $baseUrl !== '' && $username !== '',
            'base_url' => $baseUrl,
        ];
    }

    /**
     * Normalisasi sandi GTS menggunakan GtsMessageHelper bawaan repo (header WMO + terminator '=').
     */
    public function normalizeBulletin(string $sandi, string|int $typeMessage, ?Carbon $timestampUtc = null): string
    {
        $cleaned = trim(str_replace(["\r\n", "\r"], "\n", $sandi));
        if ($cleaned === '') {
            return '';
        }

        if (class_exists(GtsMessageHelper::class) && method_exists(GtsMessageHelper::class, 'mutateGTSMessageDataBeforeSent')) {
            try {
                return trim((string) GtsMessageHelper::mutateGTSMessageDataBeforeSent(
                    $cleaned,
                    $typeMessage,
                    $timestampUtc
                ));
            } catch (\Throwable) {
                // Fallback normalisasi manual jika argumen helper berbeda
            }
        }

        if (! str_ends_with($cleaned, '=')) {
            $cleaned .= '=';
        }

        return $cleaned;
    }

    /**
     * Pemeriksaan struktural sandi WMO sebelum pengiriman.
     */
    public function inspectBulletin(GtsMessage $message): array
    {
        $issues = [];
        $text = trim((string) $message->sandi_gts);

        if ($text === '') {
            $issues[] = 'Isi sandi GTS kosong.';

            return ['valid' => false, 'issues' => $issues];
        }

        $lines = preg_split('/\r\n|\r|\n/', $text);
        $firstLine = trim((string) ($lines[0] ?? ''));

        if (! preg_match('/^[A-Z]{4}\d{2}\s+[A-Z]{4}\s+\d{6}/', $firstLine)) {
            $issues[] = 'Baris pertama belum memuat WMO Abbreviated Heading (TTAAii CCCC YYGGgg).';
        }

        if (! str_ends_with($text, '=')) {
            $issues[] = 'Bulletin belum diakhiri karakter terminator "=".';
        }

        if (strlen($text) < 20) {
            $issues[] = 'Panjang sandi terlalu pendek untuk bulletin operasional.';
        }

        return [
            'valid' => count($issues) === 0,
            'issues' => $issues,
        ];
    }

    /**
     * Generate otomatis sandi GTS dari data pengamatan stasiun menggunakan Composer yang sudah ada.
     */
    public function composeFromStationData(string $typeCode, Carbon $timestampUtc): string
    {
        $utc = $timestampUtc->copy()->timezone('UTC');

        $composed = match ((string) $typeCode) {
            '1' => $this->invokeComposer(SinoptikComposer::class, $utc),
            '4' => $this->invokeComposer(MetarComposer::class, $utc),
            '8' => $this->invokeComposer(WxrevComposer::class, $utc),
            '53' => $this->invokeComposer(DchComposer::class, $utc),
            default => throw new \RuntimeException('Auto-compose belum tersedia untuk tipe bulletin ini. Silakan isi sandi secara manual.'),
        };

        if (trim($composed) === '') {
            throw new \RuntimeException('Data sumber pengamatan untuk waktu ' . $utc->format('Y-m-d H:i') . ' UTC belum tersedia.');
        }

        return $this->normalizeBulletin($composed, $typeCode, $utc);
    }

    /**
     * Kirim satu pesan GTS ke API BMKG Satu v21 dan catat status/error secara akurat.
     */
    public function dispatchMessage(GtsMessage $message): array
    {
        $check = $this->inspectBulletin($message);
        if (! $check['valid']) {
            $err = implode(' ', $check['issues']);
            Cache::put("gts_last_error_{$message->id}", $err, now()->addHours(24));
            throw new \RuntimeException($err);
        }

        try {
            if (class_exists(SendGtsMessageJob::class)) {
                SendGtsMessageJob::dispatchSync($message->id);
            } elseif (class_exists(BmkgsatuApiService::class)) {
                $api = app(BmkgsatuApiService::class);
                $prepared = $this->normalizeBulletin(
                    (string) $message->sandi_gts,
                    (string) $message->type_message,
                    $message->timestamp_data
                );
                $api->sendGtsMessage($prepared, $message->type_label);
                $message->update([
                    'is_sent' => true,
                    'timestamp_sent_data' => now('UTC'),
                ]);
            } else {
                throw new \RuntimeException('Service pengiriman BMKG Satu tidak ditemukan.');
            }

            $message->refresh();

            if (! (bool) $message->is_sent) {
                $err = 'Server BMKG Satu tidak mengonfirmasi pengiriman (is_sent tetap 0). Periksa kredensial API di Pengaturan.';
                Cache::put("gts_last_error_{$message->id}", $err, now()->addHours(24));
                throw new \RuntimeException($err);
            }

            Cache::forget("gts_last_error_{$message->id}");

            return [
                'id' => $message->id,
                'sent_at' => $message->timestamp_sent_data?->copy()->timezone('UTC')->format('Y-m-d H:i:s'),
            ];
        } catch (\Throwable $e) {
            Cache::put("gts_last_error_{$message->id}", $e->getMessage(), now()->addHours(24));
            throw new \RuntimeException($e->getMessage(), 0, $e);
        }
    }

    /**
     * Kirim seluruh pesan GTS berstatus pending dalam 24 jam terakhir.
     */
    public function dispatchAllPending(): array
    {
        $pending = GtsMessage::query()
            ->where(fn ($q) => $q->where('is_sent', false)->orWhereNull('is_sent'))
            ->where('timestamp_data', '>=', now('UTC')->subDay())
            ->where('timestamp_data', '<=', now('UTC'))
            ->orderBy('timestamp_data')
            ->get();

        if ($pending->isEmpty()) {
            return ['sent' => 0, 'failed' => 0];
        }

        $sent = 0;
        $failed = 0;

        foreach ($pending as $msg) {
            try {
                $this->dispatchMessage($msg);
                $sent++;
            } catch (\Throwable) {
                $failed++;
            }
        }

        return ['sent' => $sent, 'failed' => $failed];
    }

    /**
     * Tarik & sinkronkan status bulletin dari server pusat BMKG Satu.
     */
    public function syncFromServer(): void
    {
        if (class_exists(FetchGtsMessagesJob::class)) {
            FetchGtsMessagesJob::dispatchSync();

            return;
        }

        throw new \RuntimeException('Job sinkronisasi FetchGtsMessagesJob tidak tersedia.');
    }

    private function invokeComposer(string $composerClass, Carbon $utc): string
    {
        if (! class_exists($composerClass)) {
            throw new \RuntimeException("Class {$composerClass} tidak ditemukan.");
        }

        $composer = app($composerClass);

        foreach (['compose', 'generate', 'build'] as $method) {
            if (method_exists($composer, $method)) {
                $result = $composer->{$method}($utc);

                if (is_array($result)) {
                    return (string) ($result['sandi_gts'] ?? $result['sandi'] ?? $result['message'] ?? '');
                }

                return (string) $result;
            }
        }

        throw new \RuntimeException("Method compose tidak ditemukan pada {$composerClass}.");
    }

    private function readSetting(string $key, mixed $default = null): mixed
    {
        if (function_exists('setting')) {
            $val = setting($key);
            if ($val !== null && $val !== '') {
                return $val;
            }
        }

        try {
            if (Schema::hasTable('settings') && Schema::hasColumn('settings', 'setting_name')) {
                $val = DB::table('settings')->where('setting_name', $key)->value('setting_value');

                return ($val !== null && $val !== '') ? $val : $default;
            }
        } catch (\Throwable) {
            return $default;
        }

        return $default;
    }
}