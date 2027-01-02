<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;

class CheckInController extends Controller
{
       public function store(): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $today = now('Asia/Jakarta')->toDateString();

        try {
            $user->checkIns()->create(['checkin_date' => $today]);
        } catch (UniqueConstraintViolationException $e) {
            return response()->json(['message' => 'Kamu sudah check-in hari ini.'], 409);
        }

        return response()->json([
            'message' => 'Check-in berhasil.',
            'checked_in_today' => true,
            'streak' => $this->streak($user),
        ], 201);
    }

    public function status(): JsonResponse
    {
        $user = auth('api')->user();
        $today = now('Asia/Jakarta')->toDateString();

        return response()->json([
            'checked_in_today' => $user->checkIns()->where('checkin_date', $today)->exists(),
            'streak' => $this->streak($user),
        ]);
    }

    private function streak(User $user): int
    {
        $dates = $user->checkIns()->pluck('checkin_date')->flip();
        $day = now('Asia/Jakarta')->startOfDay();

        // Belum check-in hari ini: hitung mundur mulai dari kemarin
        if (! $dates->has($day->toDateString())) {
            $day = $day->subDay();
        }

        $streak = 0;
        while ($dates->has($day->toDateString())) {
            $streak++;
            $day = $day->subDay();
        }

        return $streak;
    }
}
