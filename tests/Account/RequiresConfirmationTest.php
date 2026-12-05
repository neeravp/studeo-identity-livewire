<?php

declare(strict_types=1);

use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Studeo\IdentityLivewire\Livewire\Concerns\RequiresPasswordConfirmation;
use Studeo\IdentityLivewire\Tests\Fixtures\FakeConfirmed;
use Studeo\IdentityLivewire\Tests\Fixtures\FakeSensitive;

beforeEach(function () {
    config()->set('identity.confirmation_timeout', 900);
    config()->set('identity.rate_limits.sensitive', ['attempts' => 5, 'decay_seconds' => 60]);
    RateLimiter::clear('identity-sensitive:127.0.0.1');
});

it('stops a method that carries the attribute with 423 when the confirmation has run out, and does not run it', function () {
    FakeConfirmed::$runs = 0;

    Livewire::test(FakeConfirmed::class)->call('change')->assertStatus(423);

    expect(FakeConfirmed::$runs)->toBe(0);
});

it('stops a method that carries the attribute when the confirmation is older than the timeout', function () {
    session(['auth.password_confirmed_at' => time() - 901]);

    Livewire::test(FakeConfirmed::class)->call('change')->assertStatus(423);
});

it('runs a method that carries the attribute while the confirmation is fresh', function () {
    session(['auth.password_confirmed_at' => time()]);

    $component = Livewire::test(FakeConfirmed::class)->call('change');

    $component->assertOk();

    expect($component->get('changed'))->toBe(1);
});

it('lets a method without the attribute run with no confirmation: a read needs none', function () {
    $component = Livewire::test(FakeConfirmed::class)->call('read');

    $component->assertOk();

    expect($component->get('read'))->toBe(1);
});

it('asks for the confirmation before the limiter takes an attempt, so that a retry after the dialog costs one attempt and not two', function () {
    Livewire::test(FakeConfirmed::class)->call('change')->assertStatus(423);

    expect(RateLimiter::attempts('identity-sensitive:127.0.0.1'))->toBe(0);
});

it('is the check of the trait for a whole screen, written once', function () {
    session(['auth.password_confirmed_at' => time() - 901]);

    Livewire::test(FakeSensitive::class)->call('increment')->assertStatus(423);

    expect(class_uses_recursive(FakeSensitive::class))->toContain(RequiresPasswordConfirmation::class);
});
