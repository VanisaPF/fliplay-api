<?php

namespace App\Http\Controllers;

use App\Http\Resources\MediaResource;
use App\Models\Media;
use App\Models\MediaLoan;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class LoanController extends Controller
{
    // Role user boleh melihat daftar pinjaman aktif miliknya sendiri.
    public function index(): JsonResponse
    {
        $loans = MediaLoan::with('media')
            ->where('user_id', auth('api')->id())
            ->whereNull('returned_at')
            ->latest('borrowed_at')
            ->get();

        return response()->json([
            'data' => $loans->map(fn ($loan) => [
                'loan_id' => $loan->id,
                'borrowed_at' => $loan->borrowed_at,
                'media' => (new MediaResource($loan->media))->resolve(),
            ]),
        ]);
    }

    public function borrow(Media $media): JsonResponse
    {
        abort_unless(auth('api')->user()->role === 'user', 403, 'Fitur pinjam hanya untuk role user.');

        return DB::transaction(function () use ($media) {
            $lockedMedia = Media::whereKey($media->id)->lockForUpdate()->firstOrFail();

            if (! $lockedMedia->is_available) {
                return response()->json(['message' => 'Media sedang dipinjam atau tidak tersedia.'], 409);
            }

            $activeLoan = MediaLoan::where('media_id', $lockedMedia->id)
                ->whereNull('returned_at')
                ->lockForUpdate()
                ->exists();

            if ($activeLoan) {
                return response()->json(['message' => 'Media sudah memiliki pinjaman aktif.'], 409);
            }

            $loan = MediaLoan::create([
                'user_id' => auth('api')->id(),
                'media_id' => $lockedMedia->id,
                'borrowed_at' => now(),
            ]);

            $lockedMedia->update(['is_available' => false]);

            return response()->json([
                'message' => 'Berhasil meminjam media.',
                'data' => [
                    'loan_id' => $loan->id,
                    'borrowed_at' => $loan->borrowed_at,
                    'media' => (new MediaResource($lockedMedia->fresh()))->resolve(),
                ],
            ], 201);
        });
    }

    public function returnMedia(MediaLoan $loan): JsonResponse
    {
        abort_unless(auth('api')->user()->role === 'user', 403, 'Fitur pengembalian hanya untuk role user.');
        abort_unless($loan->user_id === auth('api')->id(), 403, 'Anda hanya dapat mengembalikan pinjaman milik sendiri.');

        return DB::transaction(function () use ($loan) {
            $lockedLoan = MediaLoan::whereKey($loan->id)->lockForUpdate()->firstOrFail();

            if ($lockedLoan->returned_at) {
                return response()->json(['message' => 'Pinjaman ini sudah dikembalikan.'], 409);
            }

            $lockedLoan->update(['returned_at' => now()]);
            Media::whereKey($lockedLoan->media_id)->update(['is_available' => true]);

            return response()->json(['message' => 'Media berhasil dikembalikan.']);
        });
    }
}
