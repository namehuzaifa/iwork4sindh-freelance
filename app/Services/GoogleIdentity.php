<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

/** Checks the access token that Google's browser popup returned and reads who it belongs to. */
class GoogleIdentity
{
    /** @return array{id: string, email: string, first: string, last: string}|null */
    public function fromAccessToken(string $token): ?array
    {
        $clientId = config('services.google.client_id');
        if (! $clientId) {
            return null;
        }

        try {
            $info = Http::timeout(10)->get('https://oauth2.googleapis.com/tokeninfo', ['access_token' => $token]);

            // "aud" must be our own client ID: a token issued to another site must not log anyone in here.
            if (! $info->successful() || $info->json('aud') !== $clientId
                || ! filter_var($info->json('email_verified'), FILTER_VALIDATE_BOOLEAN)
                || ! $info->json('sub') || ! $info->json('email')) {
                return null;
            }

            $person = Http::timeout(10)->withToken($token)->get('https://www.googleapis.com/oauth2/v3/userinfo');
        } catch (Throwable $e) {
            report($e);

            return null;
        }

        return [
            'id' => (string) $info->json('sub'),
            'email' => mb_strtolower($info->json('email')),
            'first' => (string) ($person->json('given_name') ?: $person->json('name') ?: ''),
            'last' => (string) ($person->json('family_name') ?: ''),
        ];
    }
}
