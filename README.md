# dskripchenko/laravel-admin-jobs

> 🌐 **English** · [Русский](docs/ru/README.md) · [Deutsch](docs/de/README.md) · [中文](docs/zh/README.md)

Viewer for Laravel queues: failed jobs, batches, queue depth. Lightweight, no dashboard server.

A sister-pack for [`dskripchenko/laravel-admin`](https://github.com/dskripchenko/laravel-admin).

[![Packagist](https://img.shields.io/packagist/v/dskripchenko/laravel-admin-jobs)](https://packagist.org/packages/dskripchenko/laravel-admin-jobs)
[![License](https://img.shields.io/packagist/l/dskripchenko/laravel-admin-jobs)](LICENSE)

## Install

```bash
composer require dskripchenko/laravel-admin-jobs
php artisan migrate
```

The plugin auto-registers via Laravel package discovery. To publish the
config:

```bash
php artisan vendor:publish --tag=admin-jobs-config
```

## Глубина очереди на дашборде

Два списка — упавшие задачи и батчи — описывают прошлое. Число, на которое
смотрят каждый день, другое: сколько ждёт прямо сейчас. Виджет
`QueueDepthWidget` показывает его рядом с количеством упавших.

```php
use Dskripchenko\LaravelAdminJobs\Widgets\QueueDepthWidget;

(new QueueDepthWidget)
    ->title('Очереди')->size(4)
    ->queues(['default', 'render', 'notify']);
```

Имена очередей — ваши: пакет не может знать, что документы идут в `render`, а
письма в `notify`. Драйвер, который посчитать нельзя (`sync`, `null`), не
показывается вовсе — ноль читался бы как «очередь пуста», а правда в том, что
очереди здесь нет.

## Индикатор в верхней панели

Упавшую задачу, которую никто не заметил, находят позже всех. Поэтому пакет
показывает в верхней панели упавшие задачи за сутки: предупреждение от одной,
ошибка от десяти. Пока ничего не упало, панель индикатор прячет. Клик ведёт к
списку упавших задач. Повтор или удаление задачи убирает её строку, так что
индикатор успокаивается, когда сбои разобрали.

Его видят только люди с правом `admin.system.jobs.failed.view`. Остальным
пакет отвечает `ok` и даже не считает для них упавшие задачи.

```php
// config/admin-jobs.php
'indicator' => [
    'enabled' => true,     // false убирает индикатор
    'window_hours' => 24,  // за сколько последних часов считать сбои
    'warning' => 1,        // сколько упавших задач за окно дают предупреждение
    'error' => 10,         // сколько упавших задач за окно дают ошибку
],
```

Ключ `admin.jobs` слышат фронтенд-плагины в событии `status:change` (ядро 1.85
и новее). Если установлен маскот (`dskripchenko/laravel-admin-mascot`), на
персонаже виден значок, пока статус не `ok`, если администратор не выключил эту
реакцию.

## Пункт в меню маскота

Если установлен `dskripchenko/laravel-admin-mascot`, пакет добавляет «Упавшие
задачи» в меню, которое открывается по клику на маскота. Пункт видят люди с
правом `admin.system.jobs.failed.view`. Маскот указан в `composer.json` как
предложение (`suggest`), а не как требование: без него ничего не меняется.
`'mascot_menu' => false` в `config/admin-jobs.php` убирает пункт.

Пункт ведёт на `/{admin.path}/r/system-failed-jobs`, то есть следует пути,
который вы задали панели.

## Documentation
- [Getting started](docs/en/getting-started.md)
- [Usage](docs/en/usage.md)

## License

[MIT](LICENSE) © Denis Skripchenko
