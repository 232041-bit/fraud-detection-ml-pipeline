<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Database;
use App\Repository\SessionRepository;
use App\Repository\UserRepository;
use App\Service\AuthService;
use App\Service\ConflictError;
use App\Service\ValidationError;
use PHPUnit\Framework\TestCase;

final class AuthServiceTest extends TestCase
{
    private AuthService $auth;

    protected function setUp(): void
    {
        $pdo = Database::connect(':memory:');
        $this->auth = new AuthService(new UserRepository($pdo), new SessionRepository($pdo), 1);
    }

    public function testRegisterLoginAndTokenLookup(): void
    {
        $reg = $this->auth->register('analyst1', 'Analyst1@Example.com', 'Secret123!');
        self::assertSame('analyst1@example.com', $reg['user']['email']);
        self::assertSame(64, strlen($reg['token']));
        self::assertArrayNotHasKey('password_hash', $reg['user']);

        $login = $this->auth->login('analyst1', 'Secret123!');
        self::assertNotNull($login);
        self::assertSame('analyst1', $this->auth->userForToken($login['token'])['username'] ?? null);
        self::assertNull($this->auth->login('analyst1', 'wrong-password'));
    }

    public function testLogoutRevokesToken(): void
    {
        $token = $this->auth->register('analyst2', 'a2@example.com', 'Secret123!')['token'];
        $this->auth->logout($token);
        self::assertNull($this->auth->userForToken($token));
    }

    public function testRejectsDuplicatesAndWeakPasswords(): void
    {
        $this->auth->register('analyst3', 'a3@example.com', 'Secret123!');
        $this->expectException(ConflictError::class);
        $this->auth->register('analyst3', 'other@example.com', 'Secret123!');
    }

    public function testRejectsShortPassword(): void
    {
        $this->expectException(ValidationError::class);
        $this->auth->register('analyst4', 'a4@example.com', 'short');
    }
}
