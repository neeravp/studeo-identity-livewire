<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests\Support;

use Studeo\IdentityLivewire\IdentityLivewireServiceProvider;
use Studeo\IdentityLivewire\Livewire\Screen;
use Studeo\IdentityLivewire\Tests\Fixtures\FakeLogin;

/**
 * The package provider with the three screens that the restricted-account redirects of Identity name (the component is a fixture).
 */
final class RedirectScreensServiceProvider extends IdentityLivewireServiceProvider
{
    /**
     * @return array<string, class-string<Screen>>
     */
    protected function screenComponents(): array
    {
        return [
            'account.password.edit' => FakeLogin::class,
            'account.two-factor.show' => FakeLogin::class,
            'verification.notice' => FakeLogin::class,
        ];
    }
}
