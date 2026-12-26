<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ProfilePhotoService
{
    public function replace(User $user, UploadedFile $photo): void
    {
        $previousPhotoPath = $user->profile_photo_path;
        $newPhotoPath = $photo->store('profile-photos', 'public');

        if ($newPhotoPath === false) {
            throw new RuntimeException('Unable to store the uploaded profile photo.');
        }

        try {
            $user->profile_photo_path = $newPhotoPath;
            $user->save();
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($newPhotoPath);

            throw $exception;
        }

        if ($previousPhotoPath !== null && ! Storage::disk('public')->delete($previousPhotoPath)) {
            Log::warning('Unable to remove the previous profile photo.', [
                'user_id' => $user->id,
                'profile_photo_path' => $previousPhotoPath,
            ]);
        }
    }

    public function response(User $user): StreamedResponse
    {
        $photoPath = $user->profile_photo_path;
        abort_if($photoPath === null || ! Storage::disk('public')->exists($photoPath), 404);

        $photoStream = Storage::disk('public')->readStream($photoPath);

        if ($photoStream === false) {
            throw new RuntimeException('Unable to read the stored profile photo.');
        }

        return response()->stream(function () use ($photoStream): void {
            fpassthru($photoStream);
            fclose($photoStream);
        }, 200, [
            'Content-Type' => Storage::disk('public')->mimeType($photoPath) ?: 'application/octet-stream',
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
