<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AwsController;
use App\Http\Controllers\AwsMaritimController;
use App\Http\Controllers\AwosController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CctvController;
use App\Http\Controllers\CitraCuacaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DataCuacaHarianController;
use App\Http\Controllers\GtsMessageController;
use App\Http\Controllers\MetReportController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\ObserverDutyController;
use App\Http\Controllers\PeralatanController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SinoptikController;
use App\Http\Controllers\TafVerificationController;
use App\Http\Controllers\UserManagementController;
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

    // Modul TAF Verification
    Route::prefix('operasional/taf-verification')->name('ops.taf')->group(function () {
        Route::get('/', [TafVerificationController::class, 'index']);
        Route::post('/scrape', [TafVerificationController::class, 'scrape'])->name('.scrape');
        Route::post('/verify', [TafVerificationController::class, 'verify'])->name('.verify');
        Route::post('/export', [TafVerificationController::class, 'export'])->name('.export');
    });

    // Modul MET REPORT
    Route::prefix('operasional/met-report')->name('ops.met-report')->group(function () {
        Route::get('/', [MetReportController::class, 'index']);
        Route::get('/autofill', [MetReportController::class, 'autofill'])->name('.autofill');
        Route::post('/generate', [MetReportController::class, 'generate'])->name('.generate');
    });

    // Modul Monitoring Peralatan
    Route::prefix('monitoring/peralatan')->name('mon.peralatan')->group(function () {
        Route::get('/', [PeralatanController::class, 'monitoring']);
        Route::post('/{peralatan}/touch', [PeralatanController::class, 'touchUpdate'])->name('.touch');
    });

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

    // Modul Visualisasi: Citra Cuaca
    Route::prefix('visualisasi/citra-cuaca')->name('vis.citra')->group(function () {
        Route::get('/', [CitraCuacaController::class, 'index']);
        Route::post('/refresh', [CitraCuacaController::class, 'refresh'])->name('.refresh');
    });

    // Modul Visualisasi: CCTV Stasiun
    Route::prefix('visualisasi/cctv')->name('vis.cctv')->group(function () {
        Route::get('/', [CctvController::class, 'index']);
        Route::get('/snapshot/{channel}', [CctvController::class, 'snapshot'])->name('.snapshot');
        Route::get('/weather-overlay', [CctvController::class, 'weatherOverlay'])->name('.weather');
    });

    // Khusus Administrator
    Route::middleware('role:admin')->group(function () {
        // Modul Master Data Peralatan
        Route::prefix('sistem/peralatan')->name('sys.peralatan')->group(function () {
            Route::get('/', [PeralatanController::class, 'index']);
            Route::post('/', [PeralatanController::class, 'store'])->name('.store');
            Route::put('/{peralatan}', [PeralatanController::class, 'update'])->name('.update');
            Route::delete('/{peralatan}', [PeralatanController::class, 'destroy'])->name('.destroy');
            Route::get('/export-csv', [PeralatanController::class, 'exportCsv'])->name('.export-csv');
        });

        // Modul Pengaturan Sistem
        Route::prefix('sistem/settings')->name('sys.settings')->group(function () {
            Route::get('/', [SettingsController::class, 'index']);
            Route::put('/', [SettingsController::class, 'update'])->name('.update');
            Route::post('/test-bmkgsatu', [SettingsController::class, 'testBmkgsatu'])->name('.test-bmkgsatu');
        });

        // Modul Manajemen Pengguna & Role
        Route::prefix('sistem/users')->name('sys.users')->group(function () {
            Route::get('/', [UserManagementController::class, 'index']);
            Route::post('/', [UserManagementController::class, 'store'])->name('.store');
            Route::put('/{user}', [UserManagementController::class, 'update'])->name('.update');
            Route::delete('/{user}', [UserManagementController::class, 'destroy'])->name('.destroy');
        });

        // Modul Backup Database
        Route::prefix('sistem/backup')->name('sys.backup')->group(function () {
            Route::get('/', [BackupController::class, 'index']);
            Route::post('/run', [BackupController::class, 'run'])->name('.run');
            Route::get('/download/{filename}', [BackupController::class, 'download'])
                ->where('filename', '[A-Za-z0-9._-]+')
                ->name('.download');
            Route::delete('/{filename}', [BackupController::class, 'destroy'])
                ->where('filename', '[A-Za-z0-9._-]+')
                ->name('.destroy');
        });
    });
});