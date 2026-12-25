<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class AuthController extends Controller
{
    private const LOGIN_MAX_ATTEMPTS = 3;

    private const LOGIN_LOCKOUT_SECONDS = 120;

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function redirectToGoogle(): RedirectResponse
    {
        $clientId = config('services.google.client_id');
        $clientSecret = config('services.google.client_secret');
        $redirectUri = config('services.google.redirect');

        if (! is_string($clientId) || trim($clientId) === ''
            || ! is_string($clientSecret) || trim($clientSecret) === ''
            || ! is_string($redirectUri) || trim($redirectUri) === '') {
            return redirect()->route('login')->withErrors([
                'identity' => 'Login Google belum dikonfigurasi. Tambahkan GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET pada .env.',
            ]);
        }

        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback(): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            return redirect()->route('login')->withErrors([
                'identity' => 'Login Google gagal. Silakan coba kembali.',
            ]);
        }

        $email = $googleUser->getEmail();

        if (! is_string($email) || $email === '') {
            return redirect()->route('login')->withErrors([
                'identity' => 'Akun Google tidak menyediakan alamat email.',
            ]);
        }

        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            return redirect()->route('login')->withErrors([
                'identity' => 'Email Google belum terdaftar sebagai akun mahasiswa.',
            ]);
        }

        if ($user->google_id !== null && $user->google_id !== $googleUser->getId()) {
            return redirect()->route('login')->withErrors([
                'identity' => 'Akun Google sudah terhubung dengan identitas lain.',
            ]);
        }

        $googleIdOwner = User::query()
            ->where('google_id', $googleUser->getId())
            ->where('id', '!=', $user->getKey())
            ->exists();

        if ($googleIdOwner) {
            return redirect()->route('login')->withErrors([
                'identity' => 'Identitas Google sudah digunakan oleh akun lain.',
            ]);
        }

        $user->forceFill([
            'google_id' => $googleUser->getId(),
            'google_avatar' => $googleUser->getAvatar(),
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        Auth::login($user, true);
        request()->session()->regenerate();

        $dashboardRoute = $user->isAdmin() ? 'admin.dashboard' : 'dashboard';

        return redirect()->intended(route($dashboardRoute));
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nim' => ['required', 'string', 'max:32', 'regex:/^[A-Za-z0-9.-]+$/', 'unique:users,nim'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        User::create($validated);

        return redirect()->route('login')->with('status', 'Akun berhasil dibuat. Silakan masuk ke portal.');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'identity' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);
        $identity = trim($validated['identity']);
        $identityField = filter_var($identity, FILTER_VALIDATE_EMAIL) ? 'email' : 'nim';
        $userId = User::query()->where($identityField, $identity)->value('id');
        $throttleIdentity = $userId === null ? $identity : 'user:'.$userId;
        $throttleKey = $this->loginThrottleKey($throttleIdentity, $request);
        $lockoutKey = $throttleKey.':lockout';

        if (RateLimiter::tooManyAttempts($lockoutKey, 1)) {
            $retryAfter = RateLimiter::availableIn($lockoutKey);

            return back()->withErrors([
                'identity' => $this->loginLockoutMessage($retryAfter),
            ])->onlyInput('identity');
        }

        if (! Auth::attempt([
            $identityField => $identity,
            'password' => $validated['password'],
        ], $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, self::LOGIN_LOCKOUT_SECONDS);

            if (RateLimiter::tooManyAttempts($throttleKey, self::LOGIN_MAX_ATTEMPTS)) {
                RateLimiter::clear($throttleKey);
                RateLimiter::hit($lockoutKey, self::LOGIN_LOCKOUT_SECONDS);
                $retryAfter = RateLimiter::availableIn($lockoutKey);

                return back()->withErrors([
                    'identity' => $this->loginLockoutMessage($retryAfter),
                ])->onlyInput('identity');
            }

            return back()->withErrors([
                'identity' => 'NIM/email atau kata sandi tidak sesuai.',
            ])->onlyInput('identity');
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        $isAdmin = $request->user()->isAdmin();
        $dashboardRoute = $isAdmin ? 'admin.dashboard' : 'dashboard';
        $intendedUrl = $request->session()->get('url.intended');
        $intendedPath = is_string($intendedUrl) ? parse_url($intendedUrl, PHP_URL_PATH) : null;
        $restrictedAreaRoute = $isAdmin ? 'dashboard' : 'admin.dashboard';
        $restrictedAreaPath = parse_url(route($restrictedAreaRoute), PHP_URL_PATH);

        if (is_string($intendedPath)
            && is_string($restrictedAreaPath)
            && ($intendedPath === $restrictedAreaPath || str_starts_with($intendedPath, $restrictedAreaPath.'/'))) {
            $request->session()->forget('url.intended');
        }

        return redirect()->intended(route($dashboardRoute));
    }

    private function loginThrottleKey(string $identity, Request $request): string
    {
        return 'login:'.Str::transliterate(Str::lower($identity).'|'.$request->ip());
    }

    private function loginLockoutMessage(int $retryAfter): string
    {
        $minutes = max(1, (int) ceil($retryAfter / 60));

        return "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$minutes} menit.";
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
