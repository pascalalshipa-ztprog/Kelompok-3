<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ProfilePhotoService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return view('profile.edit', compact('user'));
    }

    public function photo(Request $request, ProfilePhotoService $profilePhotoService): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $profilePhotoService->response($user);
    }

    public function update(Request $request, ProfilePhotoService $profilePhotoService): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $request->validate([
            'profile_photo' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:500'],
        ]);

        $photo = $request->file('profile_photo');
        if ($photo instanceof UploadedFile) {
            $profilePhotoService->replace($user, $photo);
        }

        $routeName = $user->isAdmin() ? 'admin.profile.edit' : 'profile.edit';

        return redirect()->route($routeName)->with('status', 'Profil berhasil diperbarui.');
    }
}
