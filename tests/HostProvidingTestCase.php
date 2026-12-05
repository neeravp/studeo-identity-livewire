<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests;

use Studeo\IdentityLivewire\Tests\Support\RedirectScreensServiceProvider;

/**
 * An install application whose package provides the three screens that the restricted-account redirects name.
 */
abstract class HostProvidingTestCase extends HostTestCase
{
    protected function frontendProvider(): string
    {
        return RedirectScreensServiceProvider::class;
    }
}
