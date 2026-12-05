<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests\Support;

use Illuminate\Testing\PendingCommand;
use LogicException;
use Studeo\IdentityLivewire\Tests\TestCase;

/**
 * The install command as a test starts it. The helper of the framework answers a command or an exit code; a test that has expectations needs the command.
 */
final class InstallRun
{
    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function start(TestCase $test, array $parameters = []): PendingCommand
    {
        $command = $test->artisan('identity-livewire:install', $parameters);

        if (! $command instanceof PendingCommand) {
            throw new LogicException('The test did not get a pending command.');
        }

        return $command;
    }
}
