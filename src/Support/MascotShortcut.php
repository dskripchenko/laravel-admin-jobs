<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelAdminJobs\Support;

use Dskripchenko\LaravelAdminJobs\Resources\FailedJobResource;
use Dskripchenko\LaravelAdminJobs\Status\FailedJobsStatusIndicator;
use Dskripchenko\LaravelAdminMascot\Facades\Mascot;
use Dskripchenko\LaravelAdminMascot\Menu\MascotItem;

/**
 * A shortcut to the failed jobs in the menu of the mascot, when the mascot is
 * installed (dskripchenko/laravel-admin-mascot, a suggestion, never a
 * requirement). Without it nothing happens.
 */
final class MascotShortcut
{
    public const ID = 'jobs.failed';

    public static function register(): void
    {
        if (! (bool) config('admin-jobs.mascot_menu', true) || ! class_exists(Mascot::class)) {
            return;
        }

        $path = trim((string) config('admin.path', 'admin'), '/');
        $prefix = $path === '' ? '' : '/'.$path;

        Mascot::menu()->add(
            MascotItem::make(self::ID, [
                'en' => 'Failed jobs',
                'ru' => 'Упавшие задачи',
                'de' => 'Fehlgeschlagene Jobs',
                'zh' => '失败的任务',
            ])
                // The mascot links to a plain address, not to a route of the
                // panel, so the panel's own prefix goes in. A panel mounted at
                // the root has an empty one, and "//r/..." would be refused as
                // a protocol-relative address.
                ->url($prefix.'/r/'.FailedJobResource::slug())
                ->permission(FailedJobsStatusIndicator::PERMISSION)
                ->order(40),
        );
    }
}
