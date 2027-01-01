---
title: Usage
locale: en
status: stable
---

# Usage

Permissions:

- `admin.system.jobs.failed.view` — the failed jobs list and view
- `admin.system.jobs.failed.retry` — retry (one or the selected)
- `admin.system.jobs.failed.forget` — forget (one or the selected): delete the record without retrying
- `admin.system.jobs.batches.view` — the batches list and view
- `admin.system.jobs.batches.manage` — cancel a running batch, retry a batch's failed jobs

The actions call `queue:retry` / `queue:retry-batch` and `Bus::findBatch()->cancel()`:
a retried job goes back to its own connection and queue, so a worker has to
listen to that queue. The jobs are retried one by one: a job that cannot be
(its `SerializesModels` model has been deleted since it failed) is reported
with the reason and stays in the list, and the others still go back.

```php
$result = app(JobOperations::class)->retry($uuids);
$result->retried; // the uuids pushed back onto their queues
$result->failed;  // uuid => why it could not be
```

A batch's state follows Laravel's counters rather than `finished_at` alone:
a batch that allows failures and has run every job is "finished with
failures" while its failed jobs wait for a retry (Laravel stamps
`finished_at` only when the last job succeeds), and "finished" once they
have been retried successfully.

## API

The pack adds two controllers to the panel's API. They are behind the panel's
sign-in and appear in its OpenAPI document (`/api/doc`), each action checked
against its permission. Every call is a `POST` with a JSON body.

| Call | Body | Permission |
|---|---|---|
| `/api/admin/jobs_failed/retry` | `uuid` | `admin.system.jobs.failed.retry` |
| `/api/admin/jobs_failed/retryBatch` | `uuids` | `admin.system.jobs.failed.retry` |
| `/api/admin/jobs_failed/forget` | `uuid` | `admin.system.jobs.failed.forget` |
| `/api/admin/jobs_failed/forgetBatch` | `uuids` | `admin.system.jobs.failed.forget` |
| `/api/admin/jobs_batches/cancel` | `id` | `admin.system.jobs.batches.manage` |
| `/api/admin/jobs_batches/retryFailed` | `id` | `admin.system.jobs.batches.manage` |

Before 1.7.0 the same calls lived under `/api/admin/system/jobs/...`; those
URLs are gone.

Configure visible queues / connections:

```php
// config/admin-jobs.php
'connections' => ['redis', 'database'],
'queues' => ['default', 'high', 'low'],
```

