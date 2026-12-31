<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelAdminJobs\Tests\Feature;

use Dskripchenko\LaravelAdminJobs\Support\MascotShortcut;
use Dskripchenko\LaravelAdminJobs\Tests\TestCase;
use Dskripchenko\LaravelAdminMascot\Facades\Mascot;

/** Without the mascot, which is how most installations of the pack look. */
final class MascotShortcutAbsentTest extends TestCase
{
    public function test_the_pack_boots_and_registers_nothing_when_the_mascot_is_not_installed(): void
    {
        if (class_exists(Mascot::class)) {
            $this->markTestSkipped('The mascot is installed here, so "without the mascot" cannot be shown.');
        }

        MascotShortcut::register();

        $this->assertFalse(class_exists(Mascot::class));
    }
}
