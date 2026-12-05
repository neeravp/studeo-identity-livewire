<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests\Support;

use Studeo\IdentityLivewire\IdentityLivewireServiceProvider;
use Studeo\IdentityLivewire\Livewire\ConfirmPassword;
use Studeo\IdentityLivewire\Livewire\Login;
use Studeo\IdentityLivewire\Livewire\Screen;
use Studeo\IdentityLivewire\Livewire\TwoFactorChallenge;

/**
 * The package provider with the real login, password confirmation and second-factor screens.
 */
final class ChallengeScreensServiceProvider extends IdentityLivewireServiceProvider
{
    /**
     * @return array<string, class-string<Screen>>
     */
    protected function screenComponents(): array
    {
        return ['login' => Login::class, 'password.confirm' => ConfirmPassword::class, 'two-factor.login' => TwoFactorChallenge::class];
    }
}
