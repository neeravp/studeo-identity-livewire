<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests\Support;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Studeo\IdentityLivewire\IdentityLivewireServiceProvider;
use Studeo\IdentityLivewire\Livewire\Screen;
use Studeo\IdentityLivewire\Tests\Fixtures\FakeSensitive;
use Studeo\IdentityLivewire\Tests\Fixtures\FakeThrottled;

/**
 * The package provider with one sensitive screen, a route that carries a throttle, and the two routes that the middleware sends a user to.
 */
final class GuardsServiceProvider extends IdentityLivewireServiceProvider
{
    /**
     * @return array<string, class-string<Screen>>
     */
    protected function screenComponents(): array
    {
        return ['account.password.edit' => FakeSensitive::class];
    }

    public function boot(): void
    {
        parent::boot();

        RateLimiter::for('guards', fn (): Limit => Limit::perMinute(2)->by('guards'));

        Route::middleware('web')->group(function (): void {
            Route::livewire('/throttled', FakeThrottled::class)->middleware('throttle:guards')->name('guards.throttled');
            Route::get('/stub-login', fn (): string => 'login')->name('login');
            Route::get('/stub-confirm', fn (): string => 'confirm')->name('password.confirm');
        });
    }
}
