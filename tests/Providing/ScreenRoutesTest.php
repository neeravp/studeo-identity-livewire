<?php

declare(strict_types=1);

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Studeo\Identity\Screens;
use Studeo\IdentityLivewire\ScreenMap;
use Studeo\IdentityLivewire\Tests\Fixtures\FakeLogin;
use Studeo\IdentityLivewire\Tests\TestCase;

/**
 * @return list<string>
 */
function provided(): array
{
    return ['login', 'admin.users.show'];
}

function routeOf(string $key): Route
{
    return Router::getRoutes()->getByName(Screens::name($key)) ?? throw new RuntimeException("No route for [{$key}].");
}

it('registers every provided screen with the name and the path of the contract', function (string $key) {
    $route = routeOf($key);

    expect($route->getName())->toBe(Screens::name($key))
        ->and('/'.ltrim($route->uri(), '/'))->toBe(Screens::path($key));
})->with(provided());

it('registers every provided screen with the middleware of the contract', function (string $key) {
    $middleware = routeOf($key)->gatherMiddleware();

    foreach (Screens::middleware($key) as $expected) {
        expect($middleware)->toContain($expected);
    }
})->with(provided());

it('puts every provided screen in the web group', function (string $key) {
    expect(routeOf($key)->gatherMiddleware())->toContain('web');
})->with(provided());

it('does not register a screen that has no component', function () {
    $provided = array_map(fn (string $key): string => Screens::name($key), provided());

    foreach (Screens::all() as $key => $screen) {
        if (! in_array($key, provided(), true)) {
            expect(Router::getRoutes()->getByName($screen['name']))->toBeNull();
        }
    }

    expect($provided)->each->not->toBeEmpty();
});

it('serves a guest screen through its component in the configured layout', function () {
    /** @var TestCase $this */
    $this->get('/login')->assertOk()->assertSee('fake login')->assertSee('data-studeo-toast-region', false);
});

it('refuses a key that the contract does not know', function () {
    new ScreenMap(['no.such.screen' => FakeLogin::class]);
})->throws(InvalidArgumentException::class, 'Unknown screen [no.such.screen].');
