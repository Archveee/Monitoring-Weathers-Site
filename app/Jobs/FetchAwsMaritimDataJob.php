<?php

namespace App\Jobs;

use App\Services\AwsMaritim\AwsMaritimService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class FetchAwsMaritimDataJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function backoff(): array
    {
        return [5, 15, 30];
    }

    public function handle(AwsMaritimService $service): void
    {
        try {
            $service->pullFromServer();
        } catch (\Throwable $e) {
            Log::error('FetchAwsMaritimDataJob gagal: ' . $e->getMessage());
            throw $e;
        }
    }
}