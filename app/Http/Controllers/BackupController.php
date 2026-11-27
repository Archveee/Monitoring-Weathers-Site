<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    private string $backupDir;

    public function __construct()
    {
        $this->backupDir = storage_path('app/private/backups');
    }

    public function index(): View
    {
        File::ensureDirectoryExists($this->backupDir);

        $backups = collect(File::files($this->backupDir))
            ->map(function ($file) {
                return [
                    'name' => $file->getFilename(),
                    'size' => $this->formatBytes($file->getSize()),
                    'created_at' => Carbon::createFromTimestamp($file->getMTime())->timezone('Asia/Jakarta'),
                ];
            })
            ->sortByDesc('created_at')
            ->values();

        return view('modules.sistem.backup', [
            'backups' => $backups,
            'driver' => config('database.connections.'.config('database.default').'.driver'),
        ]);
    }

    public function run(): RedirectResponse
    {
        $exitCode = Artisan::call('bmkg:backup-database');

        if ($exitCode !== 0) {
            return back()->with('error', 'Backup gagal dijalankan: '.trim(Artisan::output()));
        }

        return back()->with('success', 'Backup database baru berhasil dibuat.');
    }

    public function download(string $filename): BinaryFileResponse
    {
        $safeName = basename($filename);
        abort_unless(preg_match('/^[a-zA-Z0-9._-]+$/', $safeName) === 1, 400, 'Nama file tidak valid.');

        $fullPath = $this->backupDir.'/'.$safeName;
        abort_unless(File::exists($fullPath), 404, 'File backup tidak ditemukan.');

        return response()->download($fullPath, $safeName);
    }

    public function destroy(string $filename): RedirectResponse
    {
        $safeName = basename($filename);
        abort_unless(preg_match('/^[a-zA-Z0-9._-]+$/', $safeName) === 1, 400, 'Nama file tidak valid.');

        $fullPath = $this->backupDir.'/'.$safeName;
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }

        return back()->with('success', "File backup {$safeName} berhasil dihapus.");
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, 2).' '.$units[$i];
    }
}