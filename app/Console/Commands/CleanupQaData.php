<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Removes QA/test accounts and the data that only those accounts created.
 *
 * QA account  : username starting with "qa_" or "qa-" (case-insensitive). The original accounts
 *               listed in PROTECTED_USERNAMES are never touched.
 * QA data     : archives uploaded by a QA account, loans submitted by a QA account or made on a QA
 *               archive, their validations and replies, replies written by a QA account,
 *               notifications/sessions/tokens of QA accounts and notifications about QA loans.
 * Conflicts   : a QA account whose records are tied to non-QA data (e.g. it validated a real loan,
 *               or a real user borrowed its archive) is NOT deleted; it is set to inactive and
 *               reported, and the shared records are left in place.
 *
 * --execute writes a full backup of the application tables to the private arsip disk first and
 * aborts if the backup cannot be written and read back. Without --execute nothing is changed.
 */
class CleanupQaData extends Command
{
    public const PROTECTED_USERNAMES = ['adminpokja', 'ketuapokja', 'admintu', 'superadmin'];

    protected $signature = 'simarsip:cleanup-qa {--execute : Hapus data (tanpa opsi ini hanya laporan/dry-run)}';

    protected $description = 'Bersihkan akun QA dan data uji yang hanya dibuat akun QA';

    public function handle(): int
    {
        $plan = $this->plan();
        $this->printPlan($plan);

        if (! $this->option('execute')) {
            $this->info('Dry-run: tidak ada data yang diubah.');

            return self::SUCCESS;
        }

        if ($plan['qa_users'] === []) {
            $this->info('Tidak ada akun QA; tidak ada yang dihapus.');

            return self::SUCCESS;
        }

        $backupPath = $this->backup();
        if ($backupPath === null) {
            $this->error('Backup gagal; pembersihan dibatalkan.');

            return self::FAILURE;
        }
        $this->info("Backup: {$backupPath}");

        try {
            DB::transaction(function () use ($plan): void {
                $this->deleteRows($plan);
            });
        } catch (Throwable $e) {
            $this->error('Pembersihan gagal dan dibatalkan (rollback): '.class_basename($e).': '.$e->getMessage());

            return self::FAILURE;
        }

        $filesDeleted = $this->deleteUnreferencedFiles($plan['files']);
        $this->info('File dihapus dari penyimpanan: '.$filesDeleted.' dari '.count($plan['files']).' kandidat.');

        $report = $plan + ['backup' => $backupPath, 'files_deleted' => $filesDeleted, 'executed_at' => now()->toIso8601String()];
        Storage::disk('arsip')->put('_backup/qa-cleanup-report-'.now()->format('YmdHis').'.json', json_encode($report, JSON_PRETTY_PRINT));
        $this->info('Pembersihan selesai.');

        return self::SUCCESS;
    }

