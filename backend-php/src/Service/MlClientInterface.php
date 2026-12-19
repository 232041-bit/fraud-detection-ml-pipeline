<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Client for the internal Python/Flask research inference service (ml-service on the Docker network).
 */
interface MlClientInterface
{
    /**
     * @param array<string, scalar>  $query
     * @param array<mixed>|null      $body
     */
    public function request(string $method, string $path, array $query = [], ?array $body = null): MlResponse;
}
