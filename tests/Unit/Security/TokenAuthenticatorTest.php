<?php

declare(strict_types=1);

namespace Tests\Unit\Security;

use App\Security\TokenAuthenticator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class TokenAuthenticatorTest extends TestCase
{
    private function requestWith(?string $authorization): Request
    {
        $request = Request::create('/products');
        if ($authorization !== null) {
            $request->headers->set('Authorization', $authorization);
        }

        return $request;
    }

    public function testValidTokenIsAccepted(): void
    {
        $auth = new TokenAuthenticator('secret');
        self::assertTrue($auth->isValid($this->requestWith('Bearer secret')));
    }

    public function testSchemeIsCaseInsensitive(): void
    {
        $auth = new TokenAuthenticator('secret');
        self::assertTrue($auth->isValid($this->requestWith('bearer secret')));
    }

    public function testWrongTokenIsRejected(): void
    {
        $auth = new TokenAuthenticator('secret');
        self::assertFalse($auth->isValid($this->requestWith('Bearer nope')));
    }

    public function testMissingHeaderIsRejected(): void
    {
        $auth = new TokenAuthenticator('secret');
        self::assertFalse($auth->isValid($this->requestWith(null)));
    }

    public function testMalformedSchemeIsRejected(): void
    {
        $auth = new TokenAuthenticator('secret');
        self::assertFalse($auth->isValid($this->requestWith('Basic secret')));
        self::assertFalse($auth->isValid($this->requestWith('secret')));
    }

    public function testEmptyConfiguredTokenFailsClosed(): void
    {
        $auth = new TokenAuthenticator('');
        self::assertFalse($auth->isValid($this->requestWith('Bearer ')));
        self::assertFalse($auth->isValid($this->requestWith('Bearer anything')));
    }

    public function testNullConfiguredTokenFailsClosed(): void
    {
        $auth = new TokenAuthenticator(null);
        self::assertFalse($auth->isValid($this->requestWith('Bearer anything')));
    }
}