    /** @return array<string, mixed> */
    public function plan(): array
    {
        $qaUsers = DB::table('users')
            ->select('id', 'username')
            ->get()
            ->filter(fn ($u) => preg_match('/^qa[_-]/i', $u->username) === 1
                && ! in_array(strtolower($u->username), self::PROTECTED_USERNAMES, true))
            ->values();
        $qaIds = $qaUsers->pluck('id')->all();

        $arsipIds = DB::table('arsips')->whereIn('uploaded_by', $qaIds ?: [0])->pluck('id')->all();

        // A QA archive borrowed by a non-QA user is shared data: keep the archive.
        $sharedArsip = DB::table('peminjamans')
            ->whereIn('arsip_id', $arsipIds ?: [0])
            ->whereNotIn('user_id', $qaIds ?: [0])
            ->pluck('arsip_id')->unique()->all();
        $arsipIds = array_values(array_diff($arsipIds, $sharedArsip));

        $peminjamanIds = DB::table('peminjamans')
            ->where(fn ($q) => $q->whereIn('user_id', $qaIds ?: [0])->orWhereIn('arsip_id', $arsipIds ?: [0]))
            ->pluck('id')->all();

        $balasanIds = DB::table('surat_masuk_balasan')
            ->where(fn ($q) => $q->whereIn('peminjaman_id', $peminjamanIds ?: [0])
                ->orWhereIn('arsip_id', $arsipIds ?: [0]))
            ->pluck('id')->all();

        // Records of QA accounts that sit on non-QA data block deleting that account.
        $foreignValidations = DB::table('peminjaman_validations')
            ->whereIn('validator_id', $qaIds ?: [0])
            ->whereNotIn('peminjaman_id', $peminjamanIds ?: [0])
            ->get(['id', 'validator_id', 'peminjaman_id']);
        $foreignReplies = DB::table('surat_masuk_balasan')
            ->whereIn('user_id', $qaIds ?: [0])
            ->whereNotIn('id', $balasanIds ?: [0])
            ->get(['id', 'user_id', 'peminjaman_id', 'arsip_id']);
        $keptArchivesByUser = DB::table('arsips')->whereIn('id', $sharedArsip ?: [0])->get(['id', 'uploaded_by']);

        $conflictUserIds = collect()
            ->merge($foreignValidations->pluck('validator_id'))
            ->merge($foreignReplies->pluck('user_id'))
            ->merge($keptArchivesByUser->pluck('uploaded_by'))
            ->unique()->values()->all();
        $deleteUserIds = array_values(array_diff($qaIds, $conflictUserIds));

        $validationIds = DB::table('peminjaman_validations')->whereIn('peminjaman_id', $peminjamanIds ?: [0])->pluck('id')->all();
        $vitalIds = DB::table('arsip_vitals')->whereIn('arsip_id', $arsipIds ?: [0])->pluck('id')->all();

        $notificationIds = DB::table('notifications')
            ->get(['id', 'notifiable_type', 'notifiable_id', 'data'])
            ->filter(function ($n) use ($deleteUserIds, $peminjamanIds) {
                if (str_ends_with((string) $n->notifiable_type, 'User') && in_array((int) $n->notifiable_id, $deleteUserIds, true)) {
                    return true;
                }
                $data = json_decode((string) $n->data, true);

                return is_array($data) && isset($data['peminjaman_id']) && in_array((int) $data['peminjaman_id'], $peminjamanIds, true);
            })
            ->pluck('id')->values()->all();

        $files = collect()
            ->merge(DB::table('arsips')->whereIn('id', $arsipIds ?: [0])->pluck('file_path'))
            ->merge(DB::table('peminjamans')->whereIn('id', $peminjamanIds ?: [0])->pluck('file_pengajuan'))
            ->merge(DB::table('surat_masuk_balasan')->whereIn('id', $balasanIds ?: [0])->pluck('attachment_path'))
            ->filter()->unique()->values()->all();

        return [
            'protected_usernames' => self::PROTECTED_USERNAMES,
            'qa_users' => $qaUsers->map(fn ($u) => ['id' => $u->id, 'username' => $u->username])->all(),
            'delete_user_ids' => $deleteUserIds,
            'deactivate_user_ids' => $conflictUserIds,
            'conflicts' => [
                'validations_on_non_qa_loans' => $foreignValidations->pluck('id')->all(),
                'replies_on_non_qa_data' => $foreignReplies->pluck('id')->all(),
                'qa_archives_borrowed_by_non_qa' => $sharedArsip,
            ],
            'arsip_ids' => $arsipIds,
            'arsip_vital_ids' => $vitalIds,
            'peminjaman_ids' => $peminjamanIds,
            'validation_ids' => $validationIds,
            'balasan_ids' => $balasanIds,
            'notification_ids' => $notificationIds,
            'files' => $files,
        ];
    }

