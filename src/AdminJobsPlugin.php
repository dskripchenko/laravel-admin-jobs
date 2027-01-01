<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelAdminJobs;

use Dskripchenko\LaravelAdmin\Admin;
use Dskripchenko\LaravelAdmin\Permission\ItemPermission;
use Dskripchenko\LaravelAdmin\Permission\Middleware\AdminAccess;
use Dskripchenko\LaravelAdmin\Plugin\AdminPlugin;
use Dskripchenko\LaravelAdmin\Plugin\ProvidesApi;
use Dskripchenko\LaravelAdminJobs\Http\Controllers\FailedJobController;
use Dskripchenko\LaravelAdminJobs\Http\Controllers\JobBatchController;
use Dskripchenko\LaravelAdminJobs\Resources\FailedJobResource;
use Dskripchenko\LaravelAdminJobs\Resources\JobBatchResource;
use Dskripchenko\LaravelAdminJobs\Status\FailedJobsStatusIndicator;
use Dskripchenko\LaravelAdminJobs\Widgets\QueueDepthWidget;

/**
 * An admin plugin registering the failed-jobs and batches resources together
 * with their permission groups.
 *
 * A host project wires it in through
 * `Admin::plugins([AdminJobsPlugin::class])` or puts it into `plugins[]` of
 * `config/admin.php`.
 *
 * The retry, forget and cancel calls are controllers of the panel's API
 * (`jobs_failed` and `jobs_batches`), so they sit behind the panel's sign-in
 * and appear in its OpenAPI document.
 */
final class AdminJobsPlugin implements AdminPlugin, ProvidesApi
{
    public function name(): string
    {
        return 'jobs';
    }

    public function version(): string
    {
        return \Composer\InstalledVersions::isInstalled('dskripchenko/laravel-admin-jobs')
            ? (\Composer\InstalledVersions::getPrettyVersion('dskripchenko/laravel-admin-jobs') ?? 'dev')
            : 'dev';
    }

    public function register(): void
    {
        // A no-op — the service bindings are registered by the service provider.
    }

    /**
     * `/api/admin/jobs_failed/{retry,forget,retryBatch,forgetBatch}` and
     * `/api/admin/jobs_batches/{cancel,retryFailed}`, each behind the
     * permission of its kind.
     *
     * @return array<string, array<string, mixed>>
     */
    public function apiControllers(): array
    {
        $guard = static fn (string $permission): array => [
            'method' => ['post'],
            'middleware' => [AdminAccess::class.':'.$permission],
        ];

        return [
            'jobs_failed' => [
                'controller' => FailedJobController::class,
                'actions' => [
                    'retry' => $guard('admin.system.jobs.failed.retry'),
                    'forget' => $guard('admin.system.jobs.failed.forget'),
                    'retryBatch' => $guard('admin.system.jobs.failed.retry'),
                    'forgetBatch' => $guard('admin.system.jobs.failed.forget'),
                ],
            ],
            'jobs_batches' => [
                'controller' => JobBatchController::class,
                'actions' => [
                    'cancel' => $guard('admin.system.jobs.batches.manage'),
                    'retryFailed' => $guard('admin.system.jobs.batches.manage'),
                ],
            ],
        ];
    }

    public function boot(Admin $admin): void
    {
        $admin->resources([
            FailedJobResource::class,
            JobBatchResource::class,
        ]);

        // The widget is registered, not placed: which queues a host has and
        // whether the depth belongs on its dashboard is the host's call. It
        // adds it to a dashboard through `QueueDepthWidget::make()->queues([...])`.
        $admin->widgets([QueueDepthWidget::class]);

        // A dot in the top bar when jobs have failed lately: a queue that
        // fails quietly is found only by somebody who thinks to look.
        if ((bool) config('admin-jobs.indicator.enabled', true)) {
            $admin->statusIndicators([FailedJobsStatusIndicator::class]);
        }

        // Source strings, not __() results: the group is registered once at
        // boot, and core translates it in the locale of each request. A name
        // translated here would be frozen in the boot locale and split from
        // the system group the other packs share.
        $admin->permissions(
            ItemPermission::group('Системные')
                ->addPermission('admin.system.jobs.failed.view', 'Failed jobs: просмотр')
                ->addPermission('admin.system.jobs.failed.retry', 'Failed jobs: перезапуск')
                ->addPermission('admin.system.jobs.failed.forget', 'Failed jobs: удаление')
                ->addPermission('admin.system.jobs.batches.view', 'Batches: просмотр')
                ->addPermission('admin.system.jobs.batches.manage', 'Batches: отмена и перезапуск'),
        );
    }
}
