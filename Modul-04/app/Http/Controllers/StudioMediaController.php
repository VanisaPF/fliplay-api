<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/**
 * Creator Studio: CRUD konten milik creator yang sedang login.
 *
 * Lapisan proteksi:
 *   1. auth:api  -> harus membawa JWT valid           (401 jika tidak)
 *   2. role:creator -> role harus "creator"           (403 jika bukan)
 *   3. MediaPolicy  -> hanya boleh konten miliknya    (403 jika milik creator lain)
 */
class StudioMediaController extends Controller
{
    private const COVER_DISK = 'public';
    private const COVER_DIR  = 'covers';

    /** GET /api/studio/media : daftar konten milik creator ini saja */
    public function index(Request $request): AnonymousResourceCollection
    {
        $media = Media::query()
            ->with('owner')
            ->where('created_by', $request->user('api')->id)
            ->search($request->string('search')->toString())
            ->ofType($request->string('type')->toString())
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return MediaResource::collection($media);
    }

    /** GET /api/studio/media/{media} */
    public function show(Request $request, Media $media): MediaResource
    {
        Gate::forUser($request->user('api'))->authorize('view', $media);

        return new MediaResource($media->load('owner'));
    }

    /** POST /api/studio/media (multipart/form-data jika menyertakan cover) */
    public function store(StoreMediaRequest $request): JsonResponse
    {
        $data = Arr::except($request->validated(), ['cover', 'remove_cover']);

        $data['created_by'] = $request->user('api')->id;

        if ($request->hasFile('cover')) {
            $data['cover_path'] = $request->file('cover')->store(self::COVER_DIR, self::COVER_DISK);
        }

        $media = Media::create($data);

        return (new MediaResource($media->load('owner')))->response()->setStatusCode(201);
    }

    /**
     * PUT/PATCH /api/studio/media/{media}
     *
     * Catatan: PHP tidak mem-parsing multipart/form-data pada method PUT/PATCH.
     * Jika update menyertakan file, kirim sebagai POST dengan field "_method" = PATCH
     * (method spoofing Laravel). Update tanpa file boleh memakai PATCH + JSON biasa.
     */
    public function update(StoreMediaRequest $request, Media $media): MediaResource
    {
        Gate::forUser($request->user('api'))->authorize('update', $media);

        $data = Arr::except($request->validated(), ['cover', 'remove_cover']);

        if ($request->hasFile('cover')) {
            // cover baru menggantikan yang lama (file lama dihapus agar storage tidak menumpuk)
            $this->deleteCover($media->cover_path);
            $data['cover_path'] = $request->file('cover')->store(self::COVER_DIR, self::COVER_DISK);
        } elseif ($request->boolean('remove_cover')) {
            $this->deleteCover($media->cover_path);
            $data['cover_path'] = null;
        }

        $media->update($data);

        return new MediaResource($media->load('owner'));
    }

    /** DELETE /api/studio/media/{media} */
    public function destroy(Request $request, Media $media): JsonResponse
    {
        Gate::forUser($request->user('api'))->authorize('delete', $media);

        $this->deleteCover($media->cover_path);
        $media->delete();

        return response()->json(['message' => 'Media berhasil dihapus']);
    }

    private function deleteCover(?string $path): void
    {
        if ($path) {
            Storage::disk(self::COVER_DISK)->delete($path);
        }
    }
}
