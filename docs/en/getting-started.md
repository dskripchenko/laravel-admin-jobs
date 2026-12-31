---
title: Getting Started
locale: en
status: stable
---

# Getting Started

`dskripchenko/laravel-admin-jobs` is a sister-pack of `dskripchenko/laravel-admin`.
Install once — it auto-registers and surfaces in your admin.

## Install

```bash
composer require dskripchenko/laravel-admin-jobs
php artisan migrate
```

## Configure

```bash
php artisan vendor:publish --tag=admin-jobs-config
```

Edit `config/jobs.php`.


## What it adds

Three resources rendered as tables:

- **Failed jobs** `/admin/r/system-failed-jobs` — the `failed_jobs` table: the
  job, queue, exception class and message per row; the view shows the stack
  trace and the payload. Actions: retry / forget, one or the selected.
- **Batches** `/admin/r/system-job-batches` — the `job_batches` table with the
  progress and the state of each batch. Actions: cancel, retry the failed jobs.
- **Queue depth** dashboard — pending jobs per queue.
- **Top-bar indicator** `admin.jobs`: a dot when jobs have failed lately (see below).

Standard Laravel queue worker is required (`queue:work`).

## The top-bar indicator

A job that fails quietly is found only by somebody who thinks to look. So the
pack puts the failed jobs of the last day in the top bar of the panel: a warning
from one failed job, an error from ten. The panel hides the indicator while
nothing has failed. A click leads to the failed jobs. Retrying or forgetting a
job removes its row, so the indicator calms down once somebody has dealt with the
failures.

Only people who hold `admin.system.jobs.failed.view` see it. Everybody else is
told `ok`, and the pack does not even count the failed jobs for them.

```php
// config/admin-jobs.php
'indicator' => [
    'enabled' => true,     // false removes the indicator
    'window_hours' => 24,  // how far back a failure counts
    'warning' => 1,        // failed jobs in the window for a warning
    'error' => 10,         // failed jobs in the window for an error
],
```

The key `admin.jobs` is what frontend plugins hear in the `status:change` event of
the panel (core 1.85 or newer). With
[the mascot](https://github.com/dskripchenko/laravel-admin-mascot) installed, the
character wears a badge while the status is not `ok`, unless the administrator
switched that reaction off.

## A shortcut in the menu of the mascot

With `dskripchenko/laravel-admin-mascot` installed, the pack adds "Failed jobs"
to the menu that opens when a person clicks the mascot. Only people who hold
`admin.system.jobs.failed.view` see the item. The mascot is a suggestion in
`composer.json`, not a requirement: without it nothing changes. Set
`'mascot_menu' => false` in `config/admin-jobs.php` to keep the item out.

The item links to `/{admin.path}/r/system-failed-jobs`, so it follows the path
you gave the panel.
## See also

- [Usage](usage.md)
- [Glossary](https://github.com/dskripchenko/laravel-admin/blob/main/docs/en/glossary.md)
