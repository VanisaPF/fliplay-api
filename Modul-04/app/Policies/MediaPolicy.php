<?php

namespace App\Policies;

use App\Models\Media;
use App\Models\User;

/**
 * Otorisasi tingkat data (record): role "creator" saja tidak cukup,
 * creator hanya boleh mengelola konten miliknya sendiri.
 * Policy ini ditemukan otomatis oleh Laravel (App\Models\Media -> App\Policies\MediaPolicy).
 */
class MediaPolicy
{
    public function view(User $user, Media $media): bool
    {
        return $this->owns($user, $media);
    }

    public function update(User $user, Media $media): bool
    {
        return $this->owns($user, $media);
    }

    public function delete(User $user, Media $media): bool
    {
        return $this->owns($user, $media);
    }

    private function owns(User $user, Media $media): bool
    {
        return $user->isCreator() && $media->created_by === $user->id;
    }
}
