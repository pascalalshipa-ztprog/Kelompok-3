<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_receives_403_from_admin_endpoints(): void
    {
        $student = User::factory()->create();
        $token = $student->createToken('Postman')->plainTextToken;

        $this->withToken($token)
            ->getJson(route('api.v1.admin.users.index'))
            ->assertForbidden();

        $this->withToken($token)
            ->getJson(route('api.v1.admin.complaints.export'))
            ->assertForbidden();
    }

    public function test_admin_user_list_excludes_admin_accounts_and_searches_students(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create(['name' => 'Another Administrator', 'role' => 'admin']);
        $student = User::factory()->create([
            'name' => 'Cantika Mahasiswa',
            'nim' => '25170018',
        ]);
        User::factory()->create(['name' => 'Other Student']);
        $token = $admin->createToken('Postman')->plainTextToken;

        $this->withToken($token)
            ->getJson(route('api.v1.admin.users.index', ['search' => '25170018']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonMissing(['name' => 'Another Administrator'])
            ->assertJsonMissing(['name' => 'Other Student']);
    }

    public function test_admin_cannot_manage_another_admin_or_change_a_student_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $otherAdmin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create();
        $token = $admin->createToken('Postman')->plainTextToken;

        $this->withToken($token)
            ->getJson(route('api.v1.admin.users.show', $otherAdmin))
            ->assertNotFound();

        $this->withToken($token)
            ->patchJson(route('api.v1.admin.users.update', $student), [
                'name' => 'Updated Student',
                'role' => 'admin',
                'password' => 'AttackerPass123',
            ])->assertOk()
            ->assertJsonPath('data.role', 'student')
            ->assertJsonPath('data.name', 'Updated Student');

        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'role' => 'student',
        ]);
    }

    public function test_admin_cannot_change_a_student_email(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create();
        $token = $admin->createToken('Postman')->plainTextToken;

        $this->withToken($token)
            ->patchJson(route('api.v1.admin.users.update', $student), [
                'email' => 'changed@example.com',
            ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'email' => $student->email,
        ]);
    }

    public function test_admin_can_delete_a_student_and_revoke_their_tokens(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create();
        $student->createToken('Postman');
        $adminToken = $admin->createToken('Postman')->plainTextToken;

        $this->withToken($adminToken)
            ->deleteJson(route('api.v1.admin.users.destroy', $student))
            ->assertNoContent();

        $this->assertModelMissing($student);
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_categories_and_dashboard_data_are_scoped_by_role(): void
    {
        $student = User::factory()->create();
        $ownComplaint = Complaint::factory()->for($student)->create();
        Complaint::factory()->create();
        $visibleCategory = Category::factory()->create(['name' => 'Fasilitas']);
        Category::factory()->create(['name' => 'Nonaktif', 'is_active' => false]);
        $studentToken = $student->createToken('Postman')->plainTextToken;

        $this->withToken($studentToken)
            ->getJson(route('api.v1.categories.index'))
            ->assertOk()
            ->assertJsonFragment([
                'id' => $visibleCategory->id,
                'name' => $visibleCategory->name,
            ])
            ->assertJsonMissing(['name' => 'Nonaktif']);

        $this->withToken($studentToken)
            ->getJson(route('api.v1.dashboard'))
            ->assertOk()
            ->assertJsonPath('data.total_count', 1)
            ->assertJsonPath('data.recent_complaints.0.id', $ownComplaint->id)
            ->assertJsonMissingPath('data.user_counts');

        $admin = User::factory()->create(['role' => 'admin']);
        $adminToken = $admin->createToken('Postman')->plainTextToken;

        Auth::forgetGuards();

        $this->withToken($adminToken)
            ->getJson(route('api.v1.dashboard'))
            ->assertOk()
            ->assertJsonPath('data.user_counts.student', 2)
            ->assertJsonPath('data.user_counts.admin', 1);
    }
}
