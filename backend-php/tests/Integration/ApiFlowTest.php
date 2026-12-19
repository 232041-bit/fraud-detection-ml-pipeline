<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application;
use App\Config;
use App\Database;
use App\Http\Request;
use App\Http\Response;
use PHPUnit\Framework\TestCase;
use Tests\FakeMlClient;

/**
 * Full PHP API flow through Application::handle(): register -> login -> catalog -> predict -> records.
 */
final class ApiFlowTest extends TestCase
{
    private Application $app;
    private FakeMlClient $ml;
    /** @var array<string, mixed> */
    private array $payload;

    protected function setUp(): void
    {
        $config = new Config(':memory:', 'http://ml', 5, ['http://localhost:4200'], 1, 'test', 'test');
        $this->ml = new FakeMlClient();
        $this->app = new Application($config, Database::connect(':memory:'), $this->ml);
        $this->payload = json_decode((string) file_get_contents(__DIR__ . '/../fixtures_payload.json'), true);
    }

    /**
     * @param array<mixed>|null $body
     * @param array<string, string> $query
     */
    private function call(string $method, string $path, ?array $body = null, ?string $token = null, array $query = []): Response
    {
        $headers = ['Origin' => 'http://localhost:4200'];
        if ($token !== null) {
            $headers['Authorization'] = 'Bearer ' . $token;
        }

        return $this->app->handle(new Request($method, $path, $query, $headers, $body === null ? '' : (string) json_encode($body)));
    }

    public function testHealthReportsPhpAndMlService(): void
    {
        $res = $this->call('GET', '/api/health');
        self::assertSame(200, $res->status);
        self::assertSame('ok', $res->data()['status']);
        self::assertSame('backend-php', $res->data()['service']);
        self::assertSame('http://localhost:4200', $res->headers['Access-Control-Allow-Origin'] ?? null);
    }

    public function testCorsPreflight(): void
    {
        $res = $this->call('OPTIONS', '/api/predict');
        self::assertSame(204, $res->status);
        self::assertStringContainsString('Authorization', $res->headers['Access-Control-Allow-Headers'] ?? '');
    }

    public function testCompleteUserAndResearchFlow(): void
    {
        $reg = $this->call('POST', '/api/auth/register', ['username' => 'amna', 'email' => 'amna@example.com', 'password' => 'Secret123!']);
        self::assertSame(201, $reg->status);

        $login = $this->call('POST', '/api/auth/login', ['username' => 'amna', 'password' => 'Secret123!']);
        self::assertSame(200, $login->status);
        $token = (string) $login->data()['token'];

        self::assertSame('amna', $this->call('GET', '/api/auth/me', null, $token)->data()['user']['username']);
        self::assertSame(4, $this->call('GET', '/api/models')->data()['count']);
        self::assertSame(200, $this->call('GET', '/api/models/random_forest')->status);
        self::assertSame(404, $this->call('GET', '/api/models/nope')->status);

        $pred = $this->call('POST', '/api/predict', $this->payload + ['applicant_ref' => 'APP-TEST'], $token, ['model' => 'random_forest']);
        self::assertSame(200, $pred->status);
        self::assertSame('FLAG_FRAUD', $pred->data()['decision']);
        $recordId = $pred->data()['record_id'];
        self::assertIsInt($recordId);
        self::assertSame('/predict', $this->ml->calls[array_key_last($this->ml->calls)]['path']);

        $list = $this->call('GET', '/api/records', null, $token);
        self::assertSame(1, $list->data()['total']);
        $detail = $this->call('GET', "/api/records/{$recordId}", null, $token);
        self::assertSame('APP-TEST', $detail->data()['record']['applicant_ref']);
        self::assertSame(0.9, $detail->data()['record']['input']['income']);

        $status = $this->call('POST', "/api/records/{$recordId}/status", ['status' => 'confirmed_fraud'], $token);
        self::assertSame('confirmed_fraud', $status->data()['record']['status']);
        self::assertSame(['FLAG_FRAUD' => 1], $this->call('GET', '/api/records/stats', null, $token)->data()['by_decision']);

        self::assertSame(200, $this->call('DELETE', "/api/records/{$recordId}", null, $token)->status);
        self::assertSame(200, $this->call('POST', '/api/auth/logout', null, $token)->status);
        self::assertSame(401, $this->call('GET', '/api/records', null, $token)->status);
    }

    public function testAnonymousPredictionIsNotStored(): void
    {
        $res = $this->call('POST', '/api/predict', $this->payload);
        self::assertSame(200, $res->status);
        self::assertNull($res->data()['record_id']);
    }

    public function testValidationErrors(): void
    {
        $bad = $this->payload;
        unset($bad['income']);
        self::assertSame(400, $this->call('POST', '/api/predict', $bad)->status);
        self::assertSame(400, $this->call('POST', '/api/predict', $this->payload, null, ['model' => 'svm'])->status);
        self::assertSame(400, $this->app->handle(new Request('POST', '/api/predict', [], [], 'not-json'))->status);
        self::assertSame(401, $this->call('POST', '/api/auth/login', ['username' => 'x', 'password' => 'y'])->status);
        self::assertSame(422, $this->call('POST', '/api/auth/register', ['username' => 'ab', 'email' => 'bad', 'password' => '1'])->status);
    }

    public function testMlServiceDownGives503(): void
    {
        $this->ml->down = true;
        self::assertSame(503, $this->call('POST', '/api/predict', $this->payload)->status);
        self::assertSame('degraded', $this->call('GET', '/api/health')->data()['status']);
    }

    public function testDriftEndpointsAreForwarded(): void
    {
        $res = $this->call('GET', '/api/drift/status', null, null, ['model' => 'random_forest']);
        self::assertSame(200, $res->status);
        self::assertSame('/drift/status', $this->ml->calls[0]['path']);
    }
}
