<?php

namespace App\Auth;

use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class JwtService
{
    /**
     * Issue a signed access token for the user.
     *
     * @param  list<string>  $abilities
     * @return array{access_token: string, token_type: string, expires_in: int}
     */
    public function issue(User $user, array $abilities): array
    {
        $issuedAt = time();
        $expiresIn = (int) config('jwt.ttl') * 60;

        $token = JWT::encode([
            'iss' => config('jwt.issuer'),
            'sub' => (string) $user->id,
            'iat' => $issuedAt,
            'nbf' => $issuedAt,
            'exp' => $issuedAt + $expiresIn,
            'jti' => (string) Str::uuid(),
            'abilities' => $abilities,
        ], config('jwt.secret'), config('jwt.algorithm'));

        return [
            'access_token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => $expiresIn,
        ];
    }

    /**
     * Decode and verify a signed token.
     */
    public function decode(string $token): object
    {
        return JWT::decode($token, new Key(config('jwt.secret'), config('jwt.algorithm')));
    }

    /**
     * Add a token id to the revocation list until it expires.
     */
    public function revoke(object $payload): void
    {
        if (! isset($payload->jti)) {
            return;
        }

        $secondsRemaining = max(1, (int) ($payload->exp ?? time()) - time());

        Cache::put($this->revocationKey($payload->jti), true, $secondsRemaining);
    }

    /**
     * Determine whether the token has been revoked.
     */
    public function isRevoked(object $payload): bool
    {
        return isset($payload->jti)
            && Cache::has($this->revocationKey($payload->jti));
    }

    private function revocationKey(string $tokenId): string
    {
        return 'jwt:revoked:'.$tokenId;
    }
}
