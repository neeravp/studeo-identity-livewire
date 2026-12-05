<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests\Support;

use Studeo\IdentityLivewire\IdentityLivewireServiceProvider;
use Studeo\IdentityLivewire\Livewire\Login;
use Studeo\IdentityLivewire\Livewire\Register;
use Studeo\IdentityLivewire\Livewire\Screen;

/**
 * The package provider with the real register screen and the real login screen that it links to.
 */
final class RegisterScreensServiceProvider extends IdentityLivewireServiceProvider
{
    /**
     * @return array<string, class-string<Screen>>
     */
    protected function screenComponents(): array
    {
        return ['login' => Login::class, 'register' => Register::class];
    }
}
