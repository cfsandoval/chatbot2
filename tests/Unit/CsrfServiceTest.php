<?php

declare(strict_types=1);

namespace TutorBot\Tests\Unit;

use PHPUnit\Framework\TestCase;
use TutorBot\Infrastructure\Security\CsrfService;

final class CsrfServiceTest extends TestCase
{
    public function testGeneratesAndValidatesToken(): void
    {
        $csrf = new CsrfService();
        $token = $csrf->getToken();

        self::assertNotEmpty($token);
        self::assertTrue($csrf->validateToken($token));
        self::assertFalse($csrf->validateToken('invalid-token'));

        $rotated = $csrf->rotateToken();
        self::assertNotSame($token, $rotated);
        self::assertFalse($csrf->validateToken($token));
        self::assertTrue($csrf->validateToken($rotated));
    }
}
