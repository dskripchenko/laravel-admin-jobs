<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelAdminJobs\Http\Controllers;

use Dskripchenko\LaravelAdminJobs\Services\JobOperations;
use Dskripchenko\LaravelApi\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Cancelling and retrying the failed jobs of Bus::batch() batches: the
 * `jobs_batches` controller of the panel's API.
 *
 * AdminJobsPlugin::apiControllers() serves it behind the
 * `admin.system.jobs.batches.manage` permission.
 */
final class JobBatchController extends ApiController
{
    public function __construct(private readonly JobOperations $ops) {}

    /**
     * @input string $id Batch UUID.
     *
     * @output object $payload
     * @output boolean $payload.cancelled
     *
     * @security AdminSession
     *
     * @response 200 {SuccessResponse}
     * @response 403 {ForbiddenErrorResponse} The person lacks the permission of the action
     * @response 422 {ValidationErrorResponse}
     */
    public function cancel(Request $request): JsonResponse
    {
        $data = $request->validate(['id' => ['required', 'string']]);
        $ok = $this->ops->cancelBatch($data['id']);

        return $this->success(['cancelled' => $ok]);
    }

    /**
     * @input string $id
     *
     * @output object $payload
     * @output boolean $payload.dispatched At least one failed job went back onto its queue.
     * @output integer $payload.count The jobs pushed back onto their queues.
     * @output object $payload.failed The ones that could not be: uuid => reason.
     *
     * @security AdminSession
     *
     * @response 200 {SuccessResponse}
     * @response 403 {ForbiddenErrorResponse} The person lacks the permission of the action
     * @response 422 {ValidationErrorResponse}
     */
    public function retryFailed(Request $request): JsonResponse
    {
        $data = $request->validate(['id' => ['required', 'string']]);
        $result = $this->ops->retryBatch($data['id']);

        return $this->success(['dispatched' => $result->count() > 0, 'count' => $result->count(), 'failed' => (object) $result->failed]);
    }
}
