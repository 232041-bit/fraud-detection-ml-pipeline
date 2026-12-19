<?php

declare(strict_types=1);

namespace App;

/**
 * Runtime configuration, read from environment variables (.env in Docker Compose).
 */
final class Config
{
    /**
     * @param list<string> $corsOrigins
     */
    public function __construct(
        public readonly string $dbPath,
        public readonly string $mlServiceUrl,
        public readonly int $mlTimeout,
        public readonly array $corsOrigins,
        public readonly int $tokenTtlHours,
        public readonly string $appVersion,
        public readonly string $appEnv,
    ) {
    }

    public static function fromEnvironment(): self
    {
        $origins = array_values(array_filter(array_map(
            'trim',
            explode(',', self::env('CORS_ALLOWED_ORIGINS', 'http://localhost:4200,http://127.0.0.1:4200'))
        ), static fn (string $o): bool => $o !== ''));

        return new self(
            dbPath: self::env('DB_PATH', __DIR__ . '/../var/app.sqlite'),
            mlServiceUrl: rtrim(self::env('ML_SERVICE_URL', 'http://127.0.0.1:5000'), '/'),
            mlTimeout: (int) self::env('ML_TIMEOUT_SECONDS', '30'),
            corsOrigins: $origins,
            tokenTtlHours: (int) self::env('TOKEN_TTL_HOURS', '24'),
            appVersion: self::env('APP_VERSION', '1.0.0'),
            appEnv: self::env('APP_ENV', 'production'),
        );
    }

    private static function env(string $key, string $default): string
    {
        $value = getenv($key);

        return $value === false || $value === '' ? $default : $value;
    }
}
