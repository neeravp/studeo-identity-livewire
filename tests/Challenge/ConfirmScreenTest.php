<?php

declare(strict_types=1);

use Illuminate\Auth\GenericUser;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Studeo\IdentityLivewire\Tests\ChallengeTestCase;

function signedIn(ChallengeTestCase $test): ChallengeTestCase
{
    return $test->actingAs(new GenericUser(['id' => 1]));
}

it('sends a guest to the sign-in', function () {
    /** @var ChallengeTestCase $this */
    $this->get('/user/confirm-password')->assertRedirect(route('login'));
});

it('shows the form to a signed-in user, in the layout, with the title of the screen', function () {
    /** @var ChallengeTestCase $this */
    signedIn($this)->get('/user/confirm-password')
        ->assertOk()
        ->assertSee('<title>Confirm your password · ', false)
        ->assertSee('<h1', false)
        ->assertSee('id="confirm-form"', false)
        ->assertSee('action="'.route('password.confirm.store').'"', false)
        ->assertSee('name="_token"', false)
        ->assertSee('name="password"', false)
        ->assertSee('autocomplete="current-password"', false)
        ->assertSee('data-identity-form', false)
        ->assertSee('data-identity-enhance', false);
});

it('names the page that the script goes to after the confirmation, from the intended address of the session', function () {
    /** @var ChallengeTestCase $this */
    signedIn($this)->withSession(['url.intended' => 'http://localhost/identity/account/password'])->get('/user/confirm-password')
        ->assertSee('data-identity-go="http://localhost/identity/account/password"', false);
});

it('names the home of Fortify when nothing is intended', function () {
    /** @var ChallengeTestCase $this */
    config(['fortify.home' => '/home']);

    signedIn($this)->get('/user/confirm-password')->assertSee('data-identity-go="'.url('/home').'"', false);
});

it('shows the error of the session in a summary that the script can fill', function () {
    /** @var ChallengeTestCase $this */
    $errors = (new ViewErrorBag)->put('default', new MessageBag(['password' => ['The provided password was incorrect.']]));

    signedIn($this)->withSession(['errors' => $errors])->get('/user/confirm-password')
        ->assertSee('data-identity-error-summary', false)
        ->assertSee('The provided password was incorrect.')
        ->assertSee('data-identity-error-list', false);
});

it('offers the passkey as a quiet second way, hidden until the script knows that the browser can use it', function () {
    /** @var ChallengeTestCase $this */
    signedIn($this)->get('/user/confirm-password')
        ->assertSee('data-identity-passkey="confirm"', false)
        ->assertSee('data-identity-passkey-options="'.route('passkey.confirm-options', absolute: false).'"', false)
        ->assertSee('data-identity-passkey-submit="'.route('passkey.confirm', absolute: false).'"', false)
        ->assertSee('Use a passkey');
});

it('does not offer the passkey when the feature is off', function () {
    /** @var ChallengeTestCase $this */
    config(['fortify.features' => array_values(array_diff((array) config('fortify.features'), ['passkeys']))]);

    signedIn($this)->get('/user/confirm-password')->assertOk()->assertDontSee('data-identity-passkey', false);
});
