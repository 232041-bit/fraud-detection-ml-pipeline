<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Database;
use App\Repository\RecordRepository;
use App\Repository\UserRepository;
use PHPUnit\Framework\TestCase;

final class RecordRepositoryTest extends TestCase
{
    public function testCreateListFindStatusAndOwnership(): void
    {
        $pdo = Database::connect(':memory:');
        $users = new UserRepository($pdo);
        $alice = (int) $users->create('alice', 'alice@example.com', 'x')['id'];
        $bob = (int) $users->create('bob', 'bob@example.com', 'x')['id'];
        $repo = new RecordRepository($pdo);

        $rec = $repo->create($alice, 'random_forest', false, ['income' => 0.9],
            ['prediction' => 'Fraud', 'decision' => 'FLAG_FRAUD', 'fraud_probability' => 0.9, 'threshold' => 0.3], 'APP-1');

        self::assertSame('APP-1', $rec['applicant_ref']);
        self::assertSame(['income' => 0.9], $rec['input']);
        self::assertSame(1, $repo->countForUser($alice));
        self::assertCount(1, $repo->listForUser($alice, 10, 0, 'FLAG_FRAUD'));
        self::assertSame(['FLAG_FRAUD' => 1], $repo->decisionCounts($alice));
        self::assertNull($repo->find((int) $rec['id'], $bob), 'other users cannot read the record');
        self::assertTrue($repo->updateStatus((int) $rec['id'], $alice, 'confirmed_fraud'));
        self::assertSame('confirmed_fraud', $repo->find((int) $rec['id'], $alice)['status'] ?? null);
        self::assertFalse($repo->delete((int) $rec['id'], $bob));
        self::assertTrue($repo->delete((int) $rec['id'], $alice));
    }
}
