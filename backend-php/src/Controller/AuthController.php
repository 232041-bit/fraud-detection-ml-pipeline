<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Request;
use App\Http\Response;
use App\Repository\UserRepository;
use App\Service\AuthService;
use App\Service\ConflictError;
use App\Service\ValidationError;

final class AuthController
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    public function register(Request $request): Response
    {
        $body = $request->json() ?? [];
        try {
            $result = $this->auth->register(
                self::str($body, 'username'),
                self::str($body, 'email'),
                self::str($body, 'password'),
            );
        } catch (ValidationError $e) {
            return Response::error($e->getMessage(), 422);
        } catch (ConflictError $e) {
            return Response::error($e->getMessage(), 409);
        }

        return Response::json($result, 201);
    }

    public function login(Request $request): Response
    {
        $body = $request->json() ?? [];
        $login = self::str($body, 'username') ?: self::str($body, 'email');
        $result = $this->auth->login($login, self::str($body, 'password'));

        return $result === null ? Response::error('Invalid credentials', 401) : Response::json($result);
    }

    public function me(Request $request): Response
    {
        $user = $this->auth->userForToken($request->bearerToken());

        return $user === null
            ? Response::error('Authentication required', 401)
            : Response::json(['user' => UserRepository::publicView($user)]);
    }

    public function logout(Request $request): Response
    {
        $token = $request->bearerToken();
        if ($token === null || $this->auth->userForToken($token) === null) {
            return Response::error('Authentication required', 401);
        }
        $this->auth->logout($token);

        return Response::json(['status' => 'logged_out']);
    }

    /**
     * @param array<mixed> $body
     */
    private static function str(array $body, string $key): string
    {
        return is_string($body[$key] ?? null) ? $body[$key] : '';
    }
}
