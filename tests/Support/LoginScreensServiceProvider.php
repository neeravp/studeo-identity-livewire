<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests\Support;

use Studeo\IdentityLivewire\IdentityLivewireServiceProvider;
use Studeo\IdentityLivewire\Livewire\Login;
use Studeo\IdentityLivewire\Livewire\Screen;
use Studeo\IdentityLivewire\Tests\Fixtures\FakeLogin;

/**
 * The package provider with the real login screen and, as fixtures, the two screens that the login links to.
 */
final class LoginScreensServiceProvider extends IdentityLivewireServiceProvider
{
    /**
     * @return array<string, class-string<Screen>>
     */
    protected function screenComponents(): array
    {
        return ['login' => Login::class, 'register' => FakeLogin::class, 'password.request' => FakeLogin::class];
    }
}
