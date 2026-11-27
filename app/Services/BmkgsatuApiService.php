<?php

namespace App\Jobs;

use App\Models\GtsMessage;
use App\Services\BmkgsatuApiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendGtsMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [30, 120, 300];

    public function __construct(public int $gtsMessageId)
    {
    }

    public function handle(BmkgsatuApiService $api): void
    {
        $message = GtsMessage::find($this->gtsMessageId);

        if (!$message || $message->status === 'sent') {
            return;
        }

        $payload = [
            'heading' => $message->heading ?? $message->ttaaii ?? '',
            'type' => $message->type ?? $message->message_type ?? 'SYNOP',
            'message' => $message->message ?? $message->content ?? '',
            'observed_at' => optional($message->observed_at)->toIso8601String(),
        ];

        $result = $api->sendGtsMessage($payload);

        if ($result['success']) {
            $message->forceFill([
                'status' => 'sent',
                'sent_at' => now('UTC'),
                'response_log' => json_encode($result['body']),
            ])->save();

            return;
        }

        $message->forceFill([
            'status' => 'failed',
            'response_log' => json_encode($result),
        ])->save();

        throw new \RuntimeException('Pengiriman GTS gagal (HTTP ' . $result['status'] . ').');
    }

    public function failed(Throwable $exception): void
    {
        Log::error('SendGtsMessageJob gagal permanen', [
            'gts_message_id' => $this->gtsMessageId,
            'error' => $exception->getMessage(),
        ]);

        GtsMessage::whereKey($this->gtsMessageId)->update([
            'status' => 'failed',
            'response_log' => $exception->getMessage(),
        ]);
    }
}