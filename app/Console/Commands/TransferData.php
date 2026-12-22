<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Memindahkan data aplikasi antar database (mis. dev -> production) lewat disk "arsip".
 *
 * export: membaca tabel aplikasi dari database aktif, menulis JSON terkompresi ke disk arsip.
 * import: hanya berjalan bila tabel users masih kosong (database baru); mengganti isi tabel
 *         referensi hasil migration dengan data hasil export, lalu menghapus file dump.
 *
 * Tidak menyentuh tabel migrations, sessions, cache, token, atau failed_jobs.
 */
class TransferData extends Command
{
    public const DUMP_PATH = '_transfer/simarsip-data.json.gz';

    public const TABLES = [
        'roles',
        'pokjas',
        'jenis_surats',
        'sifat_surats',
        'klasifikasi_arsips',
        'users',
        'arsips',
        'arsip_vitals',
        'peminjamans',
        'peminjaman_validations',
        'surat_masuk_balasan',
        'notifications',
    ];

    protected $signature = 'simarsip:transfer-data {action : export|import} {--keep-dump : Jangan hapus file dump setelah import}';

    protected $description = 'Export/import data aplikasi lewat disk arsip (sekali pakai untuk database baru)';

    public function handle(): int
    {
        return match ($this->argument('action')) {
            'export' => $this->export(),
            'import' => $this->import(),
            default => $this->fail('Aksi harus export atau import.'),
        };
    }

    private function export(): int
    {
        $data = [];
        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $data[$table] = DB::table($table)->orderBy(
                Schema::hasColumn($table, 'id') ? 'id' : DB::raw('1')
            )->get()->map(fn ($row) => (array) $row)->all();
            $this->line(str_pad($table, 28).count($data[$table]));
        }

        $payload = gzencode(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 9);
        Storage::disk('arsip')->put(self::DUMP_PATH, $payload);
        $this->info('Dump tersimpan di disk arsip ('.strlen($payload).' bytes).');

        return self::SUCCESS;
    }

    private function import(): int
    {
        if (DB::table('users')->exists()) {
            $this->info('Tabel users sudah berisi data; import dilewati.');

            return self::SUCCESS;
        }

        $disk = Storage::disk('arsip');
        if (! $disk->exists(self::DUMP_PATH)) {
            $this->error('File dump tidak ditemukan di disk arsip.');

            return self::FAILURE;
        }

        $data = json_decode(gzdecode($disk->get(self::DUMP_PATH)), true, 512, JSON_THROW_ON_ERROR);

        Schema::disableForeignKeyConstraints();
        DB::beginTransaction();
        try {
            foreach (self::TABLES as $table) {
                if (! isset($data[$table]) || ! Schema::hasTable($table)) {
                    continue;
                }
                $columns = array_flip(Schema::getColumnListing($table));
                DB::table($table)->delete();
                foreach (array_chunk($data[$table], 200) as $chunk) {
                    DB::table($table)->insert(array_map(
                        fn (array $row) => array_intersect_key($row, $columns),
                        $chunk
                    ));
                }
                $this->line(str_pad($table, 28).count($data[$table]));
            }
            DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();
            Schema::enableForeignKeyConstraints();
            $this->error('Import gagal: '.class_basename($e).': '.$e->getMessage());

            return self::FAILURE;
        }
        Schema::enableForeignKeyConstraints();

        if (! $this->option('keep-dump')) {
            $disk->delete(self::DUMP_PATH);
        }
        $this->info('Import selesai.');

        return self::SUCCESS;
    }
}
