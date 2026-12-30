<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FileUploadTest extends TestCase
{
    use RefreshDatabase;

    private User $creator;
    private array $headers;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->creator = User::factory()->creator()->create();
        $this->headers = $this->bearer($this->creator);
    }

    private function fields(array $override = []): array
    {
        return array_merge([
            'title' => 'Dengan Cover', 'type' => 'drama', 'genre' => 'Romance', 'release_year' => 2023,
        ], $override);
    }

    public function test_valid_image_is_stored_and_exposed_via_public_url(): void
    {
        $file = UploadedFile::fake()->image('cover.png', 600, 400);

        $response = $this->post('/api/studio/media', $this->fields(['cover' => $file]), $this->headers + ['Accept' => 'application/json'])
            ->assertCreated();

        $path = $response->json('data.cover_path');

        $this->assertStringStartsWith('covers/', $path);
        Storage::disk('public')->assertExists($path);
        $this->assertSame(url('storage/'.$path), $response->json('data.cover_url'));
        $this->assertDatabaseHas('media', ['title' => 'Dengan Cover', 'cover_path' => $path]);
    }

    public function test_cover_is_optional(): void
    {
        $this->postJson('/api/studio/media', $this->fields(), $this->headers)
            ->assertCreated()
            ->assertJsonPath('data.cover_path', null)
            ->assertJsonPath('data.cover_url', null);
    }

    public function test_non_image_and_disallowed_types_are_rejected(): void
    {
        $bad = [
            'dokumen.pdf'  => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            'script.php'   => UploadedFile::fake()->create('script.php', 10, 'application/x-php'),
            'catatan.txt'  => UploadedFile::fake()->create('catatan.txt', 10, 'text/plain'),
            // SVG bisa memuat <script>, sengaja tidak diizinkan
            'logo.svg'     => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
        ];

        foreach ($bad as $name => $file) {
            $this->post('/api/studio/media', $this->fields(['title' => "T-$name", 'cover' => $file]), $this->headers + ['Accept' => 'application/json'])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('cover');
        }

        $this->assertSame(0, Media::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_file_with_faked_extension_is_rejected_based_on_its_real_content(): void
    {
        // Memakai UploadedFile asli (bukan fake()) karena fake() menebak MIME dari ekstensi.
        // File asli dideteksi dari isinya (finfo), jadi kode PHP bernama .jpg tidak lolos.
        $tmp = tempnam(sys_get_temp_dir(), 'fliplay');
        file_put_contents($tmp, '<?php echo "pwned"; ?>');
        $file = new UploadedFile($tmp, 'palsu.jpg', 'image/jpeg', null, true);

        $this->post('/api/studio/media', $this->fields(['cover' => $file]), $this->headers + ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cover');

        $this->assertSame(0, Media::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
        @unlink($tmp);
    }

    public function test_file_larger_than_2mb_is_rejected(): void
    {
        $this->post('/api/studio/media', $this->fields(['cover' => UploadedFile::fake()->image('besar.jpg')->size(3000)]), $this->headers + ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.cover.0', 'Ukuran cover maksimal 2 MB');
    }

    public function test_file_at_the_size_limit_is_accepted(): void
    {
        $this->post('/api/studio/media', $this->fields(['cover' => UploadedFile::fake()->image('pas.jpg')->size(2048)]), $this->headers + ['Accept' => 'application/json'])
            ->assertCreated();
    }

    public function test_allowed_formats_are_accepted(): void
    {
        foreach (['a.jpg', 'b.jpeg', 'c.png', 'd.webp'] as $i => $name) {
            $this->post('/api/studio/media', $this->fields(['title' => "T$i", 'cover' => UploadedFile::fake()->image($name)]), $this->headers + ['Accept' => 'application/json'])
                ->assertCreated();
        }
    }

    public function test_update_with_new_cover_replaces_and_deletes_the_old_file(): void
    {
        $old = UploadedFile::fake()->image('lama.jpg')->store('covers', 'public');
        $media = Media::factory()->create(['created_by' => $this->creator->id, 'cover_path' => $old]);

        // multipart + PATCH harus lewat POST dengan _method (method spoofing)
        $response = $this->post("/api/studio/media/{$media->id}", [
            '_method' => 'PATCH',
            'cover'   => UploadedFile::fake()->image('baru.png'),
        ], $this->headers + ['Accept' => 'application/json'])->assertOk();

        $new = $response->json('data.cover_path');

        $this->assertNotSame($old, $new);
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($new);
    }

    public function test_update_with_invalid_cover_keeps_the_old_file(): void
    {
        $old = UploadedFile::fake()->image('lama.jpg')->store('covers', 'public');
        $media = Media::factory()->create(['created_by' => $this->creator->id, 'cover_path' => $old]);

        $this->post("/api/studio/media/{$media->id}", [
            '_method' => 'PATCH',
            'cover'   => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
        ], $this->headers + ['Accept' => 'application/json'])->assertUnprocessable();

        Storage::disk('public')->assertExists($old);
        $this->assertSame($old, $media->fresh()->cover_path);
    }

    public function test_remove_cover_deletes_the_file(): void
    {
        $old = UploadedFile::fake()->image('lama.jpg')->store('covers', 'public');
        $media = Media::factory()->create(['created_by' => $this->creator->id, 'cover_path' => $old]);

        $this->patchJson("/api/studio/media/{$media->id}", ['remove_cover' => true], $this->headers)
            ->assertOk()
            ->assertJsonPath('data.cover_path', null);

        Storage::disk('public')->assertMissing($old);
    }

    public function test_deleting_media_deletes_its_cover_file(): void
    {
        $path = UploadedFile::fake()->image('lama.jpg')->store('covers', 'public');
        $media = Media::factory()->create(['created_by' => $this->creator->id, 'cover_path' => $path]);

        $this->deleteJson("/api/studio/media/{$media->id}", [], $this->headers)->assertOk();

        Storage::disk('public')->assertMissing($path);
    }

    public function test_non_owner_cannot_replace_or_delete_a_cover(): void
    {
        $path = UploadedFile::fake()->image('milik.jpg')->store('covers', 'public');
        $media = Media::factory()->create(['created_by' => User::factory()->creator()->create()->id, 'cover_path' => $path]);

        $this->post("/api/studio/media/{$media->id}", [
            '_method' => 'PATCH', 'cover' => UploadedFile::fake()->image('baru.png'),
        ], $this->headers + ['Accept' => 'application/json'])->assertForbidden();
        $this->deleteJson("/api/studio/media/{$media->id}", [], $this->headers)->assertForbidden();

        Storage::disk('public')->assertExists($path);
    }

    public function test_user_role_cannot_upload(): void
    {
        $user = User::factory()->create();

        $this->post('/api/studio/media', $this->fields(['cover' => UploadedFile::fake()->image('a.jpg')]), $this->bearer($user) + ['Accept' => 'application/json'])
            ->assertForbidden();

        $this->assertSame([], Storage::disk('public')->allFiles());
    }
}
