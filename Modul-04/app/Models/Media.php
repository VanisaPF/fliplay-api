<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
        'created_by',
        'cover_path',
    ];

    protected $casts = [
        'release_year' => 'integer',
        'rating'       => 'float',
        'episodes'     => 'integer',
        'chapters'     => 'integer',
        'is_available' => 'boolean',
    ];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'media_user')->withTimestamps();
    }

    /** Pemilik konten (creator yang membuatnya di Creator Studio). */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * URL publik cover. File ada di storage/app/public dan dilayani lewat symlink public/storage
     * (php artisan storage:link). asset() memakai host request saat ini, jadi URL otomatis
     * benar di 127.0.0.1:8000, localhost, atau domain lain tanpa mengubah APP_URL.
     */
    protected function coverUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->cover_path ? asset('storage/'.$this->cover_path) : null
        );
    }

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
