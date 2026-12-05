<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests;

use Studeo\IdentityLivewire\Tests\Support\RegisterScreensServiceProvider;

/**
 * An application whose package provides the real register screen and the login screen that it links to.
 */
abstract class RegisterTestCase extends TestCase
{
    protected function frontendProvider(): string
    {
        return RegisterScreensServiceProvider::class;
    }
}