    /** @param array<string, mixed> $plan */
    private function deleteRows(array $plan): void
    {
        $counts = [];
        $counts['notifications'] = DB::table('notifications')->whereIn('id', $plan['notification_ids'] ?: ['-'])->delete();
        $counts['surat_masuk_balasan'] = DB::table('surat_masuk_balasan')->whereIn('id', $plan['balasan_ids'] ?: [0])->delete();
        $counts['peminjaman_validations'] = DB::table('peminjaman_validations')->whereIn('id', $plan['validation_ids'] ?: [0])->delete();
        $counts['peminjamans'] = DB::table('peminjamans')->whereIn('id', $plan['peminjaman_ids'] ?: [0])->delete();
        $counts['arsip_vitals'] = DB::table('arsip_vitals')->whereIn('id', $plan['arsip_vital_ids'] ?: [0])->delete();
        $counts['arsips'] = DB::table('arsips')->whereIn('id', $plan['arsip_ids'] ?: [0])->delete();

        $userIds = $plan['delete_user_ids'] ?: [0];
        if (Schema::hasTable('sessions')) {
            $counts['sessions'] = DB::table('sessions')->whereIn('user_id', array_merge($userIds, $plan['deactivate_user_ids']))->delete();
        }
        if (Schema::hasTable('personal_access_tokens')) {
            $counts['personal_access_tokens'] = DB::table('personal_access_tokens')
                ->where('tokenable_type', 'like', '%User')->whereIn('tokenable_id', $userIds)->delete();
        }
        $counts['users_deleted'] = DB::table('users')->whereIn('id', $userIds)
            ->whereNotIn(DB::raw('LOWER(username)'), self::PROTECTED_USERNAMES)->delete();
        $counts['users_deactivated'] = DB::table('users')->whereIn('id', $plan['deactivate_user_ids'] ?: [0])
            ->whereNotIn(DB::raw('LOWER(username)'), self::PROTECTED_USERNAMES)->update(['status' => 'inactive']);

        foreach ($counts as $table => $count) {
            $this->line(str_pad('dihapus/diubah '.$table, 40).$count);
        }
    }

    /** @param list<string> $paths */
    private function deleteUnreferencedFiles(array $paths): int
    {
        $disk = Storage::disk('arsip');
        $deleted = 0;
        foreach ($paths as $path) {
            $stillUsed = DB::table('arsips')->where('file_path', $path)->exists()
                || DB::table('peminjamans')->where('file_pengajuan', $path)->exists()
                || DB::table('surat_masuk_balasan')->where('attachment_path', $path)->exists();
            if ($stillUsed) {
                continue;
            }
            try {
                if ($disk->exists($path) && $disk->delete($path)) {
                    $deleted++;
                }
            } catch (Throwable $e) {
                $this->warn("Gagal menghapus file {$path}: ".class_basename($e));
            }
        }

        return $deleted;
    }

    private function backup(): ?string
    {
        $data = [];
        foreach (array_merge(TransferData::TABLES, ['sessions']) as $table) {
            if (Schema::hasTable($table)) {
                $data[$table] = DB::table($table)->get()->map(fn ($row) => (array) $row)->all();
            }
        }
        $payload = gzencode(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 9);
        $path = '_backup/pre-qa-cleanup-'.now()->format('YmdHis').'.json.gz';

        try {
            $disk = Storage::disk('arsip');
            $disk->put($path, $payload);
            $readBack = $disk->get($path);
        } catch (Throwable $e) {
            $this->error('Backup gagal: '.class_basename($e).': '.$e->getMessage());

            return null;
        }

        return $readBack === $payload ? $path : null;
    }

    /** @param array<string, mixed> $plan */
    private function printPlan(array $plan): void
    {
        $this->line('Akun asli dilindungi : '.implode(', ', $plan['protected_usernames']));
        $this->line('Akun QA ditemukan    : '.count($plan['qa_users']).' ('.implode(', ', array_column($plan['qa_users'], 'username')).')');
        $this->line('Akun QA dihapus      : '.count($plan['delete_user_ids']));
        $this->line('Akun QA dinonaktifkan: '.count($plan['deactivate_user_ids']).' (terkait data non-QA)');
        foreach (['arsip_ids' => 'Arsip', 'arsip_vital_ids' => 'Arsip vital', 'peminjaman_ids' => 'Peminjaman',
            'validation_ids' => 'Validasi', 'balasan_ids' => 'Balasan', 'notification_ids' => 'Notifikasi', 'files' => 'File'] as $key => $label) {
            $this->line(str_pad($label, 21).': '.count($plan[$key]));
        }
        $this->line('Konflik              : '.json_encode($plan['conflicts']));
        $this->line('ID arsip             : '.implode(',', $plan['arsip_ids']));
        $this->line('ID peminjaman        : '.implode(',', $plan['peminjaman_ids']));
    }
}
