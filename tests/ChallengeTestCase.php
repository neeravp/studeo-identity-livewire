<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests;

use Studeo\IdentityLivewire\Tests\Support\ChallengeScreensServiceProvider;

/**
 * An application whose package provides the real login, password confirmation and second-factor screens.
 */
abstract class ChallengeTestCase extends TestCase
{
    protected function frontendProvider(): string
    {
        return ChallengeScreensServiceProvider::class;
    }
}
