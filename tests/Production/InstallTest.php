<?php

declare(strict_types=1);

use Studeo\IdentityLivewire\Tests\Support\InstallRun;
use Studeo\IdentityLivewire\Tests\TestCase;

it('does not run in production', function () {
    /** @var TestCase $this */
    InstallRun::start($this)
        ->expectsOutputToContain('identity-livewire:install does not run in the production environment.')
        ->assertFailed();
});
