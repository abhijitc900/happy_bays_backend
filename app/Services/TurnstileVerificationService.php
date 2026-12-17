<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use LogicException;

class TurnstileVerificationService
{
    public function verify(string $token): bool
    {
        $secret = config('services.turnstile.secret_key');
        if (! is_string($secret) || trim($secret) === '') {
            throw new LogicException('The Cloudflare Turnstile secret key is not configured.');
        }

        $response = Http::asForm()
            ->connectTimeout(3)
            ->timeout(5)
            ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => $secret,
                'response' => $token,
            ]);

        $response->throw();

        return $response->json('success') === true;
    }
}
