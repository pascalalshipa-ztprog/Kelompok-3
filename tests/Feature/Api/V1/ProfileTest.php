<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_student_can_view_only_safe_profile_fields(): void
    {
        $student = User::factory()->create();
        $token = $student->createToken('Postman')->plainTextToken;

        $response = $this->withToken($token)
            ->getJson(route('api.v1.profile.show'))
            ->assertOk()
            ->assertJsonPath('data.id', $student->id)
            ->assertJsonPath('data.email', $student->email);

        $this->assertArrayNotHasKey('password', $response->json('data'));
    }

    public function test_student_can_upload_and_read_their_private_profile_photo(): void
    {
        Storage::fake('public');
        $student = User::factory()->create();
        $token = $student->createToken('Postman')->plainTextToken;

        $this->withToken($token)
            ->put(route('api.v1.profile.photo.update'), [
                'profile_photo' => UploadedFile::fake()->createWithContent(
                    'profile.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j8n8AAAAASUVORK5CYII=', true),
                ),
            ])->assertOk()
            ->assertJsonPath('data.id', $student->id);

        $student->refresh();
        Storage::disk('public')->assertExists($student->profile_photo_path);

        $this->withToken($token)
            ->get(route('api.v1.profile.photo'))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'inline');
    }

    public function test_photo_upload_requires_an_allowed_image(): void
    {
        $student = User::factory()->create();
        $token = $student->createToken('Postman')->plainTextToken;

        $this->withToken($token)
            ->putJson(route('api.v1.profile.photo.update'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['profile_photo']);
    }
}
