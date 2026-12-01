<?php

namespace App\Auth;

use Illuminate\Auth\GuardHelpers;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Contracts\Container\Container;
use Throwable;

class JwtGuard implements Guard
{
    use GuardHelpers;

    protected bool $manuallySet = false;

    protected ?string $resolvedToken = null;

    protected ?object $payload = null;

    public function __construct(
        UserProvider $provider,
        protected Container $app,
        protected JwtService $jwt,
    ) {
        $this->provider = $provider;
    }

    /**
     * Get the currently authenticated user.
     */
    public function user(): ?Authenticatable
    {
        if ($this->manuallySet) {
            return $this->user;
        }

        $token = $this->app['request']->bearerToken();

        if ($token === null) {
            return $this->forget();
        }

        if ($token !== $this->resolvedToken) {
            $this->resolvedToken = $token;
            $this->payload = $this->decode($token);
            $this->user = null;
        }

        if ($this->payload === null || $this->jwt->isRevoked($this->payload)) {
            return $this->forget();
        }

        return $this->user ??= $this->provider->retrieveById($this->payload->sub);
    }

    /**
     * Validate a user's credentials.
     */
    public function validate(array $credentials = []): bool
    {
        if (empty($credentials['email']) || empty($credentials['password'])) {
            return false;
        }

        $user = $this->provider->retrieveByCredentials($credentials);

        return $user !== null
            && $this->provider->validateCredentials($user, $credentials);
    }

    /**
     * Set the currently authenticated user.
     */
    public function setUser(Authenticatable $user): static
    {
        $this->user = $user;
        $this->manuallySet = true;
        $this->payload = (object) ['abilities' => ['*']];

        return $this;
    }

    /**
     * Get the abilities granted to the current token.
     *
     * @return list<string>
     */
    public function abilities(): array
    {
        $this->user();

        $abilities = $this->payload->abilities ?? [];

        return is_array($abilities)
            ? array_values(array_filter($abilities, 'is_string'))
            : [];
    }

    /**
     * Get the decoded payload of the current token.
     */
    public function payload(): ?object
    {
        $this->user();

        return $this->payload;
    }

    private function decode(string $token): ?object
    {
        try {
            return $this->jwt->decode($token);
        } catch (Throwable) {
            return null;
        }
    }

    private function forget(): null
    {
        $this->payload = null;

        return $this->user = null;
    }
}
