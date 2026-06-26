<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\HttpFoundation\Request;

/*
 * Bearer-token authentication. The assignment asks for a single configured
 * token; this is the framework-less equivalent of Laravel's `auth` middleware.
 *
 * Kept pure on purpose: it answers a yes/no question (isValid) and knows
 * nothing about HTTP responses. The front controller owns the 401 it builds
 * from a false answer, so this class has no Response dependency and is trivial
 * to unit-test.
 */
final class TokenAuthenticator
{
    public function __construct(private readonly ?string $configuredToken)
    {
    }

    public function isValid(Request $request): bool
    {
        // Fail closed: an unconfigured/empty token can never be matched. Without
        // this guard an empty configured token would authenticate an empty
        // provided token (both ''), silently leaving the API open.
        if ($this->configuredToken === null || $this->configuredToken === '') {
            return false;
        }

        $provided = $this->extractBearerToken($request) ?? '';

        // Constant-time compare — no early-exit timing leak an attacker could
        // use to recover the token byte by byte.
        return hash_equals($this->configuredToken, $provided);
    }

    /**
     * Parse `Authorization: Bearer <token>`. Scheme is matched
     * case-insensitively (RFC 7235); returns null if the header is absent or
     * not a Bearer scheme.
     */
    private function extractBearerToken(Request $request): ?string
    {
        $header = $request->headers->get('Authorization');
        if ($header === null) {
            return null;
        }

        if (!preg_match('/^Bearer\s+(.+)$/i', trim($header), $matches)) {
            return null;
        }

        return $matches[1];
    }
}
