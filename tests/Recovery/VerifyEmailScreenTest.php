<?php

declare(strict_types=1);

use Illuminate\Auth\GenericUser;
use Studeo\IdentityLivewire\Tests\TestCase;

it('sends a guest to the sign-in', function () {
    /** @var TestCase $this */
    $this->get('/email/verify')->assertRedirect();
});

it('shows a signed-in user the address that the link went to and the resend, enhanced by the script', function () {
    /** @var TestCase $this */
    $this->actingAs(new GenericUser(['id' => 1, 'email' => 'alex@example.test']))->get('/email/verify')
        ->assertOk()
        ->assertSee('<title>Verify your email address · ', false)
        ->assertSee('alex@example.test')
        ->assertSee('id="verify-form"', false)
        ->assertSee('action="'.route('verification.send').'"', false)
        ->assertSee('name="_token"', false)
        ->assertSee('data-identity-enhance', false)
        ->assertSee('data-identity-outcome="sent"', false)
        ->assertSee('data-identity-outcome="throttled"', false);
});

it('offers a plain post to sign out, and shows the status line of a post without the script', function () {
    /** @var TestCase $this */
    $page = $this->actingAs(new GenericUser(['id' => 1, 'email' => 'alex@example.test']))->withSession(['status' => 'verification-link-sent'])->get('/email/verify')
        ->assertSee('id="sign-out-form"', false)
        ->assertSee('action="'.route('logout').'"', false)
        ->assertSee('Link sent');

    expect($page->getContent())->not->toMatch('/data-identity-outcome="sent"[^>]*hidden/s');
});

it('escapes the address', function () {
    /** @var TestCase $this */
    $this->actingAs(new GenericUser(['id' => 1, 'email' => '<b>x</b>@example.test']))->get('/email/verify')->assertDontSee('<b>x</b>', false);
});
