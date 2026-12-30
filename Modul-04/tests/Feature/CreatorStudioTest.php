<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreatorStudioTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        return array_merge([
            'title'        => 'Judul Baru',
            'type'         => 'anime',
            'genre'        => 'Action',
            'release_year' => 2024,
            'rating'       => 8.5,
        ], $override);
    }

    public function test_creator_can_create_media_and_becomes_its_owner(): void
    {
        $creator = User::factory()->creator()->create();

        $this->postJson('/api/studio/media', $this->payload(), $this->bearer($creator))
            ->assertCreated()
            ->assertJsonPath('data.title', 'Judul Baru')
            ->assertJsonPath('data.owner.id', $creator->id);

        $this->assertDatabaseHas('media', ['title' => 'Judul Baru', 'created_by' => $creator->id]);
    }

    public function test_client_cannot_spoof_the_owner(): void
    {
        $creator = User::factory()->creator()->create();
        $other = User::factory()->creator()->create();

        $this->postJson('/api/studio/media', $this->payload(['created_by' => $other->id]), $this->bearer($creator))
            ->assertCreated();

        $this->assertDatabaseHas('media', ['title' => 'Judul Baru', 'created_by' => $creator->id]);
    }

    public function test_create_validates_input(): void
    {
        $creator = User::factory()->creator()->create();
        Media::factory()->create(['title' => 'Sudah Ada']);

        $this->postJson('/api/studio/media', [], $this->bearer($creator))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'type', 'genre', 'release_year']);

        $this->postJson('/api/studio/media', $this->payload(['title' => 'Sudah Ada', 'type' => 'film']), $this->bearer($creator))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'type']);
    }

    public function test_index_lists_only_own_media(): void
    {
        $me = User::factory()->creator()->create();
        $other = User::factory()->creator()->create();
        Media::factory()->count(2)->create(['created_by' => $me->id]);
        Media::factory()->count(3)->create(['created_by' => $other->id]);

        $this->getJson('/api/studio/media', $this->bearer($me))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.owner.id', $me->id);
    }

    public function test_creator_can_read_update_and_delete_own_media(): void
    {
        $creator = User::factory()->creator()->create();
        $media = Media::factory()->create(['created_by' => $creator->id, 'title' => 'Lama']);
        $headers = $this->bearer($creator);

        $this->getJson("/api/studio/media/{$media->id}", $headers)->assertOk()->assertJsonPath('data.title', 'Lama');

        $this->patchJson("/api/studio/media/{$media->id}", ['title' => 'Baru', 'rating' => 9.9], $headers)
            ->assertOk()
            ->assertJsonPath('data.title', 'Baru')
            ->assertJsonPath('data.rating', 9.9);

        $this->putJson("/api/studio/media/{$media->id}", $this->payload(['title' => 'Via PUT']), $headers)
            ->assertOk()->assertJsonPath('data.title', 'Via PUT');

        $this->deleteJson("/api/studio/media/{$media->id}", [], $headers)->assertOk();
        $this->assertDatabaseMissing('media', ['id' => $media->id]);
    }

    public function test_creator_cannot_access_another_creators_media(): void
    {
        $owner = User::factory()->creator()->create();
        $intruder = User::factory()->creator()->create();
        $media = Media::factory()->create(['created_by' => $owner->id, 'title' => 'Milik Owner']);
        $headers = $this->bearer($intruder);

        $this->getJson("/api/studio/media/{$media->id}", $headers)->assertForbidden();
        $this->patchJson("/api/studio/media/{$media->id}", ['title' => 'Dibajak'], $headers)->assertForbidden();
        $this->deleteJson("/api/studio/media/{$media->id}", [], $headers)->assertForbidden();

        $this->assertDatabaseHas('media', ['id' => $media->id, 'title' => 'Milik Owner']);
    }

    public function test_creator_cannot_edit_media_that_has_no_owner(): void
    {
        $creator = User::factory()->creator()->create();
        $media = Media::factory()->create(['created_by' => null]);

        $this->patchJson("/api/studio/media/{$media->id}", ['title' => 'X'], $this->bearer($creator))->assertForbidden();
    }

    public function test_unknown_media_returns_404(): void
    {
        $creator = User::factory()->creator()->create();

        $this->getJson('/api/studio/media/9999', $this->bearer($creator))
            ->assertNotFound()
            ->assertJsonPath('message', 'Data tidak ditemukan');
    }
}
