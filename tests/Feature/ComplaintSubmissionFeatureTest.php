<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ComplaintSubmissionFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_description_shorter_than_fifty_characters_returns_validation_error(): void
    {
        $student = User::factory()->create();
        $category = Category::factory()->create();

        $this->actingAs($student)
            ->post(route('complaints.store'), [
                'category_id' => $category->id,
                'title' => 'Lampu koridor padam',
                'description' => 'Lampu tidak menyala.',
            ])
            ->assertSessionHasErrors('description');
    }

    public function test_second_submission_within_fifteen_minutes_returns_429_with_retry_after(): void
    {
        $student = User::factory()->create();
        $category = Category::factory()->create();
        $this->actingAs($student);
        $this->travelTo('2026-12-26 09:00:00');

        Complaint::factory()->for($student)->create([
            'category_id' => $category->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->travelTo('2026-12-26 09:10:00');
        $this->post(route('complaints.store'), [
            'category_id' => $category->id,
            'title' => 'Lampu lorong gedung C padam',
            'description' => 'Lampu lorong lantai satu gedung C sudah padam selama dua hari dan perlu segera diperbaiki.',
        ])->assertStatus(429)
            ->assertHeader('Retry-After');
    }

    public function test_three_submissions_in_sliding_24_hours_returns_429(): void
    {
        $student = User::factory()->create();
        $category = Category::factory()->create();
        $this->actingAs($student);
        $this->travelTo('2026-12-26 12:00:00');

        for ($hour = 0; $hour < 3; $hour++) {
            $this->travelTo(now()->addMinutes(20));
            Complaint::factory()->for($student)->create([
                'category_id' => $category->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->post(route('complaints.store'), [
            'category_id' => $category->id,
            'title' => 'Laporan keempat',
            'description' => 'Ini adalah deskripsi laporan keempat yang cukup panjang untuk memenuhi batas minimum lima puluh karakter.',
        ])->assertStatus(429)
            ->assertHeader('Retry-After');
    }

    public function test_five_open_or_processing_tickets_returns_429(): void
    {
        $student = User::factory()->create();
        $category = Category::factory()->create();
        $this->actingAs($student);

        Complaint::factory()->for($student)->count(3)->create([
            'category_id' => $category->id,
            'status' => 'Menunggu',
        ]);
        Complaint::factory()->for($student)->count(2)->create([
            'category_id' => $category->id,
            'status' => 'Diproses',
        ]);

        $this->post(route('complaints.store'), [
            'category_id' => $category->id,
            'title' => 'Pengaduan tambahan',
            'description' => 'Deskripsi pengaduan tambahan yang sudah memenuhi panjang minimum dan menggambarkan kendala secara jelas.',
        ])->assertStatus(429)
            ->assertHeader('Retry-After');
    }

    public function test_duplicate_description_within_seven_days_returns_422(): void
    {
        $student = User::factory()->create();
        $category = Category::factory()->create();
        $this->actingAs($student);
        $this->travelTo('2026-12-26 10:00:00');

        Complaint::factory()->for($student)->create([
            'category_id' => $category->id,
            'title' => 'Lampu koridor gedung B mati',
            'description' => 'Lampu koridor gedung B mati sudah empat hari dan belum ada petugas yang melakukan pemeriksaan serta perbaikan.',
        ]);

        $this->travelTo('2026-12-26 10:16:00');
        $this->post(route('complaints.store'), [
            'category_id' => $category->id,
            'title' => 'Lampu koridor gedung B mati',
            'description' => 'Lampu koridor gedung B mati sudah empat hari dan belum ada petugas yang melakukan pemeriksaan serta perbaikan.',
        ])->assertRedirect()
            ->assertSessionHasErrors([
                'description' => 'Pengaduan yang sama atau sangat mirip sudah pernah dikirim dalam 7 hari terakhir. Periksa laporan sebelumnya atau tambahkan detail baru.',
            ]);

        $this->assertDatabaseCount('complaints', 1);
    }

    public function test_more_than_two_attachments_or_invalid_mime_returns_validation_error(): void
    {
        $student = User::factory()->create();
        $category = Category::factory()->create();
        $this->actingAs($student);

        $this->post(route('complaints.store'), [
            'category_id' => $category->id,
            'title' => 'Lampiran pengaduan fasilitas',
            'description' => 'Deskripsi pengaduan fasilitas dengan lampiran yang memenuhi aturan minimum lima puluh karakter.',
            'attachments' => [
                UploadedFile::fake()->create('satu.pdf', 100, 'application/pdf'),
                UploadedFile::fake()->create('dua.jpg', 100, 'image/jpeg'),
                UploadedFile::fake()->create('tiga.png', 100, 'image/png'),
            ],
        ])->assertSessionHasErrors('attachments');

        $this->post(route('complaints.store'), [
            'category_id' => $category->id,
            'title' => 'Lampiran pengaduan fasilitas',
            'description' => 'Deskripsi pengaduan fasilitas dengan lampiran yang memenuhi aturan minimum lima puluh karakter.',
            'attachments' => [UploadedFile::fake()->create('script.php', 100, 'text/x-php')],
        ])->assertSessionHasErrors('attachments.0');
    }

    public function test_ten_post_requests_per_ip_is_allowed_but_eleventh_is_429(): void
    {
        $student = User::factory()->create();

        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->actingAs($student)
                ->post(route('complaints.store'), [
                    'category_id' => 999999,
                    'title' => 'Payload pengujian '.$attempt,
                    'description' => 'Deskripsi pengujian rate limit IP yang cukup panjang untuk melewati aturan minimum lima puluh karakter.',
                ]);
        }

        $this->actingAs($student)
            ->post(route('complaints.store'), [
                'category_id' => 999999,
                'title' => 'Payload ke sebelas',
                'description' => 'Deskripsi pengujian permintaan kesebelas untuk memastikan IP dibatasi dan menerima respons terlalu banyak permintaan.',
            ])
            ->assertStatus(429)
            ->assertHeader('Retry-After');
    }
}
