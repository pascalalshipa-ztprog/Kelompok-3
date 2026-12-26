<?php

namespace App\Http\Middleware;

use App\Services\TurnstileVerifier;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class VerifyTurnstile
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next)
    {
        $token = $request->string('turnstile_token')->toString();
        if (! app(TurnstileVerifier::class)->verify($token !== '' ? $token : null, $request->ip())) {
            throw ValidationException::withMessages([
                'turnstile_token' => 'Verifikasi keamanan CAPTCHA gagal. Silakan coba lagi.',
            ]);
        }

        return $next($request);
    }
}
