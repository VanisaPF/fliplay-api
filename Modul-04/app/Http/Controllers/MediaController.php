<?php

namespace App\Http\Controllers;

use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Katalog media (PUBLIC): siapa pun boleh melihat tanpa login.
 *
 * Operasi tulis (tambah/ubah/hapus) dipindahkan ke StudioMediaController
 * karena sekarang hanya boleh dilakukan creator lewat Creator Studio.
 */
class MediaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $media = Media::query()
            ->with('owner')
            ->withCount('users')
            ->search($request->string('search')->toString())
            ->ofType($request->string('type')->toString())
            ->when($request->boolean('available'), fn ($query) => $query->available())
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return MediaResource::collection($media);
    }

    public function show(Media $media): MediaResource
    {
        // Endpoint publik: hanya jumlah penyimpan, bukan daftar pengguna (email = data pribadi)
        $media->load('owner')->loadCount('users');

        return new MediaResource($media);
    }
}
