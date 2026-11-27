<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddToCollectionRequest;
use App\Http\Resources\MediaResource;
use App\Http\Resources\UserResource;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    /**
     * GET /api/users
     */
    public function index(): AnonymousResourceCollection
    {
        $users = User::withCount('media')->orderBy('id')->paginate(10);

        return UserResource::collection($users);
    }

    /**
     * GET /api/users/{user}
     * Detail pengguna beserta koleksi medianya (eager loading).
     */
    public function show(User $user): UserResource
    {
        $user->load('media');

        return new UserResource($user);
    }

    /**
     * GET /api/users/{user}/collection
     */
    public function collection(User $user): AnonymousResourceCollection
    {
        $media = $user->media()->orderByDesc('media_user.created_at')->get();

        return MediaResource::collection($media);
    }

    /**
     * POST /api/users/{user}/collection   body: { "media_id": 2 }
     * Custom action: mengubah relasi (attach) tanpa CRUD standar.
     *
     * Polanya "baca kondisi -> validasi -> ubah", jadi dibungkus DB::transaction()
     * dengan lockForUpdate() seperti pada Modul 4 bagian 4.4 (race condition).
     */
    public function addToCollection(AddToCollectionRequest $request, User $user): JsonResponse
    {
        return DB::transaction(function () use ($request, $user) {
            $media = Media::whereKey($request->validated('media_id'))
                ->lockForUpdate()
                ->firstOrFail();

            if (! $media->is_available) {
                return response()->json(['message' => 'Media sedang tidak tersedia'], 409);
            }

            if ($user->media()->where('media_id', $media->id)->exists()) {
                return response()->json(['message' => 'Media sudah ada di koleksi'], 409);
            }

            $user->media()->attach($media->id);

            return response()->json([
                'message' => 'Media berhasil ditambahkan ke koleksi',
                'data'    => (new MediaResource($media))->resolve(),
            ], 201);
        });
    }

    /**
     * DELETE /api/users/{user}/collection/{media}
     * Custom action: mengubah relasi (detach).
     */
    public function removeFromCollection(User $user, Media $media): JsonResponse
    {
        if (! $user->media()->where('media_id', $media->id)->exists()) {
            return response()->json(['message' => 'Media tidak ada di koleksi pengguna'], 404);
        }

        $user->media()->detach($media->id);

        return response()->json(['message' => 'Media berhasil dihapus dari koleksi']);
    }
}
