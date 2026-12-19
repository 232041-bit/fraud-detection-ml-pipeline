<?php

declare(strict_types=1);

namespace App\Controller;

use App\Config;
use App\Http\Request;
use App\Http\Response;
use App\Service\MlClientInterface;
use App\Service\MlServiceUnavailable;
use PDO;

final class HealthController
{
    public function __construct(
        private readonly Config $config,
        private readonly PDO $pdo,
        private readonly MlClientInterface $ml,
    ) {
    }

    public function health(Request $request): Response
    {
        $stmt = $this->pdo->query('SELECT 1');
        $dbOk = $stmt !== false && (int) $stmt->fetchColumn() === 1;
        try {
            $ml = $this->ml->request('GET', '/health');
            $mlStatus = $ml->ok() ? $ml->data : ['status' => 'error', 'http_status' => $ml->status];
        } catch (MlServiceUnavailable $e) {
            $mlStatus = ['status' => 'unreachable', 'detail' => $e->getMessage()];
        }
        $mlOk = ($mlStatus['status'] ?? '') === 'ok';

        return Response::json([
            'status' => $dbOk && $mlOk ? 'ok' : 'degraded',
            'service' => 'backend-php',
            'version' => $this->config->appVersion,
            'environment' => $this->config->appEnv,
            'php_version' => PHP_VERSION,
            'database' => $dbOk ? 'ok' : 'error',
            'ml_service' => $mlStatus,
        ], $dbOk ? 200 : 503);
    }
}
