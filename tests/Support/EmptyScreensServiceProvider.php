<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests\Support;

use Studeo\IdentityLivewire\IdentityLivewireServiceProvider;
use Studeo\IdentityLivewire\Livewire\Screen;

/**
 * The package provider with an empty list of screens: a package that provides nothing.
 */
final class EmptyScreensServiceProvider extends IdentityLivewireServiceProvider
{
    /**
     * @return array<string, class-string<Screen>>
     */
    protected function screenComponents(): array
    {
        return [];
    }
}
