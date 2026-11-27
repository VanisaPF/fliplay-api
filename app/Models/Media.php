<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Media extends Model
{
    use HasFactory;

    // Konstanta class, diakses lewat Media::TYPES (scope resolution operator, Modul 3)
    public const TYPES = ['anime', 'drama', 'manga', 'light_novel'];

    // Dituliskan eksplisit supaya tidak bergantung pada pluralisasi otomatis Laravel
    protected $table = 'media';

    protected $fillable = [
        'title',
        'type',
        'genre',
        'release_year',
        'rating',
        'creator',
        'episodes',
        'chapters',
        'synopsis',
        'is_available',
    ];

    protected $casts = [
        'release_year' => 'integer',
        'rating'       => 'float',
        'episodes'     => 'integer',
        'chapters'     => 'integer',
        'is_available' => 'boolean',
    ];

    // ---------- Relasi many-to-many: pengguna yang memasukkan media ini ke koleksinya ----------
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'media_user')->withTimestamps();
    }

    // ---------- Accessor: label tipe yang enak dibaca ----------
    protected function typeLabel(): Attribute
    {
        return Attribute::make(
            get: fn () => match ($this->type) {
                'anime'       => 'Anime',
                'drama'       => 'Drama',
                'manga'       => 'Manga',
                'light_novel' => 'Light Novel',
                default       => ucfirst((string) $this->type),
            }
        );
    }

    // ---------- Query scope (dipakai untuk filter pada endpoint index) ----------
    public function scopeSearch(Builder $query, string $keyword = ''): Builder
    {
        return $query->when(
            $keyword !== '',
            fn (Builder $q) => $q->where('title', 'like', "%{$keyword}%")
        );
    }

    public function scopeOfType(Builder $query, string $type = ''): Builder
    {
        return $query->when(
            $type !== '',
            fn (Builder $q) => $q->where('type', $type)
        );
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_available', true);
    }
}
