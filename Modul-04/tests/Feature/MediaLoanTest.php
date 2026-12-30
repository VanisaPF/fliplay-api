<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\MediaLoan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MediaLoanTest extends TestCase
{
    use RefreshDatabase;

    private function makeMedia(): Media
    {
        return Media::create([
            'title' => 'Demo Media', 'type' => 'anime', 'genre' => 'Action',
            'release_year' => 2025, 'rating' => 8.5, 'is_available' => true,
        ]);
    }

    public function test_user_can_borrow_and_return_available_media(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $media = $this->makeMedia();
        $token = auth('api')->login($user);

        $borrow = $this->withToken($token)->postJson("/api/media/{$media->id}/borrow");
        $borrow->assertCreated()->assertJsonPath('message', 'Berhasil meminjam media.');
        $this->assertDatabaseHas('media_loans', ['user_id' => $user->id, 'media_id' => $media->id, 'returned_at' => null]);
        $this->assertDatabaseHas('media', ['id' => $media->id, 'is_available' => 0]);

        $loanId = $borrow->json('data.loan_id');
        $this->withToken($token)->getJson('/api/loans')->assertOk()->assertJsonPath('data.0.loan_id', $loanId);
        $this->withToken($token)->postJson("/api/loans/{$loanId}/return")
            ->assertOk()->assertJsonPath('message', 'Media berhasil dikembalikan.');
        $this->assertDatabaseHas('media_loans', ['id' => $loanId]);
        $this->assertNotNull(MediaLoan::find($loanId)->returned_at);
        $this->assertDatabaseHas('media', ['id' => $media->id, 'is_available' => 1]);
    }

    public function test_media_cannot_be_borrowed_twice_at_same_time(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $media = $this->makeMedia();
        $token = auth('api')->login($user);
        $this->withToken($token)->postJson("/api/media/{$media->id}/borrow")->assertCreated();
        $this->withToken($token)->postJson("/api/media/{$media->id}/borrow")->assertStatus(409);
    }

    public function test_creator_cannot_borrow_and_user_cannot_return_someone_elses_loan(): void
    {
        $creator = User::factory()->create(['role' => 'creator']);
        $userA = User::factory()->create(['role' => 'user']);
        $userB = User::factory()->create(['role' => 'user']);
        $media = $this->makeMedia();

        $this->withToken(auth('api')->login($creator))->postJson("/api/media/{$media->id}/borrow")->assertForbidden();
        $tokenA = auth('api')->login($userA);
        $loanId = $this->withToken($tokenA)->postJson("/api/media/{$media->id}/borrow")->assertCreated()->json('data.loan_id');
        $this->withToken(auth('api')->login($userB))->postJson("/api/loans/{$loanId}/return")->assertForbidden();
    }
}
