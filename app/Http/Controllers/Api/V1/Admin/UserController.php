<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);

        $search = trim($validated['search'] ?? '');
        $users = User::query()
            ->where('role', 'student')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($userQuery) use ($search): void {
                    $userQuery->where('name', 'like', '%'.$search.'%')
                        ->orWhere('nim', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('nim')
            ->orderBy('id');

        return UserResource::collection($users->paginate($validated['per_page'] ?? 15)->withQueryString());
    }

    public function show(User $user): UserResource
    {
        abort_if($user->isAdmin(), 404);

        return new UserResource($user);
    }

    public function update(Request $request, User $user): UserResource
    {
        abort_if($user->isAdmin(), 404);
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'nim' => ['sometimes', 'nullable', 'string', 'max:32', 'regex:/^[A-Za-z0-9.-]+$/', Rule::unique('users', 'nim')->ignore($user)],
            'email' => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::in([$user->email])],
        ], [
            'email.in' => 'Alamat email tidak dapat diubah.',
        ]);

        $user->update($validated);

        return new UserResource($user->refresh());
    }

    public function destroy(User $user): Response
    {
        abort_if($user->isAdmin(), 404);

        DB::transaction(function () use ($user): void {
            $user->tokens()->delete();
            $user->delete();
        });

        return response()->noContent();
    }
}
