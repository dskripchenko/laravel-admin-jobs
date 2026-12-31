<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelAdminJobs\Tests\Feature;

use Dskripchenko\LaravelAdmin\Admin;
use Dskripchenko\LaravelAdminJobs\Status\FailedJobsStatusIndicator;
use Dskripchenko\LaravelAdminJobs\Tests\TestCase;

final class FailedJobsStatusIndicatorDisabledTest extends TestCase
{
    protected function defineAdditionalEnvironment($app): void
    {
        parent::defineAdditionalEnvironment($app);
        $app['config']->set('admin-jobs.indicator.enabled', false);
    }

    public function test_the_indicator_can_be_turned_off(): void
    {
        $this->assertNotContains(FailedJobsStatusIndicator::class, app(Admin::class)->getStatusIndicators());
    }
}
