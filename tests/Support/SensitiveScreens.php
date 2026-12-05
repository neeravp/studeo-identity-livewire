<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests\Support;

use Studeo\Identity\Screens;
use Studeo\IdentityLivewire\Livewire\Concerns\RequiresPasswordConfirmation;
use Studeo\IdentityLivewire\ScreenMap;

/**
 * The route-walking rule for the password confirmation: every provided screen that the contract protects with `confirm` must carry the guard of
 * the component. (The route middleware of the screen is the contract's own and is judged by the route tests.)
 */
final class SensitiveScreens
{
    /**
     * The keys of the provided sensitive screens whose component does not use the guard.
     *
     * @return list<string>
     */
    public static function withoutGuard(ScreenMap $map): array
    {
        $missing = [];

        foreach ($map->components() as $key => $component) {
            if (! in_array('confirm', Screens::all()[$key]['requires'], true)) {
                continue;
            }

            if (! in_array(RequiresPasswordConfirmation::class, class_uses_recursive($component), true)) {
                $missing[] = $key;
            }
        }

        return $missing;
    }
}
