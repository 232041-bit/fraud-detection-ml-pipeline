<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Request;
use App\Http\Response;
use App\Repository\RecordRepository;
use App\Service\AuthService;

/**
 * Record management: list, detail, review status and deletion of the analyst's scored applications.
 */
final class RecordController
{
    public function __construct(private readonly AuthService $auth, private readonly RecordRepository $records)
    {
    }

    public function list(Request $request): Response
    {
        $user = $this->auth->userForToken($request->bearerToken());
        if ($user === null) {
            return Response::error('Authentication required', 401);
        }
        $decision = $request->queryString('decision');
        $limit = (int) ($request->queryString('limit', '50') ?: 50);
        $offset = (int) $request->queryString('offset', '0');
        $uid = (int) $user['id'];

        return Response::json([
            'total' => $this->records->countForUser($uid),
            'records' => $this->records->listForUser($uid, $limit, $offset, $decision === '' ? null : $decision),
        ]);
    }

    public function stats(Request $request): Response
    {
        $user = $this->auth->userForToken($request->bearerToken());
        if ($user === null) {
            return Response::error('Authentication required', 401);
        }
        $uid = (int) $user['id'];

        return Response::json([
            'total' => $this->records->countForUser($uid),
            'by_decision' => $this->records->decisionCounts($uid),
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): Response
    {
        $user = $this->auth->userForToken($request->bearerToken());
        if ($user === null) {
            return Response::error('Authentication required', 401);
        }
        $record = $this->records->find((int) ($params['id'] ?? 0), (int) $user['id']);

        return $record === null ? Response::error('Record not found', 404) : Response::json(['record' => $record]);
    }

    /**
     * @param array<string, string> $params
     */
    public function updateStatus(Request $request, array $params): Response
    {
        $user = $this->auth->userForToken($request->bearerToken());
        if ($user === null) {
            return Response::error('Authentication required', 401);
        }
        $status = (string) (($request->json() ?? [])['status'] ?? '');
        if (!in_array($status, RecordRepository::STATUSES, true)) {
            return Response::error('Invalid status', 422, ['allowed' => RecordRepository::STATUSES]);
        }
        $id = (int) ($params['id'] ?? 0);
        if (!$this->records->updateStatus($id, (int) $user['id'], $status)) {
            return Response::error('Record not found', 404);
        }

        return Response::json(['record' => $this->records->find($id, (int) $user['id'])]);
    }

    /**
     * @param array<string, string> $params
     */
    public function delete(Request $request, array $params): Response
    {
        $user = $this->auth->userForToken($request->bearerToken());
        if ($user === null) {
            return Response::error('Authentication required', 401);
        }

        return $this->records->delete((int) ($params['id'] ?? 0), (int) $user['id'])
            ? Response::json(['status' => 'deleted'])
            : Response::error('Record not found', 404);
    }
}
