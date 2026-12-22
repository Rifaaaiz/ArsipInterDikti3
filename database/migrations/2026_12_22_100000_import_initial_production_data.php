<?php

use App\Console\Commands\TransferData;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Impor data awal satu kali ke database production yang masih kosong.
 * Hanya aktif di environment production dengan penyimpanan Cloudinary;
 * di lokal dan pengujian migration ini tidak melakukan apa pun.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! app()->environment('production')
            || config('filesystems.disks.arsip.driver') !== 'cloudinary_private'
            || DB::table('users')->exists()) {
            return;
        }

        $exit = Artisan::call('simarsip:transfer-data', ['action' => 'import']);
        fwrite(STDERR, Artisan::output());

        if ($exit !== 0) {
            throw new RuntimeException('Import data awal gagal ('.TransferData::DUMP_PATH.').');
        }
    }

    public function down(): void
    {
        // Sengaja kosong: data tidak dihapus saat rollback.
    }
};
