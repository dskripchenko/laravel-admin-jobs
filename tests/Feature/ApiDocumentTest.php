<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelAdminJobs\Tests\Feature;

use Dskripchenko\LaravelAdmin\Http\AdminApi;
use Dskripchenko\LaravelAdmin\Testing\Concerns\ActsAsAdmin;
use Dskripchenko\LaravelAdminJobs\AdminJobsPlugin;
use Dskripchenko\LaravelAdminJobs\Tests\TestCase;
use Dskripchenko\LaravelApi\Services\Linter\LintIssue;
use Dskripchenko\LaravelApi\Services\Linter\OpenApiLinter;

/**
 * The retry, forget and cancel calls are controllers of the panel's API, so
 * the panel's sign-in guards them and its OpenAPI document lists them.
 */
final class ApiDocumentTest extends TestCase
{
    use ActsAsAdmin;

    /** @return array<string, mixed> */
    private function spec(): array
    {
        AdminApi::clearCache();

        return json_decode(json_encode(AdminApi::getOpenApiConfig('admin'), JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_the_plugin_hands_the_panel_two_controllers(): void
    {
        $controllers = (new AdminJobsPlugin)->apiControllers();

        $this->assertSame(['jobs_failed', 'jobs_batches'], array_keys($controllers));
        $this->assertSame(['retry', 'forget', 'retryBatch', 'forgetBatch'], array_keys($controllers['jobs_failed']['actions']));
        $this->assertSame(['cancel', 'retryFailed'], array_keys($controllers['jobs_batches']['actions']));
    }

    public function test_the_panel_serves_every_action_and_the_old_routes_are_gone(): void
    {
        AdminApi::clearCache();
        $controllers = AdminApi::getPreparedMethods()['controllers'];

        $this->assertArrayHasKey('jobs_failed', $controllers);
        $this->assertArrayHasKey('jobs_batches', $controllers);

        // Before 1.7.0 the pack mounted these on `system/jobs/...` by itself.
        $this->actingAsSuperAdmin();
        foreach (
            [
                '/api/admin/system/jobs/failed/retry', '/api/admin/system/jobs/failed/forget',
                '/api/admin/system/jobs/failed/retry-batch', '/api/admin/system/jobs/failed/forget-batch',
                '/api/admin/system/jobs/batches/cancel', '/api/admin/system/jobs/batches/retry-failed',
            ] as $old
        ) {
            $this->postJson($old, ['uuid' => 'x', 'uuids' => ['x'], 'id' => 'x'])->assertNotFound();
        }
    }

    public function test_the_document_lists_the_actions_behind_the_panel_session(): void
    {
        $paths = $this->spec()['paths'];

        foreach (
            [
                '/admin/jobs_failed/retry', '/admin/jobs_failed/forget', '/admin/jobs_failed/retryBatch',
                '/admin/jobs_failed/forgetBatch', '/admin/jobs_batches/cancel', '/admin/jobs_batches/retryFailed',
            ] as $path
        ) {
            $this->assertArrayHasKey($path, $paths);
            $this->assertSame([['AdminSession' => []]], $paths[$path]['post']['security']);
        }
    }

    public function test_the_document_says_what_each_action_takes(): void
    {
        $paths = $this->spec()['paths'];
        $body = fn (string $path): array => array_values($paths[$path]['post']['requestBody']['content'])[0]['schema'];

        $this->assertSame(['uuid'], array_keys($body('/admin/jobs_failed/retry')['properties']));
        $this->assertSame(['uuids'], array_keys($body('/admin/jobs_failed/retryBatch')['properties']));
        $this->assertSame(['id'], array_keys($body('/admin/jobs_batches/cancel')['properties']));
    }

    public function test_the_linter_finds_nothing_to_say(): void
    {
        AdminApi::clearCache();

        $issues = (new OpenApiLinter)->lintVersionList(['admin' => AdminApi::class]);

        $this->assertSame([], array_map(
            static fn (LintIssue $i): string => "{$i->severity} {$i->rule} {$i->where}: {$i->message}",
            $issues,
        ));
    }

    public function test_a_person_without_the_permission_is_refused(): void
    {
        $this->actingAsAdmin(permissions: ['admin.system.jobs.failed.view']);

        $this->postJson('/api/admin/jobs_failed/retry', ['uuid' => 'x'])->assertForbidden();
        $this->postJson('/api/admin/jobs_failed/forgetBatch', ['uuids' => ['x']])->assertForbidden();
        $this->postJson('/api/admin/jobs_batches/cancel', ['id' => 'x'])->assertForbidden();
    }

    public function test_a_retry_permission_does_not_open_the_forget_action(): void
    {
        $this->actingAsAdmin(permissions: ['admin.system.jobs.failed.retry']);

        $this->postJson('/api/admin/jobs_failed/retry', ['uuid' => 'x'])->assertOk();
        $this->postJson('/api/admin/jobs_failed/forget', ['uuid' => 'x'])->assertForbidden();
    }

    public function test_a_guest_is_not_let_in(): void
    {
        $this->postJson('/api/admin/jobs_failed/retry', ['uuid' => 'x'])->assertUnauthorized();
    }
}
