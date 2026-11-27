<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MediaController extends Controller
{
    /**
     * GET /api/media
     * Query opsional: ?search=judul &type=anime &available=true &page=2
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $media = Media::query()
            ->withCount('users')
            ->search($request->string('search')->toString())
            ->ofType($request->string('type')->toString())
            ->when($request->boolean('available'), fn ($query) => $query->available())
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return MediaResource::collection($media);
    }

    /**
     * GET /api/media/{media}
     * Menampilkan detail media beserta pengguna yang memasukkannya ke koleksi.
     */
    public function show(Media $media): MediaResource
    {
        $media->load('users');

        return new MediaResource($media);
    }

    /**
     * POST /api/media
     */
    public function store(StoreMediaRequest $request): JsonResponse
    {
        $media = Media::create($request->validated());

        return (new MediaResource($media))->response()->setStatusCode(201);
    }

    /**
     * PATCH /api/media/{media}
     */
    public function update(StoreMediaRequest $request, Media $media): MediaResource
    {
        $media->update($request->validated());

        return new MediaResource($media);
    }

    /**
     * DELETE /api/media/{media}
     * Baris pada pivot table ikut terhapus (cascadeOnDelete di migration).
     */
    public function destroy(Media $media): JsonResponse
    {
        $media->delete();

        return response()->json(['message' => 'Media berhasil dihapus']);
    }
}
