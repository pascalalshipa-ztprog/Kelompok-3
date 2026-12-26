<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use App\Services\ProfilePhotoService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function show(Request $request): UserResource
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return new UserResource($user);
    }

    public function photo(Request $request, ProfilePhotoService $profilePhotoService): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $profilePhotoService->response($user);
    }

    public function updatePhoto(Request $request, ProfilePhotoService $profilePhotoService): UserResource
    {
        $validated = $request->validate([
            'profile_photo' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:500'],
        ]);

        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $photo = $validated['profile_photo'];
        abort_unless($photo instanceof UploadedFile, 422);
        $profilePhotoService->replace($user, $photo);

        return new UserResource($user->refresh());
    }
}
