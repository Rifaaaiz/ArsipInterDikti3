<?php

namespace App\Console\Commands;

use App\Models\Peminjaman;
use App\Models\User;
use App\Notifications\LoanPeriodEndedNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CompleteExpiredPeminjamans extends Command
{
    protected $signature = 'peminjaman:complete-expired';

    protected $description = 'Notify borrowers and related heads after a loan period ends';

    public function handle(): int
    {
        $processed = 0;

        Peminjaman::query()
            ->where('status', 'aktif')
            ->whereNotNull('tanggal_selesai')
            ->whereDate('tanggal_selesai', '<', now()->toDateString())
            ->select('id')
            ->orderBy('id')
            ->chunkById(100, function ($loans) use (&$processed): void {
                foreach ($loans as $candidate) {
                    DB::transaction(function () use ($candidate, &$processed): void {
                        $peminjaman = Peminjaman::query()
                            ->with(['user.role', 'arsip'])
                            ->lockForUpdate()
                            ->find($candidate->id);

                        if (
                            ! $peminjaman
                            || $peminjaman->status !== 'aktif'
                            || ! $peminjaman->tanggal_selesai
                            || $peminjaman->tanggal_selesai->toDateString() >= now()->toDateString()
                        ) {
                            return;
                        }

                        $borrower = $peminjaman->user;
                        if (! $borrower) {
                            return;
                        }

                        $archiveName = $peminjaman->arsip?->nama_arsip
                            ?: $peminjaman->nama_surat
                            ?: 'arsip';

                        $this->notifyOnce(
                            $borrower,
                            $peminjaman->id,
                            'Masa Peminjaman Arsip Telah Selesai',
                            'Masa peminjaman arsip "'.$archiveName.'" telah berakhir. Silakan lakukan pengembalian arsip sesuai ketentuan yang berlaku.'
                        );

                        if ($borrower->pokja_id) {
                            $chairMessage = 'Masa peminjaman arsip "'.$archiveName.'" oleh "'
                                .($borrower->name ?: $borrower->username)
                                .'" telah berakhir. Silakan periksa status pengembalian arsip tersebut.';

                            User::query()
                                ->where('pokja_id', $borrower->pokja_id)
                                ->where('id', '!=', $borrower->id)
                                ->whereHas('role', fn ($query) => $query->where('slug', 'ketua_pokja'))
                                ->get()
                                ->each(fn (User $chair) => $this->notifyOnce(
                                    $chair,
                                    $peminjaman->id,
                                    'Masa Peminjaman Arsip Telah Berakhir',
                                    $chairMessage
                                ));
                        }

                        $peminjaman->update([
                            'status' => 'selesai',
                            'updated_at' => now(),
                        ]);
                        $processed++;
                    });
                }
            });

        $this->info("Processed {$processed} expired loan(s).");

        return self::SUCCESS;
    }

    private function notifyOnce(User $recipient, int $peminjamanId, string $title, string $message): void
    {
        $alreadyNotified = $recipient->notifications()
            ->where('type', LoanPeriodEndedNotification::class)
            ->where('data->peminjaman_id', $peminjamanId)
            ->exists();

        if ($alreadyNotified) {
            return;
        }

        $recipient->notify(new LoanPeriodEndedNotification($title, $message, $peminjamanId));
    }
}
