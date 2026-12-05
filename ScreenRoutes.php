<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire;

use Illuminate\Support\Facades\Route;
use Studeo\Identity\Screens;

/**
 * Registers the `web` route of each screen that the package provides, from the contract of Identity: the path, the name and the middleware
 * are those of `Screens`, never typed here. A screen without a component is not registered, and neither is a screen that is not available (the route
 * group or the Fortify feature that it needs is off): its address answers 404, like the routes of Fortify that its form would post to.
 */
final class ScreenRoutes
{
    public static function register(ScreenMap $map): void
    {
        if ($map->components() === []) {
            return;
        }

        Route::middleware('web')->group(function () use ($map): void {
            foreach ($map->components() as $key => $component) {
                if (! Screens::available($key)) {
                    continue;
                }

                Route::livewire(Screens::path($key), $component)
                    ->name(Screens::name($key))
                    ->middleware(Screens::middleware($key));
            }
        });
    }
}
