<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\User;
use App\Services\TurnstileVerifier;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityControlsFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_turnstile_keys_are_bypassed_only_outside_production(): void
    {
        config([
            'turnstile.site_key' => null,
            'turnstile.secret' => null,
        ]);

        $verifier = app(TurnstileVerifier::class);
        $this->assertTrue($verifier->verify(null, '127.0.0.1'));

        app()->detectEnvironment(static fn (): string => 'production');

        try {
            $this->assertFalse($verifier->verify(null, '127.0.0.1'));
        } finally {
            app()->detectEnvironment(static fn (): string => 'testing');
        }
    }

    public function test_web_responses_include_security_headers(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_secure_web_responses_include_hsts(): void
    {
        $this->get('https://localhost/login')
            ->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_registration_rejects_a_password_without_mixed_case_letters(): void
    {
        $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Cantika Dwi Utari',
            'nim' => '25170018',
            'email' => 'cantika@kampus.ac.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('register'))
            ->assertSessionHasErrors([
                'password' => 'Kolom kata sandi harus memuat huruf besar dan huruf kecil.',
            ]);

        $this->assertDatabaseMissing('users', ['nim' => '25170018']);
    }

    public function test_registration_rejects_a_password_without_a_number(): void
    {
        $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Cantika Dwi Utari',
            'nim' => '25170018',
            'email' => 'cantika@kampus.ac.id',
            'password' => 'StrongPassword',
            'password_confirmation' => 'StrongPassword',
        ])->assertRedirect(route('register'))
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['nim' => '25170018']);
    }

    public function test_model_mass_assignment_ignores_security_sensitive_attributes(): void
    {
        $student = User::factory()->create();

        $student->fill([
            'role' => 'admin',
            'profile_photo_path' => '../private/photo.png',
        ]);
        $complaint = new Complaint;
        $complaint->fill([
            'user_id' => $student->id,
            'status' => 'Selesai',
        ]);

        $this->assertSame('student', $student->role);
        $this->assertNull($student->profile_photo_path);
        $this->assertNull($complaint->user_id);
        $this->assertNull($complaint->status);
    }

    public function test_complaint_search_treats_sql_injection_as_literal_text(): void
    {
        $student = User::factory()->create();
        Complaint::factory()->for($student)->create(['title' => 'Lampu koridor padam']);
        Complaint::factory()->for($student)->create(['title' => 'Kebersihan ruang kelas']);

        $this->actingAs($student)
            ->get(route('complaints.index', ['search' => "%' OR '1'='1"]))
            ->assertOk()
            ->assertViewHas('complaints', fn ($complaints): bool => $complaints->isEmpty());
    }

    public function test_unrecognized_sort_input_does_not_change_complaint_order(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $firstComplaint = Complaint::factory()->create();
        $secondComplaint = Complaint::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.complaints.index', ['sort' => 'id desc; DROP TABLE complaints']))
            ->assertOk()
            ->assertViewHas('complaints', fn ($complaints): bool => $complaints
                ->pluck('id')
                ->all() === [$firstComplaint->id, $secondComplaint->id]);
    }

    public function test_stored_complaint_xss_is_rendered_as_text(): void
    {
        $student = User::factory()->create();
        $payload = '<script>alert(1)</script>';
        $complaint = Complaint::factory()->for($student)->create([
            'title' => $payload,
            'description' => $payload,
        ]);

        $content = $this->actingAs($student)
            ->get(route('complaints.show', $complaint))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $content);
        $this->assertStringNotContainsString($payload, $content);
    }

    public function test_reflected_search_xss_is_rendered_as_text(): void
    {
        $student = User::factory()->create();
        $payload = '<img src=x onerror=alert(1)>';

        $content = $this->actingAs($student)
            ->get(route('complaints.index', ['search' => $payload]))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $content);
        $this->assertStringNotContainsString($payload, $content);
    }

    public function test_debug_disabled_error_page_does_not_expose_stack_details(): void
    {
        config(['app.debug' => false]);

        $content = $this->get('/security-test-missing-route')
            ->assertNotFound()
            ->getContent();

        $this->assertStringNotContainsString('vendor/laravel/framework', $content);
        $this->assertStringNotContainsString('vendor\\laravel\\framework', $content);
    }

    public function test_production_seeding_does_not_create_demo_accounts(): void
    {
        $application = app();
        $originalEnvironment = $application->environment();
        $application->detectEnvironment(static fn (): string => 'production');

        try {
            app(DatabaseSeeder::class)->run();
        } finally {
            $application->detectEnvironment(static fn (): string => $originalEnvironment);
        }

        $this->assertDatabaseHas('categories', ['slug' => 'fasilitas']);
        $this->assertDatabaseMissing('users', ['email' => 'admin@kampus.ac.id']);
        $this->assertDatabaseMissing('users', ['email' => 'cantika@kampus.ac.id']);
    }
}
