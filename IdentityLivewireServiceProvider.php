<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Studeo\Identity\Identity;
use Studeo\IdentityLivewire\Console\InstallCommand;
use Studeo\IdentityLivewire\Http\Exceptions\RenderSuspension;
use Studeo\IdentityLivewire\Livewire\Screen;
use Studeo\IdentityLivewire\Livewire\UpdateOrigin;

class IdentityLivewireServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/config/identity-livewire.php', 'identity-livewire');

        $this->app->singleton(ScreenMap::class, fn (): ScreenMap => new ScreenMap($this->screenComponents()));
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/resources/views', 'identity-livewire');
        $this->loadTranslationsFrom(__DIR__.'/resources/lang', 'identity-livewire');

        $this->publishes([__DIR__.'/config/identity-livewire.php' => config_path('identity-livewire.php')], 'identity-livewire-config');

        // The throttle of a page applies to its update requests too. The password confirmation is NOT registered here: it does not stop a request
        // that asks for JSON, so a sensitive screen guards itself (the trait RequiresPasswordConfirmation).
        Livewire::addPersistentMiddleware([ThrottleRequests::class]);

        // A restricted account is judged by the page that an update came from, so that the screen it is sent to can work (UpdateOrigin).
        Identity::resolveRestrictedRouteUsing((new UpdateOrigin)(...));

        // A user who is suspended while signed in is shown a page of the package instead of the plain 403 (the host's own renderer, registered before, wins).
        $handler = $this->app->make(ExceptionHandler::class);

        if ($handler instanceof Handler) {
            $handler->renderable((new RenderSuspension)(...));
        }

        ScreenRoutes::register($this->app->make(ScreenMap::class));

        if ($this->app->runningInConsole()) {
            $this->commands([InstallCommand::class]);
        }

        if ($this->app->environment(['local', 'testing'])) {
            $this->loadRoutesFrom(__DIR__.'/routes/gallery.php');
        }
    }

    /**
     * The component of each screen that this package provides, by the key of the screen in `Studeo\Identity\Screens`.
     *
     * @return array<string, class-string<Screen>>
     */
    protected function screenComponents(): array
    {
        return ScreenComponents::all();
    }
}
