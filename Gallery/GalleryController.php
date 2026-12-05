<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Gallery;

use Illuminate\Contracts\View\View;
use Studeo\Identity\Screens;
use Studeo\IdentityLivewire\ScreenMap;

/**
 * The index of the screens of the contract (local and testing only): every key of `Screens` with its route name, its path, what it requires and
 * the screen that follows an action, and whether this package provides it. A screen that is provided links to the real screen at its real route.
 */
final class GalleryController
{
    public function __invoke(ScreenMap $map): View
    {
        $rows = [];

        foreach (Screens::all() as $key => $screen) {
            $rows[] = [
                'key' => $key,
                'name' => $screen['name'],
                'path' => $screen['path'],
                'requires' => implode(', ', $screen['requires']),
                'then' => implode(', ', array_map(fn (string $verb, string $target): string => "{$verb}={$target}", array_keys($screen['then']), $screen['then'])),
                'provided' => $map->provides($key),
                'link' => $map->provides($key) && ! str_contains($screen['path'], '{') ? url($screen['path']) : null,
            ];
        }

        return view('identity-livewire::gallery.index', ['rows' => $rows]);
    }
}
