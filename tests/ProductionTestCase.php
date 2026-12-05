<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests;

abstract class ProductionTestCase extends TestCase
{
    protected function resolveApplicationConfiguration($app): void
    {
        parent::resolveApplicationConfiguration($app);

        $app['env'] = 'production';
    }
}
