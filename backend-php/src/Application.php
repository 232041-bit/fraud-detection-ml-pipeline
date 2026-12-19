<?php

declare(strict_types=1);

namespace App;

use App\Controller\AuthController;
use App\Controller\CatalogController;
use App\Controller\HealthController;
use App\Controller\MlProxyController;
use App\Controller\PredictionController;
use App\Controller\RecordController;
use App\Http\Cors;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Repository\RecordRepository;
use App\Repository\SessionRepository;
use App\Repository\UserRepository;
use App\Service\AuthService;
use App\Service\FeatureValidator;
use App\Service\MlClientInterface;
use App\Service\MlServiceUnavailable;
use PDO;

/**
 * Wires the router, controllers and services. handle() is pure (Request in, Response out),
 * so PHPUnit integration tests run the whole API without a web server.
 */
final class Application
{
    private Router $router;
    private Cors $cors;

    public function __construct(Config $config, PDO $pdo, MlClientInterface $ml)
    {
        $configDir = __DIR__ . '/../config';
        $users = new UserRepository($pdo);
        $auth = new AuthService($users, new SessionRepository($pdo), $config->tokenTtlHours);
        $records = new RecordRepository($pdo);
        $validator = FeatureValidator::fromFile($configDir . '/feature_schema.json');
        $models = json_decode((string) file_get_contents($configDir . '/models.json'), true, 16, JSON_THROW_ON_ERROR);
        /** @var list<array<string, mixed>> $models */

        $this->cors = new Cors($config->corsOrigins);
        $health = new HealthController($config, $pdo, $ml);
        $authC = new AuthController($auth);
        $catalog = new CatalogController($models, $validator);
        $predict = new PredictionController($auth, $validator, $ml, $records, array_column($models, 'id'));
        $recordC = new RecordController($auth, $records);
        $proxy = new MlProxyController($ml);

        $r = new Router();
        $r->add('GET', '/api/health', [$health, 'health']);
        $r->add('POST', '/api/auth/register', [$authC, 'register']);
        $r->add('POST', '/api/auth/login', [$authC, 'login']);
        $r->add('GET', '/api/auth/me', [$authC, 'me']);
        $r->add('POST', '/api/auth/logout', [$authC, 'logout']);
        $r->add('GET', '/api/models', [$catalog, 'list']);
        $r->add('GET', '/api/models/{id}', [$catalog, 'show']);
        $r->add('GET', '/api/schema', [$catalog, 'schema']);
        $r->add('POST', '/api/predict', [$predict, 'predict']);
        $r->add('GET', '/api/records', [$recordC, 'list']);
        $r->add('GET', '/api/records/stats', [$recordC, 'stats']);
        $r->add('GET', '/api/records/{id}', [$recordC, 'show']);
        $r->add('POST', '/api/records/{id}/status', [$recordC, 'updateStatus']);
        $r->add('DELETE', '/api/records/{id}', [$recordC, 'delete']);
        // Research endpoints of the ML service, orchestrated through PHP (Novelty 1 drift monitor)
        $r->add('GET', '/api/drift/status', [$proxy, 'driftStatus']);
        $r->add('POST', '/api/drift/reset', [$proxy, 'driftReset']);
        $r->add('POST', '/api/drift/batch', [$proxy, 'driftBatch']);
        $r->add('GET', '/api/drift/demo-batch', [$proxy, 'demoBatch']);
        $r->add('GET', '/api/novelty/summary', [$proxy, 'noveltySummary']);
        $this->router = $r;
    }

    public function handle(Request $request): Response
    {
        if ($this->cors->isPreflight($request)) {
            return $this->cors->apply($request, Response::empty(204));
        }
        try {
            $response = $this->router->dispatch($request);
        } catch (MlServiceUnavailable $e) {
            $response = Response::error('ML service unavailable', 503, ['detail' => $e->getMessage()]);
        } catch (\Throwable $e) {
            error_log('[backend-php] ' . $e::class . ': ' . $e->getMessage());
            $response = Response::error('Internal server error', 500);
        }

        return $this->cors->apply($request, $response->withHeader('X-Backend', 'php'));
    }
}
