<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests;

/**
 * An application in which the host switched three features of Fortify off: registration, the reset of a password and the verification of an address.
 */
abstract class FeaturesOffTestCase extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('fortify.features', ['update-profile-information', 'update-passwords', 'two-factor-authentication', 'passkeys']);
    }
}
