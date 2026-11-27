<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'title'        => $this->title,
            'type'         => $this->type,
            'type_label'   => $this->type_label,
            'genre'        => $this->genre,
            'release_year' => $this->release_year,
            'rating'       => $this->rating,
            'creator'      => $this->creator,
            'episodes'     => $this->episodes,
            'chapters'     => $this->chapters,
            'synopsis'     => $this->synopsis,
            'is_available' => $this->is_available,

            // Hanya muncul kalau relasi/hitungannya dimuat (eager loading)
            'users_count'  => $this->whenCounted('users'),
            'users'        => UserResource::collection($this->whenLoaded('users')),

            // Hanya muncul saat media diambil lewat relasi koleksi pengguna (data pivot)
            'added_at'     => $this->whenPivotLoaded('media_user', fn () => $this->pivot->created_at),
        ];
    }
}
