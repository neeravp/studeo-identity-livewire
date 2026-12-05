<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests;

use Studeo\IdentityLivewire\Tests\Support\GuardsServiceProvider;

/**
 * An application whose package provides one sensitive screen and has a throttled route, so that real update requests can be judged.
 */
abstract class GuardsTestCase extends TestCase
{
    protected function frontendProvider(): string
    {
        return GuardsServiceProvider::class;
    }
}
