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

    public function index(): AnonymousResourceCollection
    {
        $users = User::withCount('media')->orderBy('id')->paginate(10);

        return UserResource::collection($users);
    }


    public function show(User $user): UserResource
    {
        $user->load('media');

        return new UserResource($user);
    }

    /**
     * Otorisasi tingkat data: koleksi bersifat pribadi, jadi pengguna hanya boleh
     * melihat/mengubah koleksi miliknya sendiri (id pada URL harus sama dengan id pada token).
     */
    private function ensureOwnCollection(User $user): void
    {
        abort_unless(
            auth('api')->id() === $user->id,
            403,
            'Anda hanya dapat mengakses koleksi milik sendiri'
        );
    }

    public function collection(User $user): AnonymousResourceCollection
    {
        $this->ensureOwnCollection($user);

        $media =$user->media()->orderByDesc('media_user.created_at')->get();

        return MediaResource::collection($media);
    }

    public function addToCollection(AddToCollectionRequest $request, User $user): JsonResponse
    {
        $this->ensureOwnCollection($user);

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

    public function removeFromCollection(User $user, Media $media): JsonResponse
    {
        $this->ensureOwnCollection($user);

        if (! $user->media()->where('media_id', $media->id)->exists()) {
            return response()->json(['message' => 'Media tidak ada di koleksi pengguna'], 404);
        }

        $user->media()->detach($media->id);

        return response()->json(['message' => 'Media berhasil dihapus dari koleksi']);
    }
}
