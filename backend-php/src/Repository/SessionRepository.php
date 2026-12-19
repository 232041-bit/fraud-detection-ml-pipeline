<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

final class SessionRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function create(string $tokenHash, int $userId, int $ttlHours): void
    {
        $now = time();
        $stmt = $this->pdo->prepare(
            'INSERT INTO sessions (token_hash, user_id, created_at, expires_at) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$tokenHash, $userId, gmdate('c', $now), gmdate('c', $now + $ttlHours * 3600)]);
    }

    public function userIdFor(string $tokenHash): ?int
    {
        $stmt = $this->pdo->prepare('SELECT user_id, expires_at FROM sessions WHERE token_hash = ?');
        $stmt->execute([$tokenHash]);
        $row = $stmt->fetch();
        if (!is_array($row)) {
            return null;
        }
        if (strtotime((string) $row['expires_at']) < time()) {
            $this->delete($tokenHash);

            return null;
        }

        return (int) $row['user_id'];
    }

    public function delete(string $tokenHash): void
    {
        $this->pdo->prepare('DELETE FROM sessions WHERE token_hash = ?')->execute([$tokenHash]);
    }
}
