<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AwsController;
use App\Http\Controllers\AwsMaritimController;
use App\Http\Controllers\AwosController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DataCuacaHarianController;
use App\Http\Controllers\GtsMessageController;
use App\Http\Controllers\ObserverDutyController;
use App\Http\Controllers\PeralatanController;
use App\Http\Controllers\SinoptikController;
use App\Http\Controllers\MonitoringController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('app.dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::prefix('app')->name('app.')->middleware('auth')->group(function () {
    // Dashboard Utama & Endpoint Polling / Sinkronisasi
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/gts-matrix', [DashboardController::class, 'gtsMatrix'])->name('dashboard.gts-matrix');
    Route::post('/dashboard/gts-matrix/sync', [DashboardController::class, 'syncGtsMatrix'])->name('dashboard.gts-matrix.sync');
    Route::get('/dashboard/sinoptik-matrix', [DashboardController::class, 'sinoptikMatrix'])->name('dashboard.sinoptik-matrix');
    Route::post('/dashboard/sinoptik-matrix/sync', [DashboardController::class, 'syncSinoptikMatrix'])->name('dashboard.sinoptik-matrix.sync');
    Route::get('/dashboard/equipment-monitoring', [DashboardController::class, 'equipmentMonitoring'])->name('dashboard.equipment');
    Route::post('/observer-duty/current', [DashboardController::class, 'storeObserverDuty'])->name('observer-duty.store');

    // Modul Data Cuaca Harian (DCH)
    Route::get('/data-cuaca-harian', [DataCuacaHarianController::class, 'index'])->name('dch');
    Route::get('/data-cuaca-harian/export.csv', [DataCuacaHarianController::class, 'exportCsv'])->name('dch.export');

    // Modul Data Sinoptik
    Route::prefix('data/sinoptik')->name('weather.sinoptik')->group(function () {
        Route::get('/', [SinoptikController::class, 'index']);
        Route::get('/create', [SinoptikController::class, 'create'])->name('.create');
        Route::post('/', [SinoptikController::class, 'store'])->name('.store');
        Route::get('/export', [SinoptikController::class, 'exportCsv'])->name('.export');
        Route::post('/bulk-destroy', [SinoptikController::class, 'bulkDestroy'])->name('.bulk-destroy');
        Route::post('/fetch-excel', [SinoptikController::class, 'fetchExcel'])->name('.fetch-excel');
        Route::post('/aws-to-excel', [SinoptikController::class, 'pushAwsToExcel'])->name('.aws-to-excel');
        Route::post('/restart-excel', [SinoptikController::class, 'restartExcel'])->name('.restart-excel');
        Route::get('/{sinoptik}/edit', [SinoptikController::class, 'edit'])->name('.edit');
        Route::put('/{sinoptik}', [SinoptikController::class, 'update'])->name('.update');
        Route::delete('/{sinoptik}', [SinoptikController::class, 'destroy'])->name('.destroy');
        Route::post('/{sinoptik}/send-bmkgsatu', [SinoptikController::class, 'sendBmkgsatu'])->name('.send-bmkgsatu');
        Route::post('/{sinoptik}/generate-gts', [SinoptikController::class, 'generateGts'])->name('.generate-gts');
    });

    // Modul Data AWS
    Route::prefix('data/aws')->name('weather.aws')->group(function () {
        Route::get('/', [AwsController::class, 'index']);
        Route::get('/create', [AwsController::class, 'create'])->name('.create');
        Route::post('/', [AwsController::class, 'store'])->name('.store');
        Route::get('/export', [AwsController::class, 'exportCsv'])->name('.export');
        Route::post('/import-csv', [AwsController::class, 'importCsv'])->name('.import-csv');
        Route::post('/sync-bridge', [AwsController::class, 'syncBridge'])->name('.sync-bridge');
        Route::post('/send-excel', [AwsController::class, 'sendToExcel'])->name('.send-excel');
        Route::post('/restart-server', [AwsController::class, 'restartServer'])->name('.restart-server');
        Route::post('/bulk-destroy', [AwsController::class, 'bulkDestroy'])->name('.bulk-destroy');
        Route::get('/{aws}/edit', [AwsController::class, 'edit'])->name('.edit');
        Route::put('/{aws}', [AwsController::class, 'update'])->name('.update');
        Route::delete('/{aws}', [AwsController::class, 'destroy'])->name('.destroy');
    });

    // Modul Data AWOS
    Route::prefix('data/awos')->name('weather.awos')->group(function () {
        Route::get('/', [AwosController::class, 'index']);
        Route::get('/create', [AwosController::class, 'create'])->name('.create');
        Route::post('/', [AwosController::class, 'store'])->name('.store');
        Route::get('/export', [AwosController::class, 'exportCsv'])->name('.export');
        Route::post('/import-csv', [AwosController::class, 'importCsv'])->name('.import-csv');
        Route::post('/pull-server', [AwosController::class, 'pullServer'])->name('.pull-server');
        Route::post('/sync-to-aws', [AwosController::class, 'syncToAws'])->name('.sync-to-aws');
        Route::post('/bulk-destroy', [AwosController::class, 'bulkDestroy'])->name('.bulk-destroy');
        Route::get('/{awos}/edit', [AwosController::class, 'edit'])->name('.edit');
        Route::put('/{awos}', [AwosController::class, 'update'])->name('.update');
        Route::delete('/{awos}', [AwosController::class, 'destroy'])->name('.destroy');
    });

    // Modul Data AWS Maritim
    Route::prefix('data/aws-maritim')->name('weather.aws-maritim')->group(function () {
        Route::get('/', [AwsMaritimController::class, 'index']);
        Route::get('/create', [AwsMaritimController::class, 'create'])->name('.create');
        Route::post('/', [AwsMaritimController::class, 'store'])->name('.store');
        Route::get('/export', [AwsMaritimController::class, 'exportCsv'])->name('.export');
        Route::post('/import-csv', [AwsMaritimController::class, 'importCsv'])->name('.import-csv');
        Route::post('/pull-server', [AwsMaritimController::class, 'pullServer'])->name('.pull-server');
        Route::post('/bulk-destroy', [AwsMaritimController::class, 'bulkDestroy'])->name('.bulk-destroy');
        Route::get('/{awsMaritim}/edit', [AwsMaritimController::class, 'edit'])->name('.edit');
        Route::put('/{awsMaritim}', [AwsMaritimController::class, 'update'])->name('.update');
        Route::delete('/{awsMaritim}', [AwsMaritimController::class, 'destroy'])->name('.destroy');
    });

    // Modul GTS Messages
    Route::prefix('operasional/gts-messages')->name('ops.gts')->group(function () {
        Route::get('/', [GtsMessageController::class, 'index']);
        Route::get('/create', [GtsMessageController::class, 'create'])->name('.create');
        Route::post('/', [GtsMessageController::class, 'store'])->name('.store');
        Route::post('/compose-auto', [GtsMessageController::class, 'composeAuto'])->name('.compose-auto');
        Route::post('/sync-server', [GtsMessageController::class, 'syncServer'])->name('.sync-server');
        Route::post('/send-pending', [GtsMessageController::class, 'sendPending'])->name('.send-pending');
        Route::post('/bulk-destroy', [GtsMessageController::class, 'bulkDestroy'])->name('.bulk-destroy');
        Route::get('/export-csv', [GtsMessageController::class, 'exportCsv'])->name('.export-csv');
        Route::get('/export-txt', [GtsMessageController::class, 'exportTxt'])->name('.export-txt');
        Route::get('/{gtsMessage}/edit', [GtsMessageController::class, 'edit'])->name('.edit');
        Route::put('/{gtsMessage}', [GtsMessageController::class, 'update'])->name('.update');
        Route::delete('/{gtsMessage}', [GtsMessageController::class, 'destroy'])->name('.destroy');
        Route::post('/{gtsMessage}/send', [GtsMessageController::class, 'sendNow'])->name('.send');
    });

    // Modul Observer on Duty
    Route::prefix('operasional/observer-duty')->name('ops.observer')->group(function () {
        Route::get('/', [ObserverDutyController::class, 'index']);
        Route::post('/', [ObserverDutyController::class, 'store'])->name('.store');
        Route::put('/{observerDuty}', [ObserverDutyController::class, 'update'])->name('.update');
        Route::delete('/{observerDuty}', [ObserverDutyController::class, 'destroy'])->name('.destroy');
        Route::get('/export-csv', [ObserverDutyController::class, 'exportCsv'])->name('.export-csv');
    });

    // Modul Monitoring Peralatan
    Route::prefix('monitoring/peralatan')->name('mon.peralatan')->group(function () {
        Route::get('/', [PeralatanController::class, 'monitoring']);
        Route::post('/{peralatan}/touch', [PeralatanController::class, 'touchUpdate'])->name('.touch');
    });

    // Modul Master Data Peralatan
    Route::prefix('sistem/peralatan')->name('sys.peralatan')->group(function () {
        Route::get('/', [PeralatanController::class, 'index']);
        Route::post('/', [PeralatanController::class, 'store'])->name('.store');
        Route::put('/{peralatan}', [PeralatanController::class, 'update'])->name('.update');
        Route::delete('/{peralatan}', [PeralatanController::class, 'destroy'])->name('.destroy');
        Route::get('/export-csv', [PeralatanController::class, 'exportCsv'])->name('.export-csv');
    });

    Route::view('/operasional/taf-verification', 'modules.placeholder', ['group' => 'Operasional', 'title' => 'TAF Verification'])->name('ops.taf');
    Route::view('/operasional/met-report', 'modules.placeholder', ['group' => 'Operasional', 'title' => 'MET REPORT'])->name('ops.met-report');
    Route::view('/monitoring/sinoptik', 'modules.placeholder', ['group' => 'Monitoring', 'title' => 'Monitoring Sinoptik'])->name('mon.sinoptik');
    Route::view('/monitoring/gts', 'modules.placeholder', ['group' => 'Monitoring', 'title' => 'Monitoring GTS'])->name('mon.gts');
    Route::view('/visualisasi/citra-cuaca', 'modules.placeholder', ['group' => 'Visualisasi', 'title' => 'Citra Cuaca'])->name('vis.citra');
    Route::view('/visualisasi/cctv', 'modules.placeholder', ['group' => 'Visualisasi', 'title' => 'CCTV Stasiun'])->name('vis.cctv');
    Route::view('/sistem/users', 'modules.placeholder', ['group' => 'Sistem', 'title' => 'Manajemen Pengguna & Role'])->name('sys.users');
    Route::view('/sistem/settings', 'modules.placeholder', ['group' => 'Sistem', 'title' => 'Pengaturan Sistem'])->name('sys.settings');

    // Modul Monitoring Sinoptik
    Route::prefix('monitoring/sinoptik')->name('mon.sinoptik')->group(function () {
        Route::get('/', [MonitoringController::class, 'sinoptik']);
        Route::post('/sync', [MonitoringController::class, 'syncSinoptik'])->name('.sync');
    });

    // Modul Monitoring GTS
    Route::prefix('monitoring/gts')->name('mon.gts')->group(function () {
        Route::get('/', [MonitoringController::class, 'gts']);
        Route::post('/sync', [MonitoringController::class, 'syncGts'])->name('.sync');
    });

});