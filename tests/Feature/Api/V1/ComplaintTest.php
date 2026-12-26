<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ComplaintTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_receives_only_their_complaints(): void
    {
        $student = User::factory()->create();
        $ownComplaint = Complaint::factory()->for($student)->create();
        $otherComplaint = Complaint::factory()->create();
        $token = $student->createToken('Postman')->plainTextToken;

        $this->withToken($token)
            ->getJson(route('api.v1.complaints.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownComplaint->id)
            ->assertJsonMissing(['id' => $otherComplaint->id]);
    }

    public function test_student_cannot_read_or_delete_another_students_complaint(): void
    {
        $student = User::factory()->create();
        $otherComplaint = Complaint::factory()->create();
        $token = $student->createToken('Postman')->plainTextToken;

        $this->withToken($token)
            ->getJson(route('api.v1.complaints.show', $otherComplaint))
            ->assertForbidden();

        $this->withToken($token)
            ->deleteJson(route('api.v1.complaints.destroy', $otherComplaint))
            ->assertForbidden();

        $this->assertModelExists($otherComplaint);
    }

    public function test_student_can_create_a_complaint_without_assigning_owner_or_status(): void
    {
        $student = User::factory()->create();
        $attacker = User::factory()->create();
        $category = Category::factory()->create();
        $token = $student->createToken('Postman')->plainTextToken;

        $this->withToken($token)
            ->postJson(route('api.v1.complaints.store'), [
                'category_id' => $category->id,
                'title' => 'Lampu lorong padam',
                'description' => 'Lampu di lorong lantai dua gedung utama sudah tidak menyala selama tiga hari dan membuat aktivitas malam berisiko.',
                'user_id' => $attacker->id,
                'status' => 'Selesai',
            ])->assertCreated()
            ->assertJsonPath('data.status', 'Menunggu');

        $this->assertDatabaseHas('complaints', [
            'user_id' => $student->id,
            'category_id' => $category->id,
            'status' => 'Menunggu',
        ]);
    }

    public function test_admin_cannot_create_a_student_complaint(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::factory()->create();
        $token = $admin->createToken('Postman')->plainTextToken;

        $this->withToken($token)
            ->postJson(route('api.v1.complaints.store'), [
                'category_id' => $category->id,
                'title' => 'Lampu lorong padam',
                'description' => 'Lampu di lorong lantai dua gedung utama sudah tidak menyala selama tiga hari dan membuat aktivitas malam berisiko.',
            ])->assertForbidden();

        $this->assertDatabaseCount('complaints', 0);
    }

    public function test_inactive_category_and_invalid_page_size_return_422(): void
    {
        $student = User::factory()->create();
        $inactiveCategory = Category::factory()->create(['is_active' => false]);
        $token = $student->createToken('Postman')->plainTextToken;

        $this->withToken($token)
            ->postJson(route('api.v1.complaints.store'), [
                'category_id' => $inactiveCategory->id,
                'title' => 'Lampu lorong padam',
                'description' => 'Lampu di lorong lantai dua gedung utama sudah tidak menyala selama tiga hari dan membuat aktivitas malam berisiko.',
            ])->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id']);

        $this->withToken($token)
            ->getJson(route('api.v1.complaints.index', ['per_page' => 101]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page']);
    }

    public function test_student_cannot_change_complaint_status_but_admin_can(): void
    {
        $student = User::factory()->create();
        $complaint = Complaint::factory()->for($student)->create(['status' => 'Menunggu']);
        $studentToken = $student->createToken('Postman')->plainTextToken;
        $admin = User::factory()->create(['role' => 'admin']);
        $adminToken = $admin->createToken('Postman')->plainTextToken;

        $this->withToken($studentToken)
            ->patchJson(route('api.v1.complaints.update', $complaint), [
                'status' => 'Selesai',
            ])->assertOk()
            ->assertJsonPath('data.status', 'Menunggu');

        Auth::forgetGuards();

        $this->withToken($adminToken)
            ->patchJson(route('api.v1.complaints.update-status', $complaint), [
                'status' => 'Unknown',
            ])->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->withToken($adminToken)
            ->patchJson(route('api.v1.complaints.update-status', $complaint), [
                'status' => 'Diproses',
            ])->assertOk()
            ->assertJsonPath('data.status', 'Diproses');

        $this->assertDatabaseHas('complaints', [
            'id' => $complaint->id,
            'status' => 'Diproses',
        ]);
    }

    public function test_duplicate_description_returns_422_validation_json(): void
    {
        $student = User::factory()->create();
        $category = Category::factory()->create();
        $token = $student->createToken('Postman')->plainTextToken;
        $description = 'Lampu lorong lantai satu gedung C sudah padam selama dua hari dan perlu segera diperbaiki oleh petugas.';

        Complaint::factory()->for($student)->create([
            'category_id' => $category->id,
            'title' => 'Lampu lorong gedung C padam',
            'description' => $description,
        ]);

        $this->travelTo(now()->addMinutes(16));
        $this->withToken($token)
            ->postJson(route('api.v1.complaints.store'), [
                'category_id' => $category->id,
                'title' => 'Lampu lorong gedung C padam',
                'description' => $description,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['description']);

        $this->assertDatabaseCount('complaints', 1);
    }

    public function test_same_idempotency_key_returns_the_existing_complaint_without_creating_duplicate(): void
    {
        $student = User::factory()->create();
        $category = Category::factory()->create();
        $token = $student->createToken('Postman')->plainTextToken;
        $payload = [
            'category_id' => $category->id,
            'title' => 'Lampu lorong gedung C padam',
            'description' => 'Lampu lorong lantai satu gedung C sudah padam selama dua hari dan perlu segera diperbaiki oleh petugas.',
            'idempotency_key' => '18e0b0a8-e73d-4d65-9a8a-6f19f4b6bc4c',
        ];

        $first = $this->withToken($token)->postJson(route('api.v1.complaints.store'), $payload)
            ->assertCreated();

        Auth::forgetGuards();
        $second = $this->withToken($token)->postJson(route('api.v1.complaints.store'), $payload)
            ->assertCreated();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertDatabaseCount('complaints', 1);
    }

    public function test_search_input_is_bound_and_does_not_bypass_student_scope(): void
    {
        $student = User::factory()->create();
        $otherComplaint = Complaint::factory()->create(['title' => 'Aduan milik pengguna lain']);
        $token = $student->createToken('Postman')->plainTextToken;

        $this->withToken($token)
            ->getJson(route('api.v1.complaints.index', ['search' => "%' OR 1=1 --"]))
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonMissing(['title' => $otherComplaint->title]);
    }
}
