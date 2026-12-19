<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Request;
use App\Http\Response;
use App\Service\MlClientInterface;

/**
 * Forwards the research endpoints (drift-aware threshold monitor, experiment summary)
 * to the internal ML service, so the browser only ever talks to the PHP API.
 */
final class MlProxyController
{
    private const MODELS = ['random_forest', 'logistic_regression', 'deep_ensemble', 'mc_dropout'];

    public function __construct(private readonly MlClientInterface $ml)
    {
    }

    public function driftStatus(Request $request): Response
    {
        return $this->forward('GET', '/drift/status', ['model' => $this->model($request)]);
    }

    public function driftReset(Request $request): Response
    {
        return $this->forward('POST', '/drift/reset', $this->modelFair($request), []);
    }

    public function driftBatch(Request $request): Response
    {
        $body = $request->json();
        if ($body === null || !isset($body['records']) || !is_array($body['records'])) {
            return Response::error('Expected {"records": [...], "labels": [...]}', 400);
        }

        return $this->forward('POST', '/drift/batch', $this->modelFair($request), $body);
    }

    public function demoBatch(Request $request): Response
    {
        $month = max(0, min(7, (int) $request->queryString('month', '7')));
        $n = max(1, min(1500, (int) ($request->queryString('n', '1500') ?: 1500)));

        return $this->forward('GET', '/drift/demo-batch', ['month' => $month, 'n' => $n]);
    }

    public function noveltySummary(Request $request): Response
    {
        return $this->forward('GET', '/novelty/summary');
    }

    private function model(Request $request): string
    {
        $model = $request->queryString('model', 'random_forest');

        return in_array($model, self::MODELS, true) ? $model : 'random_forest';
    }

    /**
     * @return array<string, scalar>
     */
    private function modelFair(Request $request): array
    {
        $fair = in_array(strtolower($request->queryString('fair', '0')), ['1', 'true', 'yes'], true);

        return ['model' => $this->model($request), 'fair' => $fair ? 1 : 0];
    }

    /**
     * @param array<string, scalar> $query
     * @param array<mixed>|null     $body
     */
    private function forward(string $method, string $path, array $query = [], ?array $body = null): Response
    {
        $res = $this->ml->request($method, $path, $query, $body);

        return Response::json($res->data, $res->status);
    }
}
