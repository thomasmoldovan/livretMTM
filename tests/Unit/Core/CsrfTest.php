<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use Tests\Support\TestCase;

final class CsrfTest extends TestCase
{
    public function testTokenIsGeneratedOnceAndReused(): void
    {
        $first  = Csrf::token();
        $second = Csrf::token();

        self::assertSame($first, $second);
        self::assertSame($first, $_SESSION['_csrf_token']);
    }

    public function testTokenIs256BitsOfHexEntropy(): void
    {
        $token = Csrf::token();

        self::assertSame(64, strlen($token));
        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $token);
    }

    public function testTokensDifferBetweenSessions(): void
    {
        $first = Csrf::token();

        $this->startCleanSession();

        self::assertNotSame($first, Csrf::token());
    }

    public function testANonStringSessionTokenIsReplaced(): void
    {
        $_SESSION['_csrf_token'] = ['not', 'a', 'string'];

        $token = Csrf::token();

        self::assertIsString($token);
        self::assertSame(64, strlen($token));
    }

    public function testFieldRendersAnEscapedHiddenInput(): void
    {
        $token = Csrf::token();

        self::assertSame(
            '<input type="hidden" name="_token" value="' . $token . '">',
            Csrf::field(),
        );
    }

    public function testIsValidAcceptsOnlyTheSessionToken(): void
    {
        $token = Csrf::token();

        self::assertTrue(Csrf::isValid($token));
        self::assertFalse(Csrf::isValid(strrev($token)));
        self::assertFalse(Csrf::isValid(''));
        self::assertFalse(Csrf::isValid(null));
        self::assertFalse(Csrf::isValid(substr($token, 0, 63)));
        self::assertFalse(Csrf::isValid($token . 'a'));
    }

    public function testIsValidRejectsEverythingWhenNoTokenWasIssued(): void
    {
        unset($_SESSION['_csrf_token']);

        self::assertFalse(Csrf::isValid('anything'));
        self::assertFalse(Csrf::isValid(''));
    }

    public function testVerifyPassesWithTheSessionToken(): void
    {
        $request = new Request('POST', '/x', [], ['_token' => Csrf::token()], []);

        Csrf::verify($request);

        $this->addToAssertionCount(1);
    }

    public function testVerifyAlsoAcceptsTheTokenFromTheQueryString(): void
    {
        $request = new Request('POST', '/x', ['_token' => Csrf::token()], [], []);

        Csrf::verify($request);

        $this->addToAssertionCount(1);
    }

    public function testVerifyRejectsAMissingToken(): void
    {
        Csrf::token();
        $request = new Request('POST', '/x', [], [], []);

        $this->expectException(HttpException::class);

        try {
            Csrf::verify($request);
        } catch (HttpException $e) {
            self::assertSame(403, $e->getStatusCode());
            throw $e;
        }
    }

    public function testVerifyRejectsAWrongToken(): void
    {
        Csrf::token();
        $request = new Request('POST', '/x', [], ['_token' => str_repeat('a', 64)], []);

        $this->expectException(HttpException::class);
        Csrf::verify($request);
    }

    public function testVerifyRejectsANonStringToken(): void
    {
        Csrf::token();
        $request = new Request('POST', '/x', [], ['_token' => ['array']], []);

        $this->expectException(HttpException::class);
        Csrf::verify($request);
    }
}
