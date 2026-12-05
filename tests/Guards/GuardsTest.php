<?php

declare(strict_types=1);

use Illuminate\Auth\GenericUser;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Mechanisms\PersistentMiddleware\PersistentMiddleware;
use Studeo\IdentityLivewire\Tests\Support\UpdateRequests;
use Studeo\IdentityLivewire\Tests\TestCase;

beforeEach(fn () => RateLimiter::clear('guards'));

it('registers the throttle as persistent middleware and not the password confirmation', function () {
    $persistent = app(PersistentMiddleware::class)->getPersistentMiddleware();

    expect($persistent)->toContain(ThrottleRequests::class)
        ->and($persistent)->not->toContain(RequirePassword::class);
});

it('applies the throttle of the page route to its update requests, whatever the request asks for', function (string $accept) {
    /** @var TestCase $this */
    $page = $this->get('/throttled')->assertOk();                   // hit 1 of 2

    UpdateRequests::send($this, $page, 'increment', $accept)->assertOk();            // hit 2 of 2
    UpdateRequests::send($this, $page, 'increment', $accept)->assertStatus(429)->assertHeader('Retry-After');
})->with(['browser' => [UpdateRequests::BROWSER], 'json' => [UpdateRequests::JSON]]);

it('lets a confirmed user update a sensitive screen', function (string $accept) {
    /** @var TestCase $this */
    $this->actingAs(new GenericUser(['id' => 1]))->withSession(['auth.password_confirmed_at' => time()]);
    $page = $this->get('/identity/account/password')->assertOk();

    UpdateRequests::send($this, $page, 'increment', $accept)->assertOk()->assertSee('Count: 1', false);
})->with(['browser' => [UpdateRequests::BROWSER], 'json' => [UpdateRequests::JSON]]);

it('refuses an update of a sensitive screen when the confirmation is too old, whatever the request asks for', function (string $accept) {
    /** @var TestCase $this */
    $this->actingAs(new GenericUser(['id' => 1]))->withSession(['auth.password_confirmed_at' => time()]);
    $page = $this->get('/identity/account/password')->assertOk();

    $this->withSession(['auth.password_confirmed_at' => time() - 99999]);

    UpdateRequests::send($this, $page, 'increment', $accept)->assertStatus(423);
})->with(['browser' => [UpdateRequests::BROWSER], 'json' => [UpdateRequests::JSON]]);

it('refuses an update of a sensitive screen when the user never confirmed', function () {
    /** @var TestCase $this */
    $this->actingAs(new GenericUser(['id' => 1]))->withSession(['auth.password_confirmed_at' => time()]);
    $page = $this->get('/identity/account/password')->assertOk();

    $this->flushSession();

    UpdateRequests::send($this, $page)->assertStatus(423);
});

it('sends a user without a confirmation away from the first load of a sensitive screen', function () {
    /** @var TestCase $this */
    $this->actingAs(new GenericUser(['id' => 1]));

    $this->get('/identity/account/password')->assertRedirect(route('password.confirm'));
});
