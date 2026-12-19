<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Request;
use App\Http\Response;
use App\Service\FeatureValidator;

/**
 * Catalog of research models (baselines + novelty models) and the input feature schema.
 */
final class CatalogController
{
    /**
     * @param list<array<string, mixed>> $models
     */
    public function __construct(private readonly array $models, private readonly FeatureValidator $validator)
    {
    }

    public function list(Request $request): Response
    {
        $family = $request->queryString('family');
        $items = $family === ''
            ? $this->models
            : array_values(array_filter($this->models, static fn (array $m): bool => $m['family'] === $family));

        return Response::json(['count' => count($items), 'models' => $items]);
    }

    /**
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): Response
    {
        foreach ($this->models as $model) {
            if ($model['id'] === ($params['id'] ?? '')) {
                return Response::json(['model' => $model]);
            }
        }

        return Response::error('Model not found', 404);
    }

    public function schema(Request $request): Response
    {
        return Response::json($this->validator->schema());
    }
}
