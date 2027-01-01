<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelAdminJobs\Http\Controllers;

use Dskripchenko\LaravelAdminJobs\Services\JobOperations;
use Dskripchenko\LaravelApi\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Retrying and forgetting failed jobs: the `jobs_failed` controller of the
 * panel's API.
 *
 * AdminJobsPlugin::apiControllers() serves it and puts each action behind the
 * `admin.system.jobs.failed.retry` or `.forget` permission.
 */
final class FailedJobController extends ApiController
{
    public function __construct(private readonly JobOperations $ops) {}

    /**
     * @input string $uuid The failed job's UUID.
     *
     * @output object $payload
     * @output boolean $payload.success
     * @output string $payload.reason Why the job could not be retried (null when it was).
     *
     * @security AdminSession
     *
     * @response 200 {SuccessResponse}
     * @response 403 {ForbiddenErrorResponse} The person lacks the permission of the action
     * @response 422 {ValidationErrorResponse}
     */
    public function retry(Request $request): JsonResponse
    {
        $data = $request->validate(['uuid' => ['required', 'string']]);
        $result = $this->ops->retry([$data['uuid']]);

        return $this->success(['success' => $result->count() === 1, 'reason' => $result->failed[$data['uuid']] ?? null]);
    }

    /**
     * @input string $uuid The failed job's UUID.
     *
     * @output object $payload
     * @output boolean $payload.deleted Whether a failed job with that UUID was there.
     *
     * @security AdminSession
     *
     * @response 200 {SuccessResponse}
     * @response 403 {ForbiddenErrorResponse} The person lacks the permission of the action
     * @response 422 {ValidationErrorResponse}
     */
    public function forget(Request $request): JsonResponse
    {
        $data = $request->validate(['uuid' => ['required', 'string']]);
        $ok = $this->ops->forgetFailedJob($data['uuid']);

        return $this->success(['deleted' => $ok]);
    }

    /**
     * @input array $uuids The failed jobs' UUIDs, at least one.
     *
     * @output object $payload
     * @output integer $payload.count The jobs pushed back onto their queues.
     * @output object $payload.failed The ones that could not be: uuid => reason.
     *
     * @security AdminSession
     *
     * @response 200 {SuccessResponse}
     * @response 403 {ForbiddenErrorResponse} The person lacks the permission of the action
     * @response 422 {ValidationErrorResponse}
     */
    public function retryBatch(Request $request): JsonResponse
    {
        $data = $request->validate([
            'uuids' => ['required', 'array', 'min:1'],
            'uuids.*' => ['string'],
        ]);
        $result = $this->ops->retry(array_values($data['uuids']));

        return $this->success(['count' => $result->count(), 'failed' => (object) $result->failed]);
    }

    /**
     * @input array $uuids The failed jobs' UUIDs, at least one.
     *
     * @output object $payload
     * @output integer $payload.count The jobs forgotten.
     *
     * @security AdminSession
     *
     * @response 200 {SuccessResponse}
     * @response 403 {ForbiddenErrorResponse} The person lacks the permission of the action
     * @response 422 {ValidationErrorResponse}
     */
    public function forgetBatch(Request $request): JsonResponse
    {
        $data = $request->validate([
            'uuids' => ['required', 'array', 'min:1'],
            'uuids.*' => ['string'],
        ]);
        $count = $this->ops->forgetFailedJobs($data['uuids']);

        return $this->success(['count' => $count]);
    }
}
