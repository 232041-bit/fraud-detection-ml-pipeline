<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

/**
 * Prediction records: each scored loan application, owned by the analyst who submitted it.
 */
final class RecordRepository
{
    public const STATUSES = ['open', 'confirmed_fraud', 'confirmed_legit', 'closed'];

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param array<mixed> $input
     * @param array<mixed> $result
     * @return array<string, mixed>
     */
    public function create(int $userId, string $model, bool $fair, array $input, array $result, ?string $ref = null): array
    {
        $stmt = $this->pdo->prepare(<<<'SQL'
            INSERT INTO records (user_id, applicant_ref, model, fair_mode, prediction, decision,
                                 fraud_probability, threshold, input_json, result_json, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            SQL);
        $stmt->execute([
            $userId,
            $ref ?? 'APP-' . strtoupper(bin2hex(random_bytes(4))),
            $model,
            $fair ? 1 : 0,
            (string) ($result['prediction'] ?? 'unknown'),
            isset($result['decision']) ? (string) $result['decision'] : null,
            isset($result['fraud_probability']) ? (float) $result['fraud_probability'] : null,
            isset($result['threshold']) ? (float) $result['threshold'] : null,
            json_encode($input, JSON_THROW_ON_ERROR),
            json_encode($result, JSON_THROW_ON_ERROR),
            gmdate('c'),
        ]);
        $record = $this->find((int) $this->pdo->lastInsertId(), $userId);
        if ($record === null) {
            throw new \RuntimeException('Record insert failed');
        }

        return $record;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listForUser(int $userId, int $limit = 50, int $offset = 0, ?string $decision = null): array
    {
        $sql = 'SELECT id, applicant_ref, model, fair_mode, prediction, decision, fraud_probability, threshold, '
            . 'status, created_at FROM records WHERE user_id = :uid';
        if ($decision !== null) {
            $sql .= ' AND decision = :decision';
        }
        $sql .= ' ORDER BY id DESC LIMIT :limit OFFSET :offset';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        if ($decision !== null) {
            $stmt->bindValue(':decision', $decision);
        }
        $stmt->bindValue(':limit', max(1, min($limit, 200)), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return array_map([self::class, 'castSummary'], $stmt->fetchAll());
    }

    public function countForUser(int $userId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM records WHERE user_id = ?');
        $stmt->execute([$userId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array<string, int>
     */
    public function decisionCounts(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(decision, prediction) AS d, COUNT(*) AS n FROM records WHERE user_id = ? GROUP BY d"
        );
        $stmt->execute([$userId]);
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[(string) $row['d']] = (int) $row['n'];
        }

        return $out;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM records WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        $row = $stmt->fetch();
        if (!is_array($row)) {
            return null;
        }
        $record = self::castSummary($row);
        $record['input'] = json_decode((string) $row['input_json'], true);
        $record['result'] = json_decode((string) $row['result_json'], true);

        return $record;
    }

    public function updateStatus(int $id, int $userId, string $status): bool
    {
        $stmt = $this->pdo->prepare('UPDATE records SET status = ? WHERE id = ? AND user_id = ?');
        $stmt->execute([$status, $id, $userId]);

        return $stmt->rowCount() > 0;
    }

    public function delete(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM records WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);

        return $stmt->rowCount() > 0;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function castSummary(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'applicant_ref' => $row['applicant_ref'],
            'model' => $row['model'],
            'fair_mode' => (bool) $row['fair_mode'],
            'prediction' => $row['prediction'],
            'decision' => $row['decision'],
            'fraud_probability' => $row['fraud_probability'] === null ? null : (float) $row['fraud_probability'],
            'threshold' => $row['threshold'] === null ? null : (float) $row['threshold'],
            'status' => $row['status'],
            'created_at' => $row['created_at'],
        ];
    }
}
