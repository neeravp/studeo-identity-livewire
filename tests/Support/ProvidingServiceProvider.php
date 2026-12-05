<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests\Support;

use Studeo\IdentityLivewire\IdentityLivewireServiceProvider;
use Studeo\IdentityLivewire\Livewire\Screen;
use Studeo\IdentityLivewire\Tests\Fixtures\FakeLogin;
use Studeo\IdentityLivewire\Tests\Fixtures\FakeUserShow;

/**
 * The package provider with two screens in its list: a guest screen and a screen of the administrator with a path parameter.
 */
final class ProvidingServiceProvider extends IdentityLivewireServiceProvider
{
    /**
     * @return array<string, class-string<Screen>>
     */
    protected function screenComponents(): array
    {
        return ['login' => FakeLogin::class, 'admin.users.show' => FakeUserShow::class];
    }
}
