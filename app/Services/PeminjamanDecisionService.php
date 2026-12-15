<?php

namespace App\Services;

use App\Models\Peminjaman;
use App\Models\PeminjamanValidation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PeminjamanDecisionService
{
    public function decideAsKetua(Peminjaman $peminjaman, User $user, bool $approved, ?string $reason): void
    {
        DB::transaction(function () use ($peminjaman, $user, $approved, $reason): void {
            $locked = Peminjaman::query()
                ->whereKey($peminjaman->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                Peminjaman::needsKetuaValidation()->whereKey($locked->id)->exists(),
                409,
                'Peminjaman sudah diproses sebelumnya.'
            );

            PeminjamanValidation::create([
                'peminjaman_id' => $locked->id,
                'validator_id' => $user->id,
                'status' => $approved ? 'disetujui' : 'ditolak',
                'alasan_penolakan' => $approved ? null : $reason,
                'validated_at' => now(),
            ]);

            if (! $approved) {
                $locked->update(['status' => 'ditolak']);
            }
        });
    }

    public function decideAsFinal(Peminjaman $peminjaman, User $user, bool $approved, ?string $reason): bool
    {
        return DB::transaction(function () use ($peminjaman, $user, $approved, $reason): bool {
            $locked = Peminjaman::query()
                ->whereKey($peminjaman->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'menunggu_validasi') {
                return false;
            }

            abort_unless(Peminjaman::readyForFinalValidation()->whereKey($locked->id)->exists(), 403);

            PeminjamanValidation::create([
                'peminjaman_id' => $locked->id,
                'validator_id' => $user->id,
                'status' => $approved ? 'disetujui' : 'ditolak',
                'alasan_penolakan' => $approved ? null : $reason,
                'validated_at' => now(),
            ]);

            $locked->update(['status' => $approved ? 'disetujui' : 'ditolak']);

            return true;
        });
    }
}
