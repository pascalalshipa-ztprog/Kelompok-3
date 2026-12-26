<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nim' => ['required', 'string', 'max:32', 'regex:/^[A-Za-z0-9.-]+$/', 'unique:users,nim'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8)->letters()->mixedCase()->numbers(), 'confirmed'],
        ]);

        $user = User::create($validated)->refresh();

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'identity' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'device_name' => ['sometimes', 'nullable', 'string', 'max:100'],
        ]);

        $identity = trim($validated['identity']);
        $identityField = filter_var($identity, FILTER_VALIDATE_EMAIL) ? 'email' : 'nim';
        $user = User::query()->where($identityField, $identity)->first();

        if ($user === null || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'NIM/email atau kata sandi tidak sesuai.',
            ], 401);
        }

        $deviceName = trim($validated['device_name'] ?? '');
        $token = $user->createToken($deviceName !== '' ? $deviceName : 'API client');

        return response()->json([
            'data' => [
                'access_token' => $token->plainTextToken,
                'token_type' => 'Bearer',
                'expires_at' => $token->accessToken->expires_at?->toISOString(),
                'user' => (new UserResource($user))->resolve($request),
            ],
        ]);
    }

    public function me(Request $request): UserResource
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return new UserResource($user);
    }

    public function logout(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $accessToken = $user->currentAccessToken();
        abort_unless($accessToken instanceof PersonalAccessToken, 401, 'A bearer token is required.');

        $accessToken->delete();

        return response()->noContent();
    }
}
