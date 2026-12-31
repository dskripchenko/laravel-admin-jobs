<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelAdminJobs\Status;

use Dskripchenko\LaravelAdmin\Panel\Panels;
use Dskripchenko\LaravelAdmin\Status\StatusIndicator;
use Dskripchenko\LaravelAdminJobs\Models\FailedJob;
use Dskripchenko\LaravelAdminJobs\Resources\FailedJobResource;
use Illuminate\Support\Facades\Auth;

/**
 * The failed jobs of the last day, in the top bar.
 *
 * The panel hides an indicator whose status is `ok`, so this one speaks only
 * when jobs have failed within the window, and only to the people who may open
 * the failed-jobs screen it points to. Everybody else gets `ok` and an empty
 * label: the count of failures is not for them, and the check must not run a
 * query for them either.
 *
 * Forgetting or retrying a job removes its row, so the indicator calms down by
 * itself once somebody has dealt with the failures.
 */
final class FailedJobsStatusIndicator implements StatusIndicator
{
    public const PERMISSION = 'admin.system.jobs.failed.view';

    public function key(): string
    {
        return 'admin.jobs';
    }

    /**
     * @return array{status: 'ok'|'warning'|'error'|'unknown', label: string, detail?: string, url?: string}
     */
    public function state(): array
    {
        if (! $this->allowed()) {
            return ['status' => 'ok', 'label' => ''];
        }

        $hours = max(1, (int) config('admin-jobs.indicator.window_hours', 24));
        $failed = FailedJob::query()->where('failed_at', '>=', now()->subHours($hours))->count();

        $warning = max(1, (int) config('admin-jobs.indicator.warning', 1));
        $error = max($warning, (int) config('admin-jobs.indicator.error', 10));
        $status = match (true) {
            $failed >= $error => 'error',
            $failed >= $warning => 'warning',
            default => 'ok',
        };

        return [
            'status' => $status,
            'label' => $status === 'ok'
                ? __('Нет упавших задач')
                : __('Упавшие задачи: :count', ['count' => $failed]),
            'detail' => __('За последние :hours ч', ['hours' => $hours]),
            'url' => '/r/'.FailedJobResource::slug(),
        ];
    }

    /**
     * The same rule the panel applies to widget permissions: a user model
     * without the access trait is not subject to the role matrix.
     */
    private function allowed(): bool
    {
        $user = Auth::guard(Panels::currentGuard())->user();
        if ($user === null) {
            return false;
        }

        return ! method_exists($user, 'hasAccess') || (bool) $user->hasAccess(self::PERMISSION);
    }
}
