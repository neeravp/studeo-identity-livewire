<?php

declare(strict_types=1);

use Illuminate\Auth\GenericUser;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Studeo\IdentityLivewire\Tests\TestCase;

it('shows the form for a guest, in the layout, with the title of the screen', function () {
    /** @var TestCase $this */
    $this->get('/login')
        ->assertOk()
        ->assertSee('<title>Sign in · ', false)
        ->assertSee('<h1', false)
        ->assertSee('Welcome back. Enter your details to continue.')
        ->assertSee('id="login-form"', false)
        ->assertSee('method="POST"', false)
        ->assertSee('action="'.route('login.store').'"', false)
        ->assertSee('name="_token"', false);
});

it('names the field after the username of Fortify and gives the fields what password managers look for', function () {
    /** @var TestCase $this */
    config(['fortify.username' => 'login_identifier']);

    $this->get('/login')
        ->assertSee('name="login_identifier"', false)
        ->assertSee('autocomplete="username webauthn"', false)
        ->assertSee('autocapitalize="none"', false)
        ->assertSee('type="password"', false)
        ->assertSee('autocomplete="current-password"', false)
        ->assertSee('name="remember"', false)
        ->assertSee('Remember me');
});

it('keeps what the user typed after a failed sign-in', function () {
    /** @var TestCase $this */
    $this->withSession(['_old_input' => ['login_identifier' => 'alex@example.test']])->get('/login')->assertSee('value="alex@example.test"', false);
});

it('shows the error of the session in a summary and does not focus the first field by itself', function () {
    /** @var TestCase $this */
    $errors = (new ViewErrorBag)->put('default', new MessageBag(['login_identifier' => ['These credentials do not match our records.']]));

    $this->withSession(['errors' => $errors])->get('/login')
        ->assertSee('data-identity-error-summary', false)
        ->assertSee('We could not sign you in')
        ->assertSee('These credentials do not match our records.')
        ->assertDontSee('autofocus', false);
});

it('focuses the first field when there is no error', function () {
    /** @var TestCase $this */
    $this->get('/login')->assertSee('autofocus', false)->assertDontSee('data-identity-error-summary', false);
});

it('shows the status of the session', function () {
    /** @var TestCase $this */
    $this->withSession(['status' => 'Your password has been reset.'])->get('/login')
        ->assertSee('data-identity-status', false)
        ->assertSee('Your password has been reset.');
});

it('links to the screens that the package provides', function () {
    /** @var TestCase $this */
    $this->get('/login')
        ->assertSee('href="'.route('password.request').'"', false)
        ->assertSee('Forgot your password?')
        ->assertSee('href="'.route('register').'"', false)
        ->assertSee('Create an account')
        ->assertSee('data-identity-footer', false);
});

it('lets a signed-in user away from the sign-in', function () {
    /** @var TestCase $this */
    $this->actingAs(new GenericUser(['id' => 1]))->get('/login')->assertRedirect();
});

it('loads the script of the form behaviour through the host and works without it', function () {
    /** @var TestCase $this */
    $this->get('/login')->assertSee('data-identity-form', false)->assertDontSee('x-data="identity', false);
});

it('lets the identifier field offer the saved passkeys of the browser, beside the username', function () {
    /** @var TestCase $this */
    $this->get('/login')->assertSee('autocomplete="username webauthn"', false);
});

it('offers the passkey as a quiet second way, hidden until the script knows that the browser can use it, and reads the box of remember me', function () {
    /** @var TestCase $this */
    $this->get('/login')
        ->assertSee('data-identity-passkey="login"', false)
        ->assertSee('data-identity-passkey-options="'.route('passkey.login-options', absolute: false).'"', false)
        ->assertSee('data-identity-passkey-submit="'.route('passkey.login', absolute: false).'"', false)
        ->assertSee('data-identity-passkey-remember="remember"', false)
        ->assertSee('Use a passkey');
});

it('keeps the plain username and offers no passkey when the feature is off', function () {
    /** @var TestCase $this */
    config(['fortify.features' => array_values(array_diff((array) config('fortify.features'), ['passkeys']))]);

    $this->get('/login')->assertOk()->assertSee('autocomplete="username"', false)->assertDontSee('data-identity-passkey', false)->assertDontSee('webauthn', false);
});
