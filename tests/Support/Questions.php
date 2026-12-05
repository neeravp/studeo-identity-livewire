<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests\Support;

/**
 * The questions of the install command, as the tests answer them.
 */
final class Questions
{
    public const string PUBLISH = 'Publish the configuration of this package? (config/identity-livewire.php, the key layout; the default layout works without it)';

    public const string NPM = 'Run `npm install` now? (installs the packages of package.json)';
}
