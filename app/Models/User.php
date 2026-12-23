<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Models\Role;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'username',
        'name',
        'email',
        'password',
        'role_id',
        'pokja_id',
        'status',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function pokja()
    {
        return $this->belongsTo(Pokja::class, 'pokja_id');
    }

    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function peminjamans()
    {
        return $this->hasMany(Peminjaman::class, 'user_id');
    }

    public function arsips()
    {
        return $this->hasMany(Arsip::class, 'uploaded_by');
    }

    public function suratMasukBalasans()
    {
        return $this->hasMany(SuratMasukBalasan::class, 'user_id');
    }

    public function validations()
    {
        return $this->hasMany(PeminjamanValidation::class, 'validator_id');
    }

    /**
     * Only active accounts may log in or keep a session. The column defaults to "active",
     * so a model that has not been reloaded from the database (status null) counts as active.
     */
    public function isActive(): bool
    {
        return ($this->status ?? 'active') === 'active';
    }
}
