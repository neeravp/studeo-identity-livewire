<?php

declare(strict_types=1);

use Livewire\Attributes\On;
use Studeo\Identity\Screens;
use Studeo\IdentityLivewire\Livewire\Concerns\RequiresPasswordConfirmation;
use Studeo\IdentityLivewire\Livewire\Passkeys;
use Studeo\IdentityLivewire\Livewire\Throttled;
use Studeo\IdentityLivewire\ScreenComponents;
use Studeo\IdentityLivewire\Tests\TestCase;

it('provides the passkeys screen behind the sign-in', function () {
    /** @var TestCase $this */
    expect(ScreenComponents::all())->toHaveKey('account.passkeys.index');

    $this->get(Screens::path('account.passkeys.index'))->assertRedirect(route('login'));
});

it('puts the passkeys screen behind the confirmation, on the route and on every update', function () {
    expect(Screens::all()['account.passkeys.index']['requires'])->toContain('confirm')
        ->and(class_uses_recursive(Passkeys::class))->toContain(RequiresPasswordConfirmation::class);
});

it('keeps only the typed name in a property: the list is read at every render', function () {
    $properties = array_map(fn (ReflectionProperty $property): string => $property->getName(), (new ReflectionClass(Passkeys::class))->getProperties(ReflectionProperty::IS_PUBLIC));

    expect($properties)->toBe(['name']);
});

it('takes an attempt of the sensitive limiter when a passkey is removed', function () {
    $attributes = (new ReflectionMethod(Passkeys::class, 'remove'))->getAttributes(Throttled::class);

    expect($attributes)->toHaveCount(1)
        ->and($attributes[0]->getArguments())->toBe(['sensitive']);
});

it('answers the event that the script sends when a passkey was added', function () {
    $listens = (new ReflectionMethod(Passkeys::class, 'added'))->getAttributes(On::class);

    expect($listens)->toHaveCount(1)
        ->and($listens[0]->getArguments())->toBe(['identity-passkey-added']);
});
