<?php

namespace App\Console\Commands;

use App\Filesystem\CloudinaryPrivateAdapter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Menyalin file lama dari storage/app/public ke Cloudinary privat.
 * Path di database TIDAK diubah; file lokal TIDAK dihapus.
 * Jalankan dari mesin yang masih memiliki folder storage/app/public,
 * dengan ARSIP_STORAGE=cloudinary dan kredensial Cloudinary di .env.
 */
class SyncArsipFilesToCloudinary extends Command
{
    protected $signature = 'arsip:sync-cloudinary {--dry-run : Hanya tampilkan rencana, tanpa upload}';

    protected $description = 'Salin file arsip lama (disk public) ke Cloudinary privat tanpa mengubah database';

    public function handle(): int
    {
        $arsipDisk = Storage::disk('arsip');
        $adapter = $arsipDisk->getAdapter();

        if (! $adapter instanceof CloudinaryPrivateAdapter) {
            $this->error('Disk "arsip" belum memakai Cloudinary. Set ARSIP_STORAGE=cloudinary lalu jalankan php artisan config:clear.');

            return self::FAILURE;
        }

        $local = Storage::disk('public');
        $paths = collect()
            ->merge(DB::table('arsips')->whereNotNull('file_path')->pluck('file_path'))
            ->merge(DB::table('peminjamans')->whereNotNull('file_pengajuan')->pluck('file_pengajuan'))
            ->merge(DB::table('surat_masuk_balasan')->whereNotNull('attachment_path')->pluck('attachment_path'))
            ->filter()
            ->unique()
            ->values();

        $stats = ['uploaded' => 0, 'already' => 0, 'missing_local' => 0, 'failed' => 0];
        $this->info("Path file di database: {$paths->count()}");

        foreach ($paths as $path) {
            if (! $local->exists($path)) {
                $stats['missing_local']++;
                $this->warn("Tidak ada di lokal: {$path}");

                continue;
            }

            if ($adapter->existsInCloud($path)) {
                $stats['already']++;

                continue;
            }

            if ($this->option('dry-run')) {
                $this->line("Akan diunggah: {$path}");
                $stats['uploaded']++;

                continue;
            }

            try {
                $stream = $local->readStream($path);
                $arsipDisk->writeStream($path, $stream);
                if (is_resource($stream)) {
                    fclose($stream);
                }

                // CDN bisa menyimpan cache 404 dari pengecekan sebelum upload; beri waktu.
                $verified = false;
                for ($i = 0; $i < 6 && ! $verified; $i++) {
                    $verified = $adapter->existsInCloud($path);
                    if (! $verified) {
                        sleep(5);
                    }
                }
                if (! $verified) {
                    throw new \RuntimeException('verifikasi setelah upload gagal');
                }

                $stats['uploaded']++;
                $this->line("OK: {$path}");
            } catch (Throwable $e) {
                $stats['failed']++;
                $this->error("GAGAL: {$path} (".class_basename($e).')');
            }
        }

        $this->table(['Diunggah'.($this->option('dry-run') ? ' (rencana)' : ''), 'Sudah ada', 'Tidak ada di lokal', 'Gagal'], [array_values($stats)]);

        return $stats['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
