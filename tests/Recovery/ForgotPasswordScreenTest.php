<?php

declare(strict_types=1);

use Illuminate\Auth\GenericUser;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Studeo\IdentityLivewire\Tests\TestCase;

it('shows the form for a guest, in the layout, enhanced by the script, posting to the route of Fortify', function () {
    /** @var TestCase $this */
    $this->get('/forgot-password')
        ->assertOk()
        ->assertSee('<title>Forgot your password? · ', false)
        ->assertSee('id="forgot-form"', false)
        ->assertSee('method="POST"', false)
        ->assertSee('action="'.route('password.email').'"', false)
        ->assertSee('name="_token"', false)
        ->assertSee('data-identity-form', false)
        ->assertSee('data-identity-enhance', false)
        ->assertSee('name="email"', false)
        ->assertSee('type="email"', false)
        ->assertSee('autocomplete="email"', false)
        ->assertSee('autofocus', false);
});

it('has the places that the script fills: the status, the throttle line with its template and the error summary, hidden until needed', function () {
    /** @var TestCase $this */
    $html = $this->get('/forgot-password')->getContent();

    expect($html)->toMatch('/data-identity-outcome="sent"[^>]*hidden/s')
        ->and($html)->toContain('data-identity-outcome="throttled"')
        ->and($html)->toContain('data-identity-template="Too many requests. Try again in :seconds seconds."')
        ->and($html)->toContain('data-identity-outcome-text')
        ->and($html)->toMatch('/data-identity-error-summary[^>]*hidden/s')
        ->and($html)->toContain('data-identity-error-list');
});

it('shows the status of the session without the script, the same line that the script shows, and does not focus the field', function () {
    /** @var TestCase $this */
    $page = $this->withSession(['status' => 'passwords.sent'])->get('/forgot-password')->assertSee('Check your email')->assertDontSee('autofocus', false);

    expect($page->getContent())->not->toMatch('/data-identity-outcome="sent"[^>]*hidden/s');
});

it('lists the errors of a post without the script in the summary', function () {
    /** @var TestCase $this */
    $errors = (new ViewErrorBag)->put('default', new MessageBag(['email' => ['The email field must be a valid email address.']]));

    $this->withSession(['errors' => $errors])->get('/forgot-password')
        ->assertSee('The email field must be a valid email address.')
        ->assertDontSee('autofocus', false)
        ->assertDontSee('data-identity-error-summary hidden', false);
});

it('links back to the sign-in and lets a signed-in user away', function () {
    /** @var TestCase $this */
    $this->get('/forgot-password')->assertSee('href="'.route('login').'"', false)->assertSee('data-identity-footer', false);
    $this->actingAs(new GenericUser(['id' => 1]))->get('/forgot-password')->assertRedirect();
});
