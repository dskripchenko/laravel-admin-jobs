<?php

declare(strict_types=1);

/*
 * Stand-ins for the two classes of dskripchenko/laravel-admin-mascot that the
 * pack touches, so that its shortcut can be tested without the mascot as a
 * dependency. Loaded only by tests that run in a process of their own: once
 * these classes exist, "without the mascot" can no longer be shown.
 */

namespace Dskripchenko\LaravelAdminMascot\Menu {
    final class MascotItem
    {
        public ?string $url = null;

        public bool $newTab = false;

        /** @var list<string>|string|null */
        public array|string|null $permission = null;

        public int $order = 0;

        /** @param  string|array<string, string>  $label */
        private function __construct(public readonly string $id, public readonly string|array $label) {}

        /** @param  string|array<string, string>  $label */
        public static function make(string $id, string|array $label): self
        {
            return new self($id, $label);
        }

        public function url(string $url, bool $newTab = false): self
        {
            // The real item refuses a protocol-relative address.
            if (str_starts_with($url, '//')) {
                throw new \InvalidArgumentException('The url of the mascot menu item must be an absolute path.');
            }

            $this->url = $url;
            $this->newTab = $newTab;

            return $this;
        }

        /** @param  list<string>|string|null  $permissions */
        public function permission(array|string|null $permissions): self
        {
            $this->permission = $permissions;

            return $this;
        }

        public function order(int $order): self
        {
            $this->order = $order;

            return $this;
        }
    }
}

namespace Dskripchenko\LaravelAdminMascot\Facades {
    use Dskripchenko\LaravelAdminMascot\Menu\MascotItem;

    final class Mascot
    {
        /** @var list<MascotItem> */
        public static array $items = [];

        public static function menu(): object
        {
            return new class
            {
                public function add(MascotItem ...$items): static
                {
                    foreach ($items as $item) {
                        Mascot::$items[] = $item;
                    }

                    return $this;
                }
            };
        }
    }
}
