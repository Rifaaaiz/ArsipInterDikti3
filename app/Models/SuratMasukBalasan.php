<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SuratMasukBalasan extends Model
{
    use HasFactory;

    protected $table = 'surat_masuk_balasan';

    protected $fillable = [
        'arsip_id',
        'peminjaman_id',
        'user_id',
        'sender_pokja_id',
        'recipient_pokja_id',
        'isi_balasan',
        'attachment_path',
    ];

    public function peminjaman()
    {
        return $this->belongsTo(Peminjaman::class, 'peminjaman_id');
    }

    public function arsip()
    {
        return $this->belongsTo(Arsip::class, 'arsip_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function senderPokja()
    {
        return $this->belongsTo(Pokja::class, 'sender_pokja_id');
    }

    public function recipientPokja()
    {
        return $this->belongsTo(Pokja::class, 'recipient_pokja_id');
    }

    public function scopeSentByPokja(Builder $query, int $pokjaId): Builder
    {
        return $query->where(function (Builder $senderQuery) use ($pokjaId) {
            $senderQuery->where('sender_pokja_id', $pokjaId)
                ->orWhere(function (Builder $legacyQuery) use ($pokjaId) {
                    $legacyQuery->whereNull('sender_pokja_id')
                        ->whereHas('user', fn (Builder $userQuery) => $userQuery->where('pokja_id', $pokjaId));
                });
        });
    }

    public function scopeSentByOtherPokja(Builder $query, int $pokjaId): Builder
    {
        return $query->where(function (Builder $senderQuery) use ($pokjaId) {
            $senderQuery->whereNotNull('sender_pokja_id')
                ->where('sender_pokja_id', '<>', $pokjaId)
                ->orWhere(function (Builder $legacyQuery) use ($pokjaId) {
                    $legacyQuery->whereNull('sender_pokja_id')
                        ->whereHas('user', fn (Builder $userQuery) => $userQuery->where('pokja_id', '<>', $pokjaId));
                });
        });
    }

    public function scopeAddressedToPokja(Builder $query, int $pokjaId): Builder
    {
        return $query->where(function (Builder $recipientQuery) use ($pokjaId) {
            $recipientQuery->where('recipient_pokja_id', $pokjaId)
                ->orWhere(function (Builder $legacyQuery) use ($pokjaId) {
                    $legacyQuery->whereNull('recipient_pokja_id')
                        ->whereHas('arsip.uploader', fn (Builder $uploaderQuery) => $uploaderQuery->where('pokja_id', $pokjaId));
                });
        });
    }

    public function scopeAddressedToOtherPokja(Builder $query, int $pokjaId): Builder
    {
        return $query->where(function (Builder $recipientQuery) use ($pokjaId) {
            $recipientQuery->whereNotNull('recipient_pokja_id')
                ->where('recipient_pokja_id', '<>', $pokjaId)
                ->orWhere(function (Builder $legacyQuery) use ($pokjaId) {
                    $legacyQuery->whereNull('recipient_pokja_id')
                        ->whereHas('arsip.uploader', fn (Builder $uploaderQuery) => $uploaderQuery
                            ->whereNotNull('pokja_id')
                            ->where('pokja_id', '<>', $pokjaId));
                });
        });
    }
}
