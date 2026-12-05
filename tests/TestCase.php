<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests;

use Illuminate\Support\Facades\Vite;
use Laravel\Fortify\FortifyServiceProvider;
use Laravel\Passkeys\PasskeysServiceProvider;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Studeo\BladeUi\BladeUiServiceProvider;
use Studeo\Identity\IdentityServiceProvider;
use Studeo\IdentityLivewire\IdentityLivewireServiceProvider;
use Studeo\IdentityLivewire\Tests\Support\TestConfiguration;
use Studeo\Images\ImagesServiceProvider;

abstract class TestCase extends Orchestra
{
    private string $hotFile = '';

    /**
     * Vite is real, in its development mode: a hot file makes `@vite` print the addresses of the entries without a built manifest.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->hotFile = tempnam(sys_get_temp_dir(), 'identity-livewire-hot') ?: throw new \RuntimeException('No temporary file.');
        file_put_contents($this->hotFile, 'http://localhost:5173');
        Vite::useHotFile($this->hotFile);
    }

    protected function tearDown(): void
    {
        @unlink($this->hotFile);

        parent::tearDown();
    }

    /**
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            LivewireServiceProvider::class,
            FortifyServiceProvider::class,
            PasskeysServiceProvider::class,
            TestConfiguration::class,
            ImagesServiceProvider::class,
            IdentityServiceProvider::class,
            BladeUiServiceProvider::class,
            $this->frontendProvider(),
        ];
    }

    /**
     * @return class-string<IdentityLivewireServiceProvider>
     */
    protected function frontendProvider(): string
    {
        return IdentityLivewireServiceProvider::class;
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');
    }
}
