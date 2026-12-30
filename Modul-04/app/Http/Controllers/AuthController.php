<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    /** POST /api/register (publik) */
    public function register(RegisterRequest $request): JsonResponse
    {
        // Password di-hash otomatis oleh cast 'hashed' pada model User.
        $user = User::create([
            'name'     => $request->validated('name'),
            'email'    => $request->validated('email'),
            'password' => $request->validated('password'),
            'role'     => $request->validated('role') ?? User::ROLE_USER,
        ]);

        return response()->json([
            'message' => 'User registered successfully',
            'user'    => new UserResource($user),
        ], 201);
    }

    /** POST /api/login (publik) */
    public function login(LoginRequest $request): JsonResponse
    {
        $token = auth('api')->attempt($request->only('email', 'password'));

        if (! $token) {
            return response()->json(['message' => 'Invalid email or password'], 401);
        }

        return $this->tokenResponse($token, 'Login successfully');
    }

    /** GET /api/me (protected) */
    public function me(): JsonResponse
    {
        return response()->json(['user' => new UserResource(auth('api')->user())]);
    }

    /** POST /api/logout (protected): token yang dipakai masuk blacklist, tidak bisa dipakai lagi. */
    public function logout(): JsonResponse
    {
        auth('api')->logout();

        return response()->json(['message' => 'Successfully logged out']);
    }

    /** POST /api/refresh (protected): tukar token lama dengan token baru. */
    public function refresh(): JsonResponse
    {
        return $this->tokenResponse(auth('api')->refresh(), 'Token refreshed');
    }

    private function tokenResponse(string $token, string $message): JsonResponse
    {
        return response()->json([
            'message'    => $message,
            'user'       => new UserResource(auth('api')->user()),
            'token'      => $token,
            'token_type' => 'bearer',
            // getTTL() dalam menit -> detik
            'expires_in' => auth('api')->factory()->getTTL() * 60,
        ]);
    }
}
