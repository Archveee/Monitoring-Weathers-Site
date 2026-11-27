<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class BackupDatabaseCommand extends Command
{
    protected $signature = 'bmkg:backup-database {--keep=14 : Jumlah hari penyimpanan backup}';

    protected $description = 'Membuat backup database (SQLite/MySQL) ke direktori privat dan membersihkan file lama';

    public function handle(): int
    {
        $backupDir = storage_path('app/private/backups');
        File::ensureDirectoryExists($backupDir);

        $connection = config('database.default');
        $driver = config("database.connections.{$connection}.driver");
        $timestamp = now()->format('Y-m-d_H-i-s');

        if ($driver === 'sqlite') {
            $dbPath = config("database.connections.{$connection}.database");
            if (!File::exists($dbPath)) {
                $this->error("File database SQLite tidak ditemukan di: {$dbPath}");
                return self::FAILURE;
            }

            $filename = "backup_stamet_sabang_{$timestamp}.sqlite";
            $targetPath = "{$backupDir}/{$filename}";

            // Gunakan VACUUM INTO agar konsisten saat database aktif dipakai
            try {
                DB::statement("VACUUM INTO '".str_replace("'", "''", $targetPath)."'");
            } catch (\Throwable) {
                File::copy($dbPath, $targetPath);
            }

            $this->info("Backup SQLite berhasil: {$filename}");
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            $host = config("database.connections.{$connection}.host");
            $port = config("database.connections.{$connection}.port", 3306);
            $database = config("database.connections.{$connection}.database");
            $username = config("database.connections.{$connection}.username");
            $password = config("database.connections.{$connection}.password");

            $filename = "backup_stamet_sabang_{$timestamp}.sql";
            $targetPath = "{$backupDir}/{$filename}";

            $process = new Process([
                'mysqldump',
                "--host={$host}",
                "--port={$port}",
                "--user={$username}",
                '--single-transaction',
                '--routines',
                '--triggers',
                $database,
            ], null, ['MYSQL_PWD' => (string) $password]);

            $process->setTimeout(120);
            $process->run();

            if (!$process->isSuccessful()) {
                $this->error('Gagal menjalankan mysqldump: '.$process->getErrorOutput());
                return self::FAILURE;
            }

            File::put($targetPath, $process->getOutput());
            $this->info("Backup MySQL berhasil: {$filename}");
        } else {
            $this->error("Driver database [{$driver}] belum didukung untuk backup otomatis.");
            return self::FAILURE;
        }

        // Hapus backup yang lebih tua dari opsi --keep hari
        $keepDays = max(1, (int) $this->option('keep'));
        $cutoff = now()->subDays($keepDays)->timestamp;

        foreach (File::files($backupDir) as $file) {
            if ($file->getMTime() < $cutoff) {
                File::delete($file->getPathname());
            }
        }

        return self::SUCCESS;
    }
}