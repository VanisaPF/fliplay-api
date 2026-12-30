<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_routes_need_no_token(): void
    {
        $media = Media::factory()->create();

        $this->getJson('/api/media')->assertOk();
        $this->getJson("/api/media/{$media->id}")->assertOk()->assertJsonPath('data.title', $media->title);
    }

    public function test_public_media_detail_does_not_leak_user_emails(): void
    {
        $media = Media::factory()->create();
        $user = User::factory()->create();
        $user->media()->attach($media->id);

        $this->getJson("/api/media/{$media->id}")
            ->assertOk()
            ->assertJsonPath('data.users_count', 1)
            ->assertJsonMissingPath('data.users');
    }

    public function test_write_operations_are_no_longer_public(): void
    {
        $media = Media::factory()->create();

        $this->postJson('/api/media', ['title' => 'x'])->assertStatus(405);
        $this->patchJson("/api/media/{$media->id}", ['title' => 'x'])->assertStatus(405);
        $this->deleteJson("/api/media/{$media->id}")->assertStatus(405);
    }

    public function test_protected_routes_reject_requests_without_token(): void
    {
        $user = User::factory()->create();
        $media = Media::factory()->create();

        $this->getJson('/api/users')->assertUnauthorized();
        $this->getJson("/api/users/{$user->id}")->assertUnauthorized();
        $this->getJson("/api/users/{$user->id}/collection")->assertUnauthorized();
        $this->postJson("/api/users/{$user->id}/collection", ['media_id' => $media->id])->assertUnauthorized();
        $this->deleteJson("/api/users/{$user->id}/collection/{$media->id}")->assertUnauthorized();
        $this->getJson('/api/studio/media')->assertUnauthorized();
        $this->postJson('/api/studio/media', [])->assertUnauthorized();
    }

    public function test_studio_is_forbidden_for_role_user_but_open_for_creator(): void
    {
        $user = User::factory()->create();
        $creator = User::factory()->creator()->create();

        $this->getJson('/api/studio/media', $this->bearer($user))
            ->assertForbidden()
            ->assertJsonStructure(['message']);

        $this->postJson('/api/studio/media', [], $this->bearer($user))->assertForbidden();

        $this->getJson('/api/studio/media', $this->bearer($creator))->assertOk();
    }

    public function test_user_can_manage_own_collection(): void
    {
        $user = User::factory()->create();
        $media = Media::factory()->create();
        $headers = $this->bearer($user);

        $this->postJson("/api/users/{$user->id}/collection", ['media_id' => $media->id], $headers)->assertCreated();
        $this->getJson("/api/users/{$user->id}/collection", $headers)->assertOk()->assertJsonCount(1, 'data');
        $this->deleteJson("/api/users/{$user->id}/collection/{$media->id}", [], $headers)->assertOk();
    }

    public function test_user_cannot_touch_someone_elses_collection(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $media = Media::factory()->create();
        $bob->media()->attach($media->id);

        $headers = $this->bearer($alice);

        $this->getJson("/api/users/{$bob->id}/collection", $headers)->assertForbidden();
        $this->postJson("/api/users/{$bob->id}/collection", ['media_id' => $media->id], $headers)->assertForbidden();
        $this->deleteJson("/api/users/{$bob->id}/collection/{$media->id}", [], $headers)->assertForbidden();

        $this->assertTrue($bob->media()->where('media_id', $media->id)->exists());
    }
}
