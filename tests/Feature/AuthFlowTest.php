<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_to_the_login_page(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_login_page_is_rendered(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertViewIs('auth.login')
            ->assertDontSee('javascript:', false)
            ->assertDontSee('Akun demo')
            ->assertDontSee('NIM: 25170023')
            ->assertSee('Aspirasi yang berarti')
            ->assertSee(route('auth.google'), false)
            ->assertSee(route('register'), false);
    }

    public function test_login_page_links_to_password_recovery(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('password.request'), false);
    }

    public function test_password_recovery_page_is_rendered(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertViewIs('auth.forgot-password');
    }

    public function test_password_recovery_sends_a_reset_notification_to_the_registered_user(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'cantika@kampus.ac.id']);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect()
            ->assertSessionHas('status', 'Jika email terdaftar, tautan untuk mengatur ulang kata sandi akan dikirim.');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_password_recovery_does_not_disclose_unknown_email_addresses(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'unknown@kampus.ac.id'])
            ->assertRedirect()
            ->assertSessionHas('status', 'Jika email terdaftar, tautan untuk mengatur ulang kata sandi akan dikirim.');

        Notification::assertNothingSent();
    }

    public function test_valid_reset_token_changes_password_and_returns_to_login(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertViewIs('auth.reset-password')
            ->assertSee($user->email);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewPassword123!', $user->refresh()->password));
    }

    public function test_reset_rejects_a_password_without_a_number(): void
    {
        $user = User::factory()->create(['password' => 'current-password']);
        $token = Password::createToken($user);
        $resetRoute = route('password.reset', ['token' => $token, 'email' => $user->email]);

        $this->from($resetRoute)->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'StrongPassword',
            'password_confirmation' => 'StrongPassword',
        ])->assertRedirect($resetRoute)
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('current-password', $user->refresh()->password));
    }

    public function test_invalid_reset_token_does_not_change_password(): void
    {
        $user = User::factory()->create(['password' => 'current-password']);

        $this->from(route('password.reset', ['token' => 'invalid-token', 'email' => $user->email]))
            ->post(route('password.update'), [
                'token' => 'invalid-token',
                'email' => $user->email,
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertRedirect(route('password.reset', ['token' => 'invalid-token', 'email' => $user->email]))
            ->assertSessionHasErrors([
                'email' => 'Token pengaturan ulang kata sandi tidak valid.',
            ]);

        $this->assertTrue(Hash::check('current-password', $user->refresh()->password));
    }

    public function test_register_page_is_rendered(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertViewIs('auth.register')
            ->assertDontSee('javascript:', false);
    }

    public function test_registration_validation_messages_are_in_indonesian(): void
    {
        $this->from(route('register'))
            ->post(route('register.store'), [])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors([
                'name' => 'Kolom nama lengkap wajib diisi.',
                'nim' => 'Kolom NIM wajib diisi.',
                'email' => 'Kolom email wajib diisi.',
                'password' => 'Kolom kata sandi wajib diisi.',
            ]);
    }

    public function test_password_change_form_is_available_on_the_profile_not_the_sidebar(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('dashboard.password.edit'), false)
            ->assertDontSee('Ubah Kata Sandi')
            ->assertDontSee('Simpan kata sandi')
            ->assertDontSee('id="ubah-kata-sandi"', false);

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee(route('profile.password.update'), false)
            ->assertSee('id="ubah-kata-sandi"', false)
            ->assertSee('Ubah kata sandi');

        $this->get(route('dashboard.password.edit'))
            ->assertRedirect(route('profile.edit'));

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('dashboard.password.edit'))
            ->assertRedirect(route('admin.profile.edit'));
    }

    public function test_student_can_change_password_with_their_current_password(): void
    {
        $student = User::factory()->create(['password' => 'current-password']);

        $this->actingAs($student)->put(route('profile.password.update'), [
            'current_password' => 'current-password',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'Kata sandi berhasil diperbarui.');

        $this->assertTrue(Hash::check('NewPassword123!', $student->refresh()->password));
    }

    public function test_student_cannot_change_password_without_a_number(): void
    {
        $student = User::factory()->create(['password' => 'current-password']);

        $this->actingAs($student)->from(route('profile.edit'))->put(route('profile.password.update'), [
            'current_password' => 'current-password',
            'password' => 'StrongPassword',
            'password_confirmation' => 'StrongPassword',
        ])->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('current-password', $student->refresh()->password));
    }

    public function test_student_cannot_change_password_without_the_correct_current_password(): void
    {
        $student = User::factory()->create(['password' => 'current-password']);

        $this->actingAs($student)->from(route('profile.edit'))->put(route('profile.password.update'), [
            'current_password' => 'incorrect-password',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('current-password', $student->refresh()->password));
    }

    public function test_admin_can_change_password_from_their_profile(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'password' => 'current-password',
        ]);

        $this->actingAs($admin)->put(route('profile.password.update'), [
            'current_password' => 'current-password',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertRedirect(route('admin.profile.edit'))
            ->assertSessionHas('status', 'Kata sandi berhasil diperbarui.');

        $this->assertTrue(Hash::check('NewPassword123!', $admin->refresh()->password));
    }

    public function test_student_registration_creates_a_hashed_student_account(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Cantika Dwi Utari',
            'nim' => '25170018',
            'email' => 'cantika@kampus.ac.id',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'admin',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertDatabaseHas('users', [
            'name' => 'Cantika Dwi Utari',
            'nim' => '25170018',
            'email' => 'cantika@kampus.ac.id',
            'role' => 'student',
        ]);
        $passwordHash = User::query()->where('nim', '25170018')->value('password');
        $this->assertNotSame('Password123!', $passwordHash);
        $this->assertTrue(Hash::check('Password123!', $passwordHash));
    }

    public function test_registration_rejects_an_existing_nim(): void
    {
        User::factory()->create(['nim' => '25170018']);

        $this->from(route('register'))
            ->post(route('register.store'), $this->registrationData(['nim' => '25170018']))
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('nim');
    }

    public function test_registration_rejects_an_existing_email(): void
    {
        User::factory()->create(['email' => 'cantika@kampus.ac.id']);

        $this->from(route('register'))
            ->post(route('register.store'), $this->registrationData(['email' => 'cantika@kampus.ac.id']))
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('email');
    }

    public function test_login_accepts_a_student_nim(): void
    {
        $student = User::factory()->create(['nim' => '25170018', 'password' => 'password123']);

        $this->post(route('login.store'), ['identity' => '25170018', 'password' => 'password123'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($student);
    }

    public function test_remember_me_restores_the_login_after_the_session_is_lost(): void
    {
        $student = User::factory()->create([
            'nim' => '25170018',
            'password' => 'password123',
            'remember_token' => null,
        ]);
        $recallerName = auth()->guard()->getRecallerName();

        $loginResponse = $this->post(route('login.store'), [
            'identity' => '25170018',
            'password' => 'password123',
            'remember' => '1',
        ])->assertRedirect(route('dashboard'))
            ->assertCookie($recallerName);

        $recallerCookie = $loginResponse->getCookie($recallerName);

        $this->assertNotNull($recallerCookie);
        $this->assertNotEmpty($student->refresh()->remember_token);

        $this->flushSession();
        $this->app['auth']->forgetGuards();

        $this->withCookie($recallerName, $recallerCookie->getValue())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard.user');

        $this->assertAuthenticatedAs($student);
    }

    public function test_login_without_remember_does_not_create_a_recaller_cookie(): void
    {
        $student = User::factory()->create(['nim' => '25170018', 'password' => 'password123']);
        $recallerName = auth()->guard()->getRecallerName();

        $this->post(route('login.store'), [
            'identity' => '25170018',
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'))
            ->assertCookieMissing($recallerName);

        $this->assertAuthenticatedAs($student);
    }

    public function test_login_accepts_an_admin_email(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@kampus.ac.id',
            'role' => 'admin',
            'password' => 'password123',
        ]);

        $this->post(route('login.store'), ['identity' => 'admin@kampus.ac.id', 'password' => 'password123'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_student_login_ignores_an_intended_admin_dashboard(): void
    {
        $student = User::factory()->create(['nim' => '25170018', 'password' => 'password123']);

        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));

        $this->post(route('login.store'), ['identity' => '25170018', 'password' => 'password123'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($student);
    }

    public function test_student_login_ignores_an_intended_admin_complaint_page(): void
    {
        $student = User::factory()->create(['nim' => '25170018', 'password' => 'password123']);

        $this->get(route('admin.complaints.index'))
            ->assertRedirect(route('login'));

        $this->post(route('login.store'), ['identity' => '25170018', 'password' => 'password123'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($student);
        $this->get(route('admin.complaints.index'))->assertForbidden();
    }

    public function test_admin_login_ignores_an_intended_student_dashboard(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@kampus.ac.id',
            'role' => 'admin',
            'password' => 'password123',
        ]);

        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->post(route('login.store'), ['identity' => 'admin@kampus.ac.id', 'password' => 'password123'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_login_ignores_an_intended_student_complaint_page(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@kampus.ac.id',
            'role' => 'admin',
            'password' => 'password123',
        ]);

        $this->get(route('complaints.index'))
            ->assertRedirect(route('login'));

        $this->post(route('login.store'), ['identity' => 'admin@kampus.ac.id', 'password' => 'password123'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_logout_invalidates_session_and_intended_url(): void
    {
        $student = User::factory()->create([
            'nim' => '25170018',
            'password' => 'password123',
        ]);

        $this->actingAs($student)
            ->withSession([
                'url.intended' => url('/complaints?sort=nama%3BDROP%20TABLE%20complaints'),
            ])
            ->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionMissing('url.intended');

        $this->assertGuest();

        $this->post(route('login.store'), [
            'identity' => '25170018',
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($student);
        $this->get(route('complaints.index'))->assertOk();
    }

    public function test_login_rejects_an_invalid_password(): void
    {
        User::factory()->create(['nim' => '25170018']);

        $this->from(route('login'))
            ->post(route('login.store'), ['identity' => '25170018', 'password' => 'incorrect'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('identity');
    }

    public function test_login_returns_429_after_five_failed_attempts_in_one_minute(): void
    {
        $student = User::factory()->create([
            'nim' => '25170018',
            'password' => 'Password123!',
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('login'))->post(route('login.store'), [
                'identity' => $student->nim,
                'password' => 'incorrect-password',
            ])
                ->assertRedirect(route('login'))
                ->assertSessionHasErrors('identity');
        }

        $this->post(route('login.store'), [
            'identity' => $student->nim,
            'password' => 'incorrect-password',
        ])->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertSee('Terlalu banyak percobaan masuk');
    }

    public function test_portal_uses_server_side_session_expiration_without_javascript(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="portal-logout-form"', false)
            ->assertSee('id="portal-sidebar"', false)
            ->assertSee('class="offcanvas-lg offcanvas-start col-lg-2 d-lg-none"', false)
            ->assertDontSee('javascript:', false);

        $this->assertSame(5, config('session.lifetime'));
    }

    public function test_guest_is_redirected_from_the_complaint_list(): void
    {
        $this->get(route('complaints.index'))->assertRedirect(route('login'));
    }

    public function test_role_specific_complaint_routes_are_direct_and_restricted(): void
    {
        $student = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $complaint = Complaint::factory()->create(['status' => 'Menunggu']);

        $this->actingAs($student)
            ->get('/user/complaints/create')
            ->assertOk()
            ->assertViewIs('complaints.form');
        $this->get('/complaints/create')->assertOk();
        $this->get('/admin/complaints')->assertForbidden();

        $this->actingAs($admin)
            ->get('/admin/complaints')
            ->assertOk()
            ->assertViewIs('complaints.index');
        $this->get('/complaints')->assertOk();
        $this->get('/user/complaints/create')->assertForbidden();
        $this->patch('/admin/complaints/'.$complaint->id.'/status', ['status' => 'Diproses'])
            ->assertRedirect();
        $this->patch('/complaints/'.$complaint->id.'/status', ['status' => 'Selesai'])
            ->assertRedirect();

        $this->assertDatabaseHas('complaints', ['id' => $complaint->id, 'status' => 'Selesai']);
    }

    public function test_guest_cannot_access_the_complaint_api(): void
    {
        $this->getJson(route('api.complaints.index'))->assertUnauthorized();
    }

    public function test_student_can_create_a_complaint(): void
    {
        $student = User::factory()->create();
        $otherStudent = User::factory()->create();
        $category = Category::factory()->create(['name' => 'Fasilitas', 'slug' => 'fasilitas']);

        $response = $this->actingAs($student)->post(route('complaints.store'), [
            'category_id' => $category->id,
            'title' => 'Lampu koridor padam',
            'description' => 'Lampu koridor gedung B sudah padam sejak minggu lalu dan belum diperbaiki oleh petugas fasilitas kampus.',
            'location' => 'Gedung B lantai 2',
            'user_id' => $otherStudent->id,
            'status' => 'Selesai',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('complaints', [
            'user_id' => $student->id,
            'category_id' => $category->id,
            'title' => 'Lampu koridor padam',
            'status' => 'Menunggu',
        ]);
    }

    public function test_student_cannot_create_a_complaint_with_an_invalid_category(): void
    {
        $this->actingAs(User::factory()->create())
            ->from(route('complaints.create'))
            ->post(route('complaints.store'), [
                'category_id' => 99999,
                'title' => 'Lampu koridor padam',
                'description' => 'Lampu koridor gedung B sudah padam sejak minggu lalu dan belum diperbaiki oleh petugas fasilitas kampus.',
            ])
            ->assertRedirect(route('complaints.create'))
            ->assertSessionHasErrors('category_id');
    }

    public function test_student_can_view_only_their_own_complaints(): void
    {
        $student = User::factory()->create();
        $otherStudent = User::factory()->create();
        $category = Category::factory()->create();
        $ownComplaint = Complaint::factory()->for($student)->for($category)->create();
        $otherComplaint = Complaint::factory()->for($otherStudent)->for($category)->create();

        $this->actingAs($student)->get(route('complaints.index'))
            ->assertOk()
            ->assertSee($ownComplaint->title)
            ->assertDontSee($otherComplaint->title);

        $this->get(route('complaints.show', $otherComplaint))->assertForbidden();
    }

    public function test_complaint_lists_render_one_detail_link_per_complaint_for_each_role(): void
    {
        $student = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $complaint = Complaint::factory()->for($student)->create();

        $studentResponse = $this->actingAs($student)->get(route('complaints.index'));
        $adminResponse = $this->actingAs($admin)->get(route('admin.complaints.index'));

        $studentResponse->assertOk();
        $adminResponse->assertOk();
        $this->assertSame(
            1,
            substr_count($studentResponse->getContent(), 'href="'.route('complaints.show', $complaint).'"'),
        );
        $this->assertSame(
            1,
            substr_count($adminResponse->getContent(), 'href="'.route('admin.complaints.show', $complaint).'"'),
        );
    }

    public function test_complaint_list_is_ordered_by_ascending_id(): void
    {
        $student = User::factory()->create();
        $category = Category::factory()->create();
        $complaints = Complaint::factory()
            ->count(3)
            ->for($student)
            ->for($category)
            ->create();

        $this->actingAs($student)
            ->get(route('complaints.index'))
            ->assertOk()
            ->assertViewHas('complaints', fn ($paginatedComplaints): bool => $paginatedComplaints
                ->pluck('id')
                ->all() === $complaints->pluck('id')->all());
    }

    public function test_student_dashboard_shows_five_latest_complaints_in_ascending_id_order(): void
    {
        $student = User::factory()->create();
        $complaints = Complaint::factory()
            ->count(7)
            ->for($student)
            ->create();

        foreach ($complaints as $index => $complaint) {
            Complaint::query()
                ->whereKey($complaint->id)
                ->update(['created_at' => now()->subDays($index)]);
        }

        $expectedIds = $complaints->take(5)->pluck('id')->all();

        $this->actingAs($student)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('recentComplaints', fn ($recentComplaints): bool => $recentComplaints
                ->pluck('id')
                ->all() === $expectedIds);
    }

    public function test_student_can_edit_own_pending_complaint_without_changing_status(): void
    {
        $student = User::factory()->create();
        $category = Category::factory()->create();
        $complaint = Complaint::factory()->for($student)->for($category)->create(['status' => 'Menunggu']);

        $this->actingAs($student)->put(route('complaints.update', $complaint), [
            'category_id' => $category->id,
            'title' => 'Judul pengaduan telah diperbarui',
            'description' => 'Keterangan lengkap yang diperbarui untuk pengaduan ini.',
            'status' => 'Selesai',
        ])->assertRedirect(route('complaints.show', $complaint));

        $this->assertDatabaseHas('complaints', [
            'id' => $complaint->id,
            'title' => 'Judul pengaduan telah diperbarui',
            'status' => 'Menunggu',
        ]);
    }

    public function test_student_cannot_edit_another_students_complaint(): void
    {
        $student = User::factory()->create();
        $complaint = Complaint::factory()->create();

        $this->actingAs($student)->get(route('complaints.edit', $complaint))->assertForbidden();
    }

    public function test_student_cannot_edit_a_complaint_after_processing_started(): void
    {
        $student = User::factory()->create();
        $complaint = Complaint::factory()->for($student)->create(['status' => 'Diproses']);

        $this->actingAs($student)->get(route('complaints.edit', $complaint))->assertForbidden();
    }

    public function test_student_can_delete_their_own_pending_complaint(): void
    {
        $student = User::factory()->create();
        $complaint = Complaint::factory()->for($student)->create(['status' => 'Menunggu']);

        $this->actingAs($student)->delete(route('complaints.destroy', $complaint))
            ->assertRedirect(route('complaints.index'));

        $this->assertDatabaseMissing('complaints', ['id' => $complaint->id]);
    }

    public function test_admin_can_view_all_complaints_and_update_status_without_editing_them(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $firstStudent = User::factory()->create();
        $secondStudent = User::factory()->create();
        $category = Category::factory()->create();
        $firstComplaint = Complaint::factory()->for($firstStudent)->for($category)->create();
        $secondComplaint = Complaint::factory()->for($secondStudent)->for($category)->create();

        $this->actingAs($admin)->get(route('admin.complaints.index'))
            ->assertOk()
            ->assertSee($firstComplaint->title)
            ->assertSee($secondComplaint->title)
            ->assertDontSee(route('admin.complaints.edit', $firstComplaint), false)
            ->assertDontSee('>Edit</a>', false);

        $this->put(route('admin.complaints.update', $firstComplaint), [
            'category_id' => $category->id,
            'title' => $firstComplaint->title,
            'description' => $firstComplaint->description,
            'status' => 'Diproses',
        ])->assertForbidden();

        $this->patch(route('admin.complaints.update-status', $firstComplaint), [
            'status' => 'Diproses',
        ])->assertRedirect();

        $this->assertDatabaseHas('complaints', ['id' => $firstComplaint->id, 'status' => 'Diproses']);
    }

    public function test_admin_can_update_status_inline_and_return_to_the_same_list_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $complaint = Complaint::factory()->create(['status' => 'Menunggu']);

        $this->actingAs($admin)
            ->from(route('admin.complaints.index', ['search' => 'Lampu', 'page' => 2]))
            ->patch(route('admin.complaints.update-status', $complaint), ['status' => 'Diproses'])
            ->assertRedirect(route('admin.complaints.index', ['search' => 'Lampu', 'page' => 2]))
            ->assertSessionHas('status', 'Status pengaduan berhasil diperbarui.');

        $this->assertDatabaseHas('complaints', ['id' => $complaint->id, 'status' => 'Diproses']);
    }

    public function test_admin_sees_inline_status_controls_in_the_complaint_list(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $complaint = Complaint::factory()->create();

        $this->actingAs($admin)->get(route('admin.complaints.index'))
            ->assertOk()
            ->assertSee('aria-label="Status pengaduan '.$complaint->id.'"', false)
            ->assertSee('<th scope="col">Perbarui</th>', false)
            ->assertSee(route('admin.complaints.update-status', $complaint), false);
    }

    public function test_student_list_does_not_render_inline_status_controls(): void
    {
        $student = User::factory()->create();
        $complaint = Complaint::factory()->for($student)->create();

        $this->actingAs($student)->get(route('complaints.index'))
            ->assertOk()
            ->assertDontSee('aria-label="Status pengaduan '.$complaint->id.'"', false)
            ->assertDontSee('>Edit</a>', false);
    }

    public function test_student_cannot_update_complaint_status_inline(): void
    {
        $student = User::factory()->create();
        $complaint = Complaint::factory()->for($student)->create(['status' => 'Menunggu']);

        $this->actingAs($student)
            ->patch(route('admin.complaints.update-status', $complaint), ['status' => 'Selesai'])
            ->assertForbidden();

        $this->assertDatabaseHas('complaints', ['id' => $complaint->id, 'status' => 'Menunggu']);
    }

    public function test_complaint_search_matches_title_and_category(): void
    {
        $student = User::factory()->create();
        $category = Category::factory()->create(['name' => 'Fasilitas', 'slug' => 'fasilitas']);
        $match = Complaint::factory()->for($student)->for($category)->create(['title' => 'Perbaikan proyektor kelas']);
        $other = Complaint::factory()->for($student)->for(Category::factory())->create(['title' => 'Jadwal konsultasi akademik']);

        $this->actingAs($student)->get(route('complaints.index', ['search' => 'proyektor']))
            ->assertOk()
            ->assertSee($match->title)
            ->assertDontSee($other->title);
    }

    public function test_complaint_api_returns_only_the_demo_students_own_records(): void
    {
        $student = User::factory()->create([
            'name' => 'Cantika Dwi Utari',
            'nim' => '25170023',
            'email' => 'cantika@kampus.ac.id',
            'role' => 'student',
        ]);
        $ownComplaint = Complaint::factory()->for($student)->create(['title' => 'Private student complaint']);
        $otherComplaint = Complaint::factory()->create(['title' => 'Another student complaint']);

        $this->actingAs($student)->getJson(route('api.complaints.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', $ownComplaint->title)
            ->assertJsonMissing(['title' => $otherComplaint->title]);
    }

    public function test_complaint_api_returns_all_records_to_the_demo_admin(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Kampus',
            'email' => 'admin@kampus.ac.id',
            'role' => 'admin',
        ]);
        $demoStudent = User::factory()->create([
            'name' => 'Cantika Dwi Utari',
            'nim' => '25170023',
            'email' => 'cantika@kampus.ac.id',
            'role' => 'student',
        ]);
        $demoComplaint = Complaint::factory()->for($demoStudent)->create([
            'title' => 'Demo student complaint',
        ]);
        $otherComplaint = Complaint::factory()->create([
            'title' => 'Another incoming complaint',
        ]);

        $this->actingAs($admin)->getJson(route('api.complaints.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['title' => $demoComplaint->title])
            ->assertJsonFragment(['title' => $otherComplaint->title]);
    }

    public function test_complaint_list_is_paginated(): void
    {
        $student = User::factory()->create();
        $category = Category::factory()->create();
        $titles = array_map(
            fn (int $number): array => ['title' => 'Pagination report '.$number],
            range(1, 11),
        );
        Complaint::factory()->count(11)->for($student)->for($category)->sequence(...$titles)->create();

        $response = $this->actingAs($student)->get(route('complaints.index', ['page' => 2]));

        $response->assertOk()->assertSee('Pagination report 1');
        $response->assertViewHas('complaints', fn ($complaints): bool => $complaints->perPage() === 10 && $complaints->count() === 1);
    }

    public function test_google_callback_links_an_existing_student_email(): void
    {
        $student = User::factory()->create([
            'email' => 'cantika@kampus.ac.id',
            'role' => 'student',
        ]);

        $googleUser = (new SocialiteUser)->map([
            'id' => 'google-user-123',
            'email' => 'cantika@kampus.ac.id',
            'avatar' => 'https://example.com/avatar.png',
        ]);
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andReturn($googleUser);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($student);
        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'email' => 'cantika@kampus.ac.id',
            'google_id' => 'google-user-123',
            'google_avatar' => 'https://example.com/avatar.png',
        ]);
    }

    public function test_google_redirect_reports_missing_oauth_credentials(): void
    {
        config()->set('services.google.client_id', '');
        config()->set('services.google.client_secret', '');

        $this->get(route('auth.google'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('identity');
    }

    public function test_google_callback_rejects_an_unregistered_email(): void
    {
        $googleUser = (new SocialiteUser)->map([
            'id' => 'google-user-unknown',
            'email' => 'unknown@kampus.ac.id',
            'avatar' => 'https://example.com/avatar.png',
        ]);
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andReturn($googleUser);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('identity');

        $this->assertGuest();
    }

    /** @return array<string, string> */
    private function registrationData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Cantika Dwi Utari',
            'nim' => '25170018',
            'email' => 'cantika@kampus.ac.id',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ], $overrides);
    }
}
