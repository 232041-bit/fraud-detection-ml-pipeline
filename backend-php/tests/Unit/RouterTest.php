<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    public function testMatchesPathParameters(): void
    {
        $router = new Router();
        $router->add('GET', '/api/records/{id}', static fn (Request $r, array $p): Response => Response::json(['id' => $p['id']]));

        $response = $router->dispatch(new Request('GET', '/api/records/42'));

        self::assertSame(200, $response->status);
        self::assertSame(['id' => '42'], $response->data());
    }

    public function testUnknownPathIs404AndWrongMethodIs405(): void
    {
        $router = new Router();
        $router->add('GET', '/api/health', static fn (): Response => Response::json(['ok' => true]));

        self::assertSame(404, $router->dispatch(new Request('GET', '/nope'))->status);
        self::assertSame(405, $router->dispatch(new Request('POST', '/api/health'))->status);
    }
}
