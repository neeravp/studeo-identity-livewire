<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Studeo\IdentityLivewire\Livewire\Deletion;
use Studeo\IdentityLivewire\Livewire\Email;
use Studeo\IdentityLivewire\Livewire\Password;
use Studeo\IdentityLivewire\Livewire\Profile;
use Studeo\IdentityLivewire\Livewire\Sessions;
use Studeo\IdentityLivewire\Livewire\Throttled;
use Studeo\IdentityLivewire\Livewire\Username;
use Studeo\IdentityLivewire\Tests\Fixtures\FakeLimitedComponent;

function limitedFrom(string $address): void
{
    app()->instance('request', Request::create('/', 'GET', [], [], [], ['REMOTE_ADDR' => $address]));
}

beforeEach(function () {
    config()->set('identity.rate_limits.sensitive', ['attempts' => 2, 'decay_seconds' => 60]);
    RateLimiter::clear('identity-sensitive:127.0.0.1');
});

it('lets the attempts of the limiter through and does not run the method when the limiter refuses, with a danger toast that names the seconds', function () {
    $component = Livewire::test(FakeLimitedComponent::class)->call('run')->call('run');

    expect($component->get('ran'))->toBe(2);
    $component->assertNotDispatched('studeo:toast');

    $component->call('run');

    expect($component->get('ran'))->toBe(2);
    $component->assertDispatched('studeo:toast', fn (string $event, array $params): bool => $params['variant'] === 'danger'
        && $params['title'] === __('identity-livewire::account.throttled_title')
        && preg_match('/Try again in (?:[1-9]|[1-5][0-9]|60) seconds\./', $params['message']) === 1);
});

it('empties the properties that it names when it refuses, and only then', function () {
    $component = Livewire::test(FakeLimitedComponent::class)->call('run')->call('run');

    expect($component->get('secret'))->toBe('typed');

    $component->call('run');

    expect($component->get('secret'))->toBe('');
});

it('keeps what the user typed in every property that it does not name', function () {
    $component = Livewire::test(FakeLimitedComponent::class)->call('run')->call('run')->call('run');

    expect($component->get('secret'))->toBe('')
        ->and($component->get('kept'))->toBe('also typed');
});

it('keeps everything that the user typed when it names no property', function () {
    $component = Livewire::test(FakeLimitedComponent::class)->call('plain')->call('plain')->call('plain');

    expect($component->get('ran'))->toBe(2)
        ->and($component->get('secret'))->toBe('typed')
        ->and($component->get('kept'))->toBe('also typed');
});

it('does not refuse another address', function () {
    $component = Livewire::test(FakeLimitedComponent::class)->call('run')->call('run')->call('run');

    expect($component->get('ran'))->toBe(2);

    RateLimiter::clear('identity-sensitive:127.0.0.1');
    limitedFrom('10.3.0.9');

    $other = Livewire::test(FakeLimitedComponent::class)->call('run');

    expect($other->get('ran'))->toBe(1);
});

it('is on every method that changes something, with the limiter of the route that does the same', function (string $class, string $method, array $arguments) {
    $attributes = (new ReflectionMethod($class, $method))->getAttributes(Throttled::class);

    expect($attributes)->toHaveCount(1)
        ->and($attributes[0]->getArguments())->toBe($arguments);
})->with([
    'password' => [Password::class, 'save', ['password_change', 'clears' => ['current_password', 'password', 'password_confirmation']]],
    'profile' => [Profile::class, 'save', ['account_update']],
    'email' => [Email::class, 'save', ['account_update']],
    'username' => [Username::class, 'save', ['username_change']],
    'sessions' => [Sessions::class, 'signOutOthers', ['sensitive']],
    'deletion' => [Deletion::class, 'delete', ['sensitive', 'clears' => ['refusal']]],
]);

it('empties the same three passwords after a save as after a refusal', function () {
    $secrets = (new ReflectionClassConstant(Password::class, 'SECRETS'))->getValue();
    $clears = (new ReflectionMethod(Password::class, 'save'))->getAttributes(Throttled::class)[0]->getArguments()['clears'] ?? [];
    $properties = array_map(fn (ReflectionProperty $property): string => $property->getName(), (new ReflectionClass(Password::class))->getProperties(ReflectionProperty::IS_PUBLIC));

    expect($secrets)->toBe($properties)
        ->and($clears)->toBe($secrets);
});
