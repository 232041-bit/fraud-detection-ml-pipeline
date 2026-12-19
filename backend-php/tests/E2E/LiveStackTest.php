<?php

declare(strict_types=1);

namespace Tests\E2E;

use PHPUnit\Framework\TestCase;

/**
 * End-to-end tests against the running Docker Compose stack (frontend nginx -> backend-php -> ml-service).
 * Run with:  E2E_BASE_URL=http://localhost:8081 vendor/bin/phpunit --testsuite e2e
 */
final class LiveStackTest extends TestCase
{
    private static string $base;
    private static ?string $token = null;
    private static int $recordId = 0;

    public static function setUpBeforeClass(): void
    {
        self::$base = rtrim((string) getenv('E2E_BASE_URL'), '/');
    }

    protected function setUp(): void
    {
        if (self::$base === '') {
            self::markTestSkipped('E2E_BASE_URL not set (run against the Compose stack).');
        }
    }

    /**
     * @param array<mixed>|null $body
     * @return array{0: int, 1: array<mixed>}
     */
    private static function http(string $method, string $path, ?array $body = null, ?string $token = null): array
    {
        $ch = curl_init(self::$base . $path);
        self::assertNotFalse($ch);
        $headers = ['Content-Type: application/json', 'Origin: http://localhost:4200'];
        if ($token !== null) {
            $headers[] = 'Authorization: Bearer ' . $token;
        }
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_HTTPHEADER => $headers,
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }
        $raw = (string) curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        $data = json_decode($raw, true);

        return [$status, is_array($data) ? $data : []];
    }

    public function testHealthThroughWholeStack(): void
    {
        [$status, $data] = self::http('GET', '/api/health');
        self::assertSame(200, $status);
        self::assertSame('ok', $data['status']);
        self::assertSame('ok', $data['ml_service']['status']);
    }

    /** @depends testHealthThroughWholeStack */
    public function testRegisterAndLogin(): void
    {
        $user = 'e2e_' . bin2hex(random_bytes(3));
        [$status] = self::http('POST', '/api/auth/register', ['username' => $user, 'email' => "{$user}@example.com", 'password' => 'E2eSecret123']);
        self::assertSame(201, $status);
        [$status, $data] = self::http('POST', '/api/auth/login', ['username' => $user, 'password' => 'E2eSecret123']);
        self::assertSame(200, $status);
        self::$token = (string) $data['token'];
    }

    /** @depends testRegisterAndLogin */
    public function testCatalogAndRealModelPrediction(): void
    {
        [$status, $data] = self::http('GET', '/api/models');
        self::assertSame(200, $status);
        self::assertGreaterThanOrEqual(4, $data['count']);

        $payload = json_decode((string) file_get_contents(__DIR__ . '/../fixtures_payload.json'), true);
        [$status, $data] = self::http('POST', '/api/predict?model=random_forest', $payload, self::$token);
        self::assertSame(200, $status, json_encode($data) ?: '');
        self::assertContains($data['decision'], ['APPROVE', 'MANUAL_REVIEW', 'FLAG_FRAUD']);
        self::assertGreaterThanOrEqual(0.0, $data['fraud_probability']);
        self::assertLessThanOrEqual(1.0, $data['fraud_probability']);
        self::assertIsInt($data['record_id']);
        self::$recordId = $data['record_id'];
    }

    /** @depends testCatalogAndRealModelPrediction */
    public function testRecordListingAndDetail(): void
    {
        [$status, $data] = self::http('GET', '/api/records', null, self::$token);
        self::assertSame(200, $status);
        self::assertSame(self::$recordId, $data['records'][0]['id']);
        [$status, $data] = self::http('GET', '/api/records/' . self::$recordId, null, self::$token);
        self::assertSame(200, $status);
        self::assertArrayHasKey('uncertainty', $data['record']['result']);
    }
}
