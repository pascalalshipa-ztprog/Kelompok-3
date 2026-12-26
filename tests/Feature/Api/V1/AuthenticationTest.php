<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_receives_401_without_a_valid_bearer_token(): void
    {
        $this->getJson(route('api.v1.auth.me'))->assertUnauthorized();

        $this->withToken('invalid-token')
            ->getJson(route('api.v1.auth.me'))
            ->assertUnauthorized();

        $this->actingAs(User::factory()->create())
            ->getJson(route('api.v1.auth.me'))
            ->assertUnauthorized();
    }

    public function test_registration_cannot_assign_an_admin_role_or_sensitive_user_fields(): void
    {
        $response = $this->postJson(route('api.v1.auth.register'), [
            'name' => 'New Student',
            'nim' => '25170099',
            'email' => 'new.student@example.com',
            'password' => 'InitialPass123',
            'password_confirmation' => 'InitialPass123',
            'role' => 'admin',
            'google_id' => 'attacker-controlled',
            'profile_photo_path' => 'public/attacker.png',
        ])->assertCreated()
            ->assertJsonPath('data.role', 'student')
            ->assertJsonPath('data.email', 'new.student@example.com');

        $this->assertArrayNotHasKey('password', $response->json('data'));
        $this->assertDatabaseHas('users', [
            'nim' => '25170099',
            'role' => 'student',
            'google_id' => null,
            'profile_photo_path' => null,
        ]);
    }

    public function test_registered_student_can_login_and_use_the_issued_bearer_token(): void
    {
        $student = User::factory()->create([
            'nim' => '25170023',
            'password' => 'InitialPass123',
        ]);

        $response = $this->postJson(route('api.v1.auth.login'), [
            'identity' => $student->nim,
            'password' => 'InitialPass123',
            'device_name' => 'Postman',
        ])->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.id', $student->id);

        $token = $response->json('data.access_token');
        $this->assertIsString($token);
        $this->assertArrayNotHasKey('password', $response->json('data.user'));

        $this->withToken($token)
            ->getJson(route('api.v1.auth.me'))
            ->assertOk()
            ->assertJsonPath('data.id', $student->id);

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $student->id,
            'name' => 'Postman',
        ]);
    }

    public function test_invalid_credentials_return_401_without_creating_a_token(): void
    {
        $student = User::factory()->create(['nim' => '25170023']);

        $this->postJson(route('api.v1.auth.login'), [
            'identity' => $student->nim,
            'password' => 'incorrect',
        ])->assertUnauthorized();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_logout_revokes_only_the_current_token(): void
    {
        $student = User::factory()->create();
        $token = $student->createToken('Postman')->plainTextToken;
        $otherToken = $student->createToken('Second device')->plainTextToken;

        $this->withToken($token)
            ->postJson(route('api.v1.auth.logout'))
            ->assertNoContent();

        $this->assertDatabaseCount('personal_access_tokens', 1);
        Auth::forgetGuards();

        $this->withToken($otherToken)
            ->getJson(route('api.v1.auth.me'))
            ->assertOk()
            ->assertJsonPath('data.id', $student->id);

        Auth::forgetGuards();

        $this->withToken($token)
            ->getJson(route('api.v1.auth.me'))
            ->assertUnauthorized();

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_expired_token_returns_401(): void
    {
        $student = User::factory()->create();
        $token = $student->createToken('Postman')->plainTextToken;

        $this->travelTo(now()->addHours(9));

        $this->withToken($token)
            ->getJson(route('api.v1.auth.me'))
            ->assertUnauthorized();
    }

    public function test_password_reset_sends_a_generic_response_and_revokes_existing_tokens(): void
    {
        Notification::fake();
        $student = User::factory()->create([
            'password' => 'InitialPass123',
        ]);
        $token = $student->createToken('Postman')->plainTextToken;

        $this->postJson(route('api.v1.auth.password.email'), [
            'email' => $student->email,
        ])->assertOk()
            ->assertJsonPath('message', 'Jika email terdaftar, tautan untuk mengatur ulang kata sandi akan dikirim.');

        Notification::assertSentTo($student, ResetPasswordNotification::class);

        $resetToken = Password::createToken($student);
        $this->postJson(route('api.v1.auth.password.reset'), [
            'token' => $resetToken,
            'email' => $student->email,
            'password' => 'UpdatedPass123',
            'password_confirmation' => 'UpdatedPass123',
        ])->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertTrue(Hash::check('UpdatedPass123', $student->fresh()->password));
        $this->withToken($token)->getJson(route('api.v1.auth.me'))->assertUnauthorized();
    }

    public function test_authenticated_password_change_requires_the_current_password_and_revokes_tokens(): void
    {
        $student = User::factory()->create([
            'password' => 'InitialPass123',
        ]);
        $token = $student->createToken('Postman')->plainTextToken;

        $this->withToken($token)
            ->putJson(route('api.v1.profile.password.update'), [
                'current_password' => 'wrong-password',
                'password' => 'UpdatedPass123',
                'password_confirmation' => 'UpdatedPass123',
            ])->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password']);

        Auth::forgetGuards();

        $this->withToken($token)
            ->putJson(route('api.v1.profile.password.update'), [
                'current_password' => 'InitialPass123',
                'password' => 'UpdatedPass123',
                'password_confirmation' => 'UpdatedPass123',
            ])->assertOk();

        Auth::forgetGuards();

        $this->withToken($token)
            ->getJson(route('api.v1.auth.me'))
            ->assertUnauthorized();

        $this->assertTrue(Hash::check('UpdatedPass123', $student->fresh()->password));
    }

    public function test_login_is_limited_to_five_attempts_per_identity_and_ip_per_minute(): void
    {
        $student = User::factory()->create(['nim' => '25170023']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson(route('api.v1.auth.login'), [
                'identity' => $student->nim,
                'password' => 'incorrect',
            ])->assertUnauthorized();
        }

        $this->postJson(route('api.v1.auth.login'), [
            'identity' => $student->nim,
            'password' => 'incorrect',
        ])->assertTooManyRequests();
    }
}
