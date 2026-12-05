<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests;

use Studeo\IdentityLivewire\Tests\Support\LoginScreensServiceProvider;

/**
 * An application whose package provides the real login screen and the screens that it links to.
 */
abstract class LoginTestCase extends TestCase
{
    protected function frontendProvider(): string
    {
        return LoginScreensServiceProvider::class;
    }
}
