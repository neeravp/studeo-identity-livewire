<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests;

/**
 * An application in which the host switched the route group `credentials` of Identity off.
 */
abstract class CredentialsOffTestCase extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('identity.routes.credentials', false);
    }
}
