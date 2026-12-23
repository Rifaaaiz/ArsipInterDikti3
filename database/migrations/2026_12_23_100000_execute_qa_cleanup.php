<?php

use Cloudinary\Cloudinary;
use Cloudinary\Configuration\Configuration;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Production only, runs once: remove the accounts and data created for QA testing (usernames
 * starting with "qa_" / "qa-"), after a verified JSON backup. The four original accounts are
 * protected by the command itself. The plan was reviewed from the dry-run migration first.
 * Output (counts, backup path, cleanup report, remaining accounts) goes to the runtime log.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! app()->environment('production') || config('filesystems.disks.arsip.driver') !== 'cloudinary_private') {
            return;
        }

        $before = $this->counts();

        $exitCode = Artisan::call('simarsip:cleanup-qa', ['--execute' => true]);
        $output = Artisan::output();

        // Logging must never fail the migration: the cleanup itself has already committed.
        try {
            $after = $this->counts();
            $remaining = DB::table('users')->orderBy('id')->get(['id', 'username', 'role_id', 'status'])
                ->map(fn ($u) => "{$u->id}:{$u->username}:role{$u->role_id}:{$u->status}")
                ->implode(', ');

            fwrite(STDERR, "[qa-cleanup execute] exit={$exitCode}\n{$output}"
                .'[qa-cleanup counts] before='.json_encode($before).' after='.json_encode($after)."\n"
                ."[qa-cleanup remaining users] {$remaining}\n");

            foreach ($this->backupFiles() as $path) {
                if (str_contains($path, 'qa-cleanup-report-')) {
                    $report = json_decode((string) Storage::disk('arsip')->get($path), true) ?: [];
                    $summary = array_map(fn ($v) => is_array($v) ? count($v) : $v, $report);
                    fwrite(STDERR, "[qa-cleanup report] {$path} ".json_encode($summary)
                        .' arsip_ids='.implode(',', $report['arsip_ids'] ?? [])
                        .' peminjaman_ids='.implode(',', $report['peminjaman_ids'] ?? [])
                        .' qa_users='.implode(',', array_column($report['qa_users'] ?? [], 'username'))."\n");
                } else {
                    fwrite(STDERR, "[qa-cleanup backup] {$path}\n");
                }
            }
        } catch (Throwable $e) {
            fwrite(STDERR, "[qa-cleanup execute] exit={$exitCode}\n{$output}[qa-cleanup log error] ".class_basename($e).': '.$e->getMessage()."\n");
        }
    }

    public function down(): void
    {
        // Irreversible by design; restore from the backup file written by the command if needed.
    }

    /** @return array<string, int> */
    private function counts(): array
    {
        $counts = [];
        foreach (['users', 'arsips', 'arsip_vitals', 'peminjamans', 'peminjaman_validations', 'surat_masuk_balasan', 'notifications'] as $table) {
            $counts[$table] = DB::getSchemaBuilder()->hasTable($table) ? DB::table($table)->count() : -1;
        }

        return $counts;
    }

    /**
     * Backup and report files written by the cleanup command. The storage adapter cannot list
     * folders, so ask the Cloudinary Admin API for the private raw assets under _backup/.
     *
     * @return list<string>
     */
    private function backupFiles(): array
    {
        $prefix = trim((string) config('filesystems.disks.arsip.prefix', 'simarsip'), '/');
        $api = (new Cloudinary(new Configuration((string) config('cloudinary.cloud_url'))))->adminApi();
        $result = $api->assets([
            'resource_type' => 'raw',
            'type' => 'authenticated',
            'prefix' => ($prefix === '' ? '' : $prefix.'/').'_backup/',
            'max_results' => 50,
        ]);

        $paths = [];
        foreach ($result['resources'] ?? [] as $resource) {
            $id = (string) $resource['public_id'];
            $paths[] = $prefix === '' ? $id : substr($id, strlen($prefix) + 1);
        }
        sort($paths);

        return $paths;
    }
};
