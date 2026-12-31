<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelAdminJobs\Tests\Feature;

use Dskripchenko\LaravelAdmin\Admin;
use Dskripchenko\LaravelAdmin\Testing\Concerns\ActsAsAdmin;
use Dskripchenko\LaravelAdminJobs\Status\FailedJobsStatusIndicator;
use Dskripchenko\LaravelAdminJobs\Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class FailedJobsStatusIndicatorTest extends TestCase
{
    use ActsAsAdmin;

    private const VIEW = 'admin.system.jobs.failed.view';

    private function failedJobs(int $count, int $hoursAgo = 0): void
    {
        for ($i = 0; $i < $count; $i++) {
            $uuid = (string) Str::uuid();
            DB::table('failed_jobs')->insert([
                'uuid' => $uuid,
                'connection' => 'database',
                'queue' => 'default',
                'payload' => json_encode(['uuid' => $uuid, 'displayName' => 'App\\Jobs\\SendInvoice'], JSON_THROW_ON_ERROR),
                'exception' => 'RuntimeException: SMTP is down',
                'failed_at' => now()->subHours($hoursAgo),
            ]);
        }
    }

    /** @return array{status: string, label: string, detail?: string, url?: string} */
    private function state(): array
    {
        return app(FailedJobsStatusIndicator::class)->state();
    }

    public function test_it_has_the_key_the_mascot_and_the_panel_know_it_by(): void
    {
        $this->assertSame('admin.jobs', (new FailedJobsStatusIndicator)->key());
    }

    public function test_it_is_registered_with_the_panel(): void
    {
        $this->assertContains(FailedJobsStatusIndicator::class, app(Admin::class)->getStatusIndicators());
    }

    public function test_it_is_ok_when_nothing_has_failed(): void
    {
        $this->actingAsAdmin(permissions: [self::VIEW]);

        $this->assertSame('ok', $this->state()['status']);
    }

    public function test_one_failure_in_the_window_is_a_warning_that_points_at_the_failed_jobs(): void
    {
        $this->actingAsAdmin(permissions: [self::VIEW]);
        $this->failedJobs(1);

        $state = $this->state();

        $this->assertSame('warning', $state['status']);
        $this->assertSame('Failed jobs: 1', $state['label']);
        $this->assertSame('In the last 24 h', $state['detail']);
        $this->assertSame('/r/system-failed-jobs', $state['url']);
    }

    public function test_ten_failures_are_an_error(): void
    {
        $this->actingAsAdmin(permissions: [self::VIEW]);
        $this->failedJobs(9);
        $this->assertSame('warning', $this->state()['status']);

        $this->failedJobs(1);

        $state = $this->state();
        $this->assertSame('error', $state['status']);
        $this->assertSame('Failed jobs: 10', $state['label']);
    }

    public function test_failures_older_than_the_window_do_not_count(): void
    {
        $this->actingAsAdmin(permissions: [self::VIEW]);
        $this->failedJobs(3, hoursAgo: 25);

        $this->assertSame('ok', $this->state()['status']);
    }

    public function test_the_window_and_the_thresholds_come_from_the_config(): void
    {
        $this->actingAsAdmin(permissions: [self::VIEW]);
        config([
            'admin-jobs.indicator.window_hours' => 48,
            'admin-jobs.indicator.warning' => 3,
            'admin-jobs.indicator.error' => 5,
        ]);
        $this->failedJobs(2, hoursAgo: 30);
        $this->assertSame('ok', $this->state()['status']);

        $this->failedJobs(1, hoursAgo: 30);
        $this->assertSame('warning', $this->state()['status']);

        $this->failedJobs(2, hoursAgo: 30);
        $this->assertSame('error', $this->state()['status']);
        $this->assertSame('In the last 48 h', $this->state()['detail']);
    }

    public function test_an_error_threshold_below_the_warning_one_never_beats_it(): void
    {
        $this->actingAsAdmin(permissions: [self::VIEW]);
        config(['admin-jobs.indicator.warning' => 4, 'admin-jobs.indicator.error' => 2]);
        $this->failedJobs(3);

        $this->assertSame('ok', $this->state()['status']);

        $this->failedJobs(1);
        $this->assertSame('error', $this->state()['status']);
    }

    public function test_a_person_without_the_permission_is_told_ok_and_nothing_else(): void
    {
        $this->actingAsAdmin(permissions: ['admin.system.jobs.batches.view']);
        $this->failedJobs(12);

        $this->assertSame(['status' => 'ok', 'label' => ''], $this->state());
    }

    public function test_a_guest_is_told_ok_and_nothing_else(): void
    {
        $this->failedJobs(12);

        $this->assertSame(['status' => 'ok', 'label' => ''], $this->state());
    }

    public function test_the_status_endpoint_carries_it_for_the_people_who_may_see_it(): void
    {
        $this->actingAsAdmin(permissions: [self::VIEW]);
        $this->failedJobs(2);

        $indicator = $this->indicatorFromTheEndpoint();

        $this->assertSame('warning', $indicator['status']);
        $this->assertSame('Failed jobs: 2', $indicator['label']);
        $this->assertSame('/r/system-failed-jobs', $indicator['url']);
    }

    public function test_the_status_endpoint_tells_the_others_ok(): void
    {
        $this->actingAsAdmin(permissions: ['admin.system.jobs.batches.view']);
        $this->failedJobs(2);

        $indicator = $this->indicatorFromTheEndpoint();

        $this->assertSame('ok', $indicator['status']);
        $this->assertSame('', $indicator['label']);
    }

    /** @return array<string, mixed> */
    private function indicatorFromTheEndpoint(): array
    {
        $payload = $this->getJson('/api/admin/system/status')->assertOk()->json('payload');

        foreach ($payload['indicators'] as $indicator) {
            if ($indicator['key'] === 'admin.jobs') {
                return $indicator;
            }
        }

        $this->fail('The status endpoint does not list admin.jobs.');
    }
}
