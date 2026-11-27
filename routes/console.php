<?php

use App\Models\GtsMessage;
use App\Services\DchComposer;
use App\Services\MetarComposer;
use App\Services\SinoptikComposer;
use App\Services\WeatherImageService;
use App\Services\WxrevComposer;
use Illuminate\Support\Facades\Schedule;

// 1. Generate SYNOP otomatis setiap jam (menit ke-00)
Schedule::call(function (SinoptikComposer $composer) {
    if ($data =$composer->compose()) {
        GtsMessage::firstOrCreate(
            ['type' => $data['type'], 'observed_at' =>$data['observed_at']],
            [
                'heading' => $data['heading'],
                'message' => $data['message'],
                'status' => 'pending',
            ]
        );
    }
})->name('gts:generate-synop')->hourlyAt(0)->withoutOverlapping();

// 2. Generate METAR otomatis setiap jam (menit ke-00 dan ke-30)
Schedule::call(function (MetarComposer $composer) {
    if ($data =$composer->compose()) {
        GtsMessage::firstOrCreate(
            ['type' => $data['type'], 'observed_at' =>$data['observed_at']],
            [
                'heading' => $data['heading'],
                'message' => $data['message'],
                'status' => 'pending',
            ]
        );
    }
})->name('gts:generate-metar')->everyThirtyMinutes()->withoutOverlapping();

// 3. Generate WXREV & DCH harian (pukul 00:15 UTC)
Schedule::call(function (WxrevComposer $wxrev, DchComposer$dch) {
    foreach ([$wxrev->compose(), $dch->compose()] as$data) {
        if ($data) {
            GtsMessage::firstOrCreate(
                ['type' => $data['type'], 'observed_at' =>$data['observed_at']],
                [
                    'heading' => $data['heading'],
                    'message' => $data['message'],
                    'status' => 'pending',
                ]
            );
        }
    }
})->name('gts:generate-daily')->dailyAt('00:15')->timezone('UTC')->withoutOverlapping();

// 4. Sinkronisasi & kirim pesan GTS pending setiap 5 menit
Schedule::command('bmkg:sync-operational --task=gts')
    ->everyFiveMinutes()
    ->withoutOverlapping();

// 5. Sinkronisasi data Sinoptik & AWS ke BMKG Satu setiap 10 menit
Schedule::command('bmkg:sync-operational --task=sinoptik')
    ->everyTenMinutes()
    ->withoutOverlapping();

// 6. Perbarui citra satelit Himawari & radar cuaca setiap 15 menit
Schedule::command('bmkg:sync-operational --task=citra')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

// 7. Hapus arsip citra cuaca lebih dari 30 hari (harian pukul 01:00 UTC)
Schedule::call(fn (WeatherImageService $s) =>$s->deleteOlderThan(30))
    ->name('weather:prune-images')
    ->dailyAt('01:00')
    ->timezone('UTC')
    ->withoutOverlapping();

// 8. Backup database otomatis setiap hari pukul 00:30 WIB (17:30 UTC)
Schedule::command('bmkg:backup-database --keep=14')
    ->dailyAt('00:30')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();