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

            // File upload: path disimpan di database, URL publik dibentuk dari path tersebut
            'cover_path'   => $this->cover_path,
            'cover_url'    => $this->cover_url,
            'owner'        => $this->whenLoaded('owner', fn () => $this->owner
                ? ['id' => $this->owner->id, 'name' => $this->owner->name]
                : null),

            'users_count'  => $this->whenCounted('users'),
            'users'        => UserResource::collection($this->whenLoaded('users')),

            'added_at'     => $this->whenPivotLoaded('media_user', fn () => $this->pivot->created_at),
        ];
    }
}
