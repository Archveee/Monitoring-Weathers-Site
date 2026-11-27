<?php

namespace App\Console\Commands;

use App\Services\BmkgsatuApiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SyncBmkgOperationalCommand extends Command
{
    protected $signature = 'bmkg:sync-operational {--task=all : Jenis task (all|gts|sinoptik|aws|citra)}';

    protected $description = 'Sinkronisasi otomatis data operasional, matriks GTS/Sinoptik, dan citra cuaca BMKG';

    public function handle(): int
    {
        $task = (string) $this->option('task');
        $this->info("[".now()->format('Y-m-d H:i:s')."] Memulai sinkronisasi BMKG (task: {$task})...");

        // 1. Dispatch Job GTS jika tersedia
        if (in_array($task, ['all', 'gts'], true)) {
            $this->runSafely('Fetch GTS Messages', function () {
                if (class_exists(\App\Jobs\FetchGtsMessagesJob::class)) {
                    \App\Jobs\FetchGtsMessagesJob::dispatchSync();
                }
                if (class_exists(\App\Jobs\SendGtsMessageJob::class)) {
                    \App\Jobs\SendGtsMessageJob::dispatch();
                }
            });
        }

        // 2. Sinkronisasi Sinoptik & Bridge AWS/AWOS ke BMKG Satu
        if (in_array($task, ['all', 'sinoptik', 'aws'], true)) {
            $this->runSafely('BMKG Satu Sync', function () {
                if (class_exists(BmkgsatuApiService::class)) {
                    $service = app(BmkgsatuApiService::class);

                    if (method_exists($service, 'syncPendingSinoptik')) {
                        $service->syncPendingSinoptik();
                    }
                    if (method_exists($service, 'pullAwsMaritim')) {
                        $service->pullAwsMaritim();
                    }
                }
            });
        }

        // 3. Refresh Citra Satelit & Radar Cuaca
        if (in_array($task, ['all', 'citra'], true)) {
            $this->runSafely('Fetch Weather Images', function () {
                if (class_exists(\App\Jobs\FetchWeatherImagesJob::class)) {
                    \App\Jobs\FetchWeatherImagesJob::dispatchSync();
                }
            });
        }

        Cache::put('bmkg_last_sync_at', now()->toDateTimeString(), now()->addDay());
        $this->info('Sinkronisasi selesai.');

        return self::SUCCESS;
    }

    private function runSafely(string $label, callable $callback): void
    {
        try {
            $callback();
            $this->line("  ✔ {$label}: OK");
        } catch (\Throwable $e) {
            Log::warning("Scheduler [{$label}] gagal: ".$e->getMessage());
            $this->warn("  ✖ {$label}: {$e->getMessage()}");
        }
    }
}