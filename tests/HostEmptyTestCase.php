<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests;

use Studeo\IdentityLivewire\Tests\Support\EmptyScreensServiceProvider;

/**
 * An install application whose package provides no screen at all.
 */
abstract class HostEmptyTestCase extends HostTestCase
{
    protected function frontendProvider(): string
    {
        return EmptyScreensServiceProvider::class;
    }
}
