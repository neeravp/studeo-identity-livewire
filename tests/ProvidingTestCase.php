<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests;

use Studeo\IdentityLivewire\Tests\Support\ProvidingServiceProvider;

/**
 * An application whose package provides two screens (the real list is empty until the screen steps), so that the routes and the gallery can be judged.
 */
abstract class ProvidingTestCase extends TestCase
{
    protected function frontendProvider(): string
    {
        return ProvidingServiceProvider::class;
    }
}
