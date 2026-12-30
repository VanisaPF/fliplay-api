<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Login lewat endpoint /api/login (alur yang sama dengan Postman) dan kembalikan token JWT.
     * Password semua user dari factory adalah "password".
     */
    protected function tokenFor(User $user): string
    {
        $response = $this->postJson('/api/login', [
            'email'    => $user->email,
            'password' => 'password',
        ])->assertOk();

        return $response->json('token');
    }

    /** Header "Authorization: Bearer <token>" untuk user tertentu. */
    protected function bearer(User $user): array
    {
        return ['Authorization' => 'Bearer '.$this->tokenFor($user)];
    }
}
