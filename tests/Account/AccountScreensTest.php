<?php

declare(strict_types=1);

use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ViewErrorBag;
use Studeo\Identity\Screens;
use Studeo\IdentityLivewire\Livewire\Concerns\ChecksPasswords;
use Studeo\IdentityLivewire\Livewire\Concerns\RequiresPasswordConfirmation;
use Studeo\IdentityLivewire\Livewire\Deletion;
use Studeo\IdentityLivewire\Livewire\Password;
use Studeo\IdentityLivewire\Livewire\Sessions;
use Studeo\IdentityLivewire\ScreenComponents;
use Studeo\IdentityLivewire\Tests\TestCase;

it('provides the password, sessions and deletion screens behind the sign-in', function (string $key) {
    /** @var TestCase $this */
    expect(ScreenComponents::all())->toHaveKey($key);

    $this->get(Screens::path($key))->assertRedirect(route('login'));
})->with(['account.password.edit', 'account.sessions.index', 'account.deletion.show']);

it('puts the password and the deletion behind the confirmation, on the route and on every update', function (string $key, string $class) {
    $middleware = Route::getRoutes()->getByName(Screens::name($key))?->gatherMiddleware() ?? [];

    expect(Screens::all()[$key]['requires'])->toContain('confirm')
        ->and(array_diff(Screens::middleware($key), $middleware))->toBe([])
        ->and(class_uses_recursive($class))->toContain(RequiresPasswordConfirmation::class);
})->with([
    'password' => ['account.password.edit', Password::class],
    'deletion' => ['account.deletion.show', Deletion::class],
]);

it('does not put the list of the sessions behind the confirmation', function () {
    expect(Screens::all()['account.sessions.index']['requires'])->not->toContain('confirm')
        ->and(class_uses_recursive(Sessions::class))->not->toContain(RequiresPasswordConfirmation::class);
});

it('gives the password screen the live checklist of Identity and keeps the three passwords in properties that save() empties', function () {
    $properties = array_map(fn (ReflectionProperty $property): string => $property->getName(), (new ReflectionClass(Password::class))->getProperties(ReflectionProperty::IS_PUBLIC));

    expect(class_uses_recursive(Password::class))->toContain(ChecksPasswords::class)
        ->and($properties)->toBe(['current_password', 'password', 'password_confirmation']);
});

it('says that the other devices are signed out only because the web group ends their sessions when the password changes', function () {
    expect(Route::getMiddlewareGroups()['web'])->toContain(AuthenticateSession::class);
});

it('binds the inputs of the password fields to the component only when it is asked to, so that the register screen keeps its plain form', function () {
    $requirements = [['rule' => 'length', 'min' => 8]];

    view()->share('errors', new ViewErrorBag);

    $plain = Blade::render('<x-identity-livewire::password-fields prefix="register" :requirements="$requirements" />', ['requirements' => $requirements]);
    $bound = Blade::render('<x-identity-livewire::password-fields prefix="password" :requirements="$requirements" model />', ['requirements' => $requirements]);

    expect($plain)->toContain('name="password"')
        ->and($plain)->toContain('name="password_confirmation"')
        ->and($plain)->not->toContain('wire:model')
        ->and($bound)->toContain('wire:model="password"')
        ->and($bound)->toContain('wire:model="password_confirmation"');
});
