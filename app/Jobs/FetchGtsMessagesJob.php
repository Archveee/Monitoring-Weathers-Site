<?php

namespace App\Jobs;

use App\Models\GtsMessage;
use App\Services\BmkgsatuApiService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class FetchGtsMessagesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public function __construct(public array $filters = [])
    {
    }

    public function handle(BmkgsatuApiService $api): void
    {
        $items = $api->fetchGtsMessages($this->filters);

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $rawMessage = trim((string) ($item['message'] ?? $item['content'] ?? $item['text'] ?? ''));
            if ($rawMessage === '') {
                continue;
            }

            $observedAt = !empty($item['observed_at'] ?? $item['created'] ?? null)
                ? Carbon::parse($item['observed_at'] ?? $item['created'], 'UTC')
                : now('UTC');

            GtsMessage::updateOrCreate(
                [
                    'message' => $rawMessage,
                    'observed_at' => $observedAt,
                ],
                [
                    'type' => strtoupper((string) ($item['type'] ?? 'GTS')),
                    'heading' => (string) ($item['heading'] ?? ''),
                    'status' => 'sent',
                    'sent_at' => $observedAt,
                    'response_log' => json_encode(['synced_from' => 'bmkgsatu']),
                ]
            );
        }
    }

    public function failed(Throwable $exception): void
    {
        Log::error('FetchGtsMessagesJob gagal', [
            'filters' => $this->filters,
            'error' => $exception->getMessage(),
        ]);
    }
}