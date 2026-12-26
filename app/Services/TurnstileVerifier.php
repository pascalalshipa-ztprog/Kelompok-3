<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class TurnstileVerifier
{
    public function verify(?string $token, string $ip): bool
    {
        $secret = (string) config('turnstile.secret');
        $siteKey = (string) config('turnstile.site_key');

        if (! app()->isProduction() && $secret === '' && $siteKey === '') {
            return true;
        }

        if ($secret === '' || $token === null || $token === '') {
            return false;
        }

        $response = Http::asForm()
            ->timeout(5)
            ->retry(2, 100)
            ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => $secret,
                'response' => $token,
                'remoteip' => $ip,
            ]);

        return $response->successful() && (bool) $response->json('success', false);
    }
}
