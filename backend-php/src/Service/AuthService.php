<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\SessionRepository;
use App\Repository\UserRepository;

/**
 * Registration, login and bearer-token sessions. Passwords use password_hash (bcrypt/argon);
 * only a SHA-256 hash of each session token is stored.
 */
final class AuthService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly SessionRepository $sessions,
        private readonly int $tokenTtlHours = 24,
    ) {
    }

    /**
     * @return array{user: array<string, mixed>, token: string}
     */
    public function register(string $username, string $email, string $password): array
    {
        $username = trim($username);
        $email = strtolower(trim($email));
        if (preg_match('/^[A-Za-z0-9_.-]{3,32}$/', $username) !== 1) {
            throw new ValidationError('username must be 3-32 characters: letters, digits, _ . -');
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new ValidationError('a valid email is required');
        }
        if (strlen($password) < 8) {
            throw new ValidationError('password must be at least 8 characters');
        }
        if ($this->users->findByLogin($username) !== null || $this->users->findByLogin($email) !== null) {
            throw new ConflictError('username or email already registered');
        }
        $user = $this->users->create($username, $email, password_hash($password, PASSWORD_DEFAULT));

        return ['user' => UserRepository::publicView($user), 'token' => $this->issueToken((int) $user['id'])];
    }

    /**
     * @return array{user: array<string, mixed>, token: string}|null
     */
    public function login(string $login, string $password): ?array
    {
        $user = $this->users->findByLogin(strtolower(trim($login))) ?? $this->users->findByLogin(trim($login));
        if ($user === null || !password_verify($password, (string) $user['password_hash'])) {
            return null;
        }

        return ['user' => UserRepository::publicView($user), 'token' => $this->issueToken((int) $user['id'])];
    }

    /**
     * @return array<string, mixed>|null the user for a valid, unexpired token
     */
    public function userForToken(?string $token): ?array
    {
        if ($token === null || $token === '') {
            return null;
        }
        $userId = $this->sessions->userIdFor(hash('sha256', $token));

        return $userId === null ? null : $this->users->find($userId);
    }

    public function logout(string $token): void
    {
        $this->sessions->delete(hash('sha256', $token));
    }

    private function issueToken(int $userId): string
    {
        $token = bin2hex(random_bytes(32));
        $this->sessions->create(hash('sha256', $token), $userId, $this->tokenTtlHours);

        return $token;
    }
}
