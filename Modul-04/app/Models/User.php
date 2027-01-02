<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable;

    public const ROLE_USER    = 'user';
    public const ROLE_CREATOR = 'creator';

    // Role yang boleh dipilih saat register (sengaja tidak ada role admin)
    public const ROLES = [self::ROLE_USER, self::ROLE_CREATOR];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
        ];
    }

    // ---------- JWTSubject ----------

    /** Nilai yang disimpan di klaim "sub" pada token. */
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /** Klaim tambahan di payload token (informasi saja; otorisasi tetap membaca role dari database). */
    public function getJWTCustomClaims(): array
    {
        return ['role' => $this->role];
    }

    // ---------- Role ----------

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isCreator(): bool
    {
        return $this->role === self::ROLE_CREATOR;
    }

    // ---------- Relasi ----------

    /** Koleksi media yang disimpan pengguna (many-to-many, Modul 4). */
    public function media(): BelongsToMany
    {
        return $this->belongsToMany(Media::class, 'media_user')->withTimestamps();
    }

    /** Riwayat peminjaman media oleh pengguna. */
    public function loans(): HasMany
    {
        return $this->hasMany(MediaLoan::class);
    }

    /** Konten yang dibuat creator lewat Creator Studio (one-to-many). */
        /** Konten yang dibuat creator lewat Creator Studio (one-to-many). */
    public function createdMedia(): HasMany
    {
        return $this->hasMany(Media::class, 'created_by');
    }

    public function checkIns(): HasMany
    {
        return $this->hasMany(CheckIn::class);
    }
}
