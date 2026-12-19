<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Cross-Origin Resource Sharing: the Angular UI may call the PHP API from another origin.
 */
final class Cors
{
    /**
     * @param list<string> $allowedOrigins  exact origins, or "*" for any
     */
    public function __construct(private readonly array $allowedOrigins)
    {
    }

    public function isPreflight(Request $request): bool
    {
        return $request->method === 'OPTIONS';
    }

    public function apply(Request $request, Response $response): Response
    {
        $origin = $request->header('Origin');
        if ($origin === null) {
            return $response;
        }
        if (!in_array('*', $this->allowedOrigins, true) && !in_array($origin, $this->allowedOrigins, true)) {
            return $response;
        }

        return $response
            ->withHeader('Access-Control-Allow-Origin', $origin)
            ->withHeader('Vary', 'Origin')
            ->withHeader('Access-Control-Allow-Methods', 'GET, POST, DELETE, OPTIONS')
            ->withHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization')
            ->withHeader('Access-Control-Max-Age', '600');
    }
}
