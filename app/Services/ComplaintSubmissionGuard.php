<?php

namespace App\Services;

use App\Models\Complaint;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ComplaintSubmissionGuard
{
    public const DAILY_LIMIT = 3;

    public const COOLDOWN_MINUTES = 15;

    public const ACTIVE_LIMIT = 5;

    public const DUPLICATE_DAYS = 7;

    public const DUPLICATE_SIMILARITY_PERCENT = 85;

    public function ensureCanSubmit(User $user, string $title, string $description, ?string $idempotencyKey = null): ?Complaint
    {
        if ($idempotencyKey !== null) {
            $existing = Complaint::query()
                ->where('user_id', $user->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing) {
                return $existing;
            }
        }

        $now = now();
        $recent = Complaint::query()
            ->where('user_id', $user->id)
            ->where('created_at', '>=', $now->copy()->subHours(24))
            ->count();

        if ($recent >= self::DAILY_LIMIT) {
            $oldest = Complaint::query()
                ->where('user_id', $user->id)
                ->where('created_at', '>=', $now->copy()->subHours(24))
                ->orderBy('created_at')
                ->first();
            $retryAfter = max(1, $now->diffInSeconds($oldest->created_at->copy()->addHours(24), false));

            $this->tooMany('Batas harian 3 pengaduan telah tercapai. Silakan coba kembali setelah kuota harian diperbarui.', $retryAfter);
        }

        $latest = Complaint::query()
            ->where('user_id', $user->id)
            ->latest('created_at')
            ->first();

        if ($latest) {
            $availableAt = $latest->created_at->copy()->addMinutes(self::COOLDOWN_MINUTES);
            if ($now->lt($availableAt)) {
                $retryAfter = max(1, $now->diffInSeconds($availableAt, false));
                $this->tooMany('Pengaduan terlalu beruntun. Mohon tunggu jeda 15 menit sebelum mengirim laporan berikutnya.', $retryAfter);
            }
        }

        $active = Complaint::query()
            ->where('user_id', $user->id)
            ->whereIn('status', ['Menunggu', 'Diproses'])
            ->count();

        if ($active >= self::ACTIVE_LIMIT) {
            $this->tooMany('Anda memiliki 5 tiket aktif. Silakan tunggu laporan selesai atau ditutup sebelum mengirim pengaduan baru.', 900);
        }

        $normalizedTitle = $this->normalize($title);
        $normalizedDescription = $this->normalize($description);
        $previous = Complaint::query()
            ->where('user_id', $user->id)
            ->where('created_at', '>=', $now->copy()->subDays(self::DUPLICATE_DAYS))
            ->get(['title', 'description']);

        foreach ($previous as $complaint) {
            $titleSimilarity = $this->similarity($normalizedTitle, $this->normalize((string) $complaint->title));
            $descriptionSimilarity = $this->similarity($normalizedDescription, $this->normalize((string) $complaint->description));

            if ($titleSimilarity >= self::DUPLICATE_SIMILARITY_PERCENT
                || $descriptionSimilarity >= self::DUPLICATE_SIMILARITY_PERCENT) {
                throw ValidationException::withMessages([
                    'description' => 'Pengaduan yang sama atau sangat mirip sudah pernah dikirim dalam 7 hari terakhir. Periksa laporan sebelumnya atau tambahkan detail baru.',
                ]);
            }
        }

        return null;
    }

    /**
     * @return array{remaining_daily:int,cooldown_seconds:int,active_tickets:int,can_submit:bool,retry_after:int}
     */
    public function submissionStatus(User $user): array
    {
        $now = now();
        $dailyCount = Complaint::query()
            ->where('user_id', $user->id)
            ->where('created_at', '>=', $now->copy()->subHours(24))
            ->count();

        $latest = Complaint::query()
            ->where('user_id', $user->id)
            ->latest('created_at')
            ->first();
        $cooldownSeconds = 0;
        if ($latest) {
            $cooldownSeconds = max(0, $now->diffInSeconds($latest->created_at->copy()->addMinutes(self::COOLDOWN_MINUTES), false));
        }

        $activeTickets = Complaint::query()
            ->where('user_id', $user->id)
            ->whereIn('status', ['Menunggu', 'Diproses'])
            ->count();

        $retryAfter = 0;
        if ($dailyCount >= self::DAILY_LIMIT) {
            $oldest = Complaint::query()
                ->where('user_id', $user->id)
                ->where('created_at', '>=', $now->copy()->subHours(24))
                ->orderBy('created_at')
                ->first();
            $retryAfter = max(0, $now->diffInSeconds($oldest->created_at->copy()->addHours(24), false));
        } elseif ($cooldownSeconds > 0) {
            $retryAfter = $cooldownSeconds;
        } elseif ($activeTickets >= self::ACTIVE_LIMIT) {
            $retryAfter = 900;
        }

        return [
            'remaining_daily' => max(0, self::DAILY_LIMIT - $dailyCount),
            'cooldown_seconds' => $cooldownSeconds,
            'active_tickets' => $activeTickets,
            'can_submit' => $retryAfter === 0,
            'retry_after' => $retryAfter,
        ];
    }

    public function contentHash(string $title, string $description): string
    {
        return hash('sha256', $this->normalize($title).'|'.$this->normalize($description));
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower(trim($value), 'UTF-8');
        $value = preg_replace('/\s+/u', ' ', $value) ?? '';

        return preg_replace('/[^\pL\pN\s]/u', '', $value) ?? '';
    }

    private function similarity(string $left, string $right): float
    {
        if ($left === '' || $right === '') {
            return 0.0;
        }
        if ($left === $right) {
            return 100.0;
        }

        similar_text($left, $right, $percent);

        return $percent;
    }

    private function tooMany(string $message, int $retryAfter): never
    {
        throw new HttpException(429, $message, null, ['Retry-After' => (string) max(1, $retryAfter)]);
    }
}
