<?php

declare(strict_types=1);

namespace Tests;

use App\Service\MlClientInterface;
use App\Service\MlResponse;
use App\Service\MlServiceUnavailable;

/**
 * Stand-in for the Flask research service, used by unit/integration tests.
 */
final class FakeMlClient implements MlClientInterface
{
    /** @var list<array{method: string, path: string, query: array<string, scalar>, body: array<mixed>|null}> */
    public array $calls = [];
    public bool $down = false;

    public function request(string $method, string $path, array $query = [], ?array $body = null): MlResponse
    {
        $this->calls[] = ['method' => $method, 'path' => $path, 'query' => $query, 'body' => $body];
        if ($this->down) {
            throw new MlServiceUnavailable('connection refused');
        }

        return match ($path) {
            '/health' => new MlResponse(200, ['status' => 'ok', 'features' => 31, 'models' => ['random_forest']]),
            '/predict' => new MlResponse(200, [
                'prediction' => 'Fraud', 'model' => $query['model'] ?? 'random_forest',
                'fraud_probability' => 0.87, 'threshold' => 0.31, 'decision' => 'FLAG_FRAUD',
            ]),
            '/drift/status' => new MlResponse(200, ['policy' => ['threshold' => 0.3], 'log' => []]),
            default => new MlResponse(404, ['error' => 'not found']),
        };
    }
}
