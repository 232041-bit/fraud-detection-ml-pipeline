<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Request;
use App\Http\Response;
use App\Repository\RecordRepository;
use App\Service\AuthService;
use App\Service\FeatureValidator;
use App\Service\MlClientInterface;

/**
 * Request orchestration: validate the application in PHP, call the Python research model
 * over the Docker network, and store the scored record for the signed-in analyst.
 */
final class PredictionController
{
    /**
     * @param list<string> $modelIds
     */
    public function __construct(
        private readonly AuthService $auth,
        private readonly FeatureValidator $validator,
        private readonly MlClientInterface $ml,
        private readonly RecordRepository $records,
        private readonly array $modelIds,
    ) {
    }

    public function predict(Request $request): Response
    {
        $model = $request->queryString('model', 'random_forest') ?: 'random_forest';
        if (!in_array($model, $this->modelIds, true)) {
            return Response::error('Unknown model', 400, ['allowed' => $this->modelIds]);
        }
        $fair = in_array(strtolower($request->queryString('fair', '0')), ['1', 'true', 'yes'], true);
        $input = $request->json();
        if ($input === null || array_is_list($input)) {
            return Response::error('Expected a JSON object', 400);
        }
        $ref = null;
        if (isset($input['applicant_ref']) && is_string($input['applicant_ref'])) {
            $ref = substr($input['applicant_ref'], 0, 40);
            unset($input['applicant_ref']);
        }
        $errors = $this->validator->validate($input);
        if ($errors !== []) {
            return Response::error('Input schema mismatch', 400, ['details' => $errors]);
        }

        $ml = $this->ml->request('POST', '/predict', ['model' => $model, 'fair' => $fair ? 1 : 0], $input);
        if (!$ml->ok()) {
            return Response::error('ML service rejected the request', $ml->status >= 500 ? 502 : $ml->status, [
                'ml_error' => $ml->data,
            ]);
        }

        $result = $ml->data;
        $user = $this->auth->userForToken($request->bearerToken());
        $result['record_id'] = null;
        $result['served_by'] = 'backend-php -> ml-service';
        if ($user !== null) {
            $record = $this->records->create((int) $user['id'], $model, $fair, $input, $ml->data, $ref);
            $result['record_id'] = $record['id'];
            $result['applicant_ref'] = $record['applicant_ref'];
        }

        return Response::json($result);
    }
}
