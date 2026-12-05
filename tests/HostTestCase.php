<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests;

use Illuminate\Support\Facades\Process;
use Studeo\IdentityLivewire\Tests\Support\HostFiles;

/**
 * An application for the install command: the files of the host are removed before and after each test.
 */
abstract class HostTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        HostFiles::clean();

        // No test may start a real process: processes are recorded with no fake at all and strays are refused; a test that runs one fakes it.
        Process::fake([]);
        Process::preventStrayProcesses();
    }

    protected function tearDown(): void
    {
        HostFiles::clean();

        parent::tearDown();
    }
}
