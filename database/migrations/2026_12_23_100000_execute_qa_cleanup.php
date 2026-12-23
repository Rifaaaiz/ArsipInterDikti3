<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Production only, runs once: remove the accounts and data created for QA testing (usernames
 * starting with "qa_" / "qa-"), after a verified JSON backup. The four original accounts are
 * protected by the command itself. The plan was reviewed from the dry-run migration first.
 * Output (counts, backup path, remaining accounts) goes to the runtime log.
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

        $after = $this->counts();
        $remaining = DB::table('users')->orderBy('id')->get(['id', 'username', 'role', 'status'])
            ->map(fn ($u) => "{$u->id}:{$u->username}:{$u->role}:{$u->status}")
            ->implode(', ');

        fwrite(STDERR, "[qa-cleanup execute] exit={$exitCode}\n{$output}"
            .'[qa-cleanup counts] before='.json_encode($before).' after='.json_encode($after)."\n"
            ."[qa-cleanup remaining users] {$remaining}\n");

        // A failed run is only logged: throwing here would stop the container from starting.
        // The command rolls back its own transaction, so a failure leaves the data unchanged.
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
};
