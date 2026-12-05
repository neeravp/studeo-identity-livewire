<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Studeo\IdentityLivewire\Tests\ChallengeTestCase;
use Studeo\IdentityLivewire\Tests\Fixtures\FakeUser;

// The middleware of the pending sign-in looks the challenged user up (and finds none here, so it ends nothing).
beforeEach(function () {
    config(['identity.user_model' => FakeUser::class]);
    Schema::create('users', function ($table): void {
        $table->id();
        $table->string('email');
    });
});

it('sends a visitor who has not passed the first step to the sign-in', function () {
    /** @var ChallengeTestCase $this */
    $this->get('/two-factor-challenge')->assertRedirect(route('login'));
});

it('shows the code form to a visitor who has passed the first step', function () {
    /** @var ChallengeTestCase $this */
    $this->withSession(['login.id' => 1, 'login.started_at' => now()->getTimestamp()])->get('/two-factor-challenge')
        ->assertOk()
        ->assertSee('<title>Two-factor authentication · ', false)
        ->assertSee('<h1', false)
        ->assertSee('id="two-factor-form"', false)
        ->assertSee('method="POST"', false)
        ->assertSee('action="'.route('two-factor.login.store').'"', false)
        ->assertSee('name="_token"', false)
        ->assertSee('data-identity-form', false)
        ->assertDontSee('data-identity-enhance', false);
});

it('gives the code field what a phone and a password manager look for', function () {
    /** @var ChallengeTestCase $this */
    $this->withSession(['login.id' => 1, 'login.started_at' => now()->getTimestamp()])->get('/two-factor-challenge')
        ->assertSee('name="code"', false)
        ->assertSee('inputmode="numeric"', false)
        ->assertSee('autocomplete="one-time-code"', false)
        ->assertSee('autofocus', false);
});

it('offers the code first and a link to the recovery code, which needs no script', function () {
    /** @var ChallengeTestCase $this */
    $this->withSession(['login.id' => 1, 'login.started_at' => now()->getTimestamp()])->get('/two-factor-challenge')
        ->assertDontSee('name="recovery_code"', false)
        ->assertSee('href="'.route('two-factor.login', ['recovery' => 1]).'"', false)
        ->assertSee('Use a recovery code');
});

it('shows the recovery code field instead of the code field, with a link back', function () {
    /** @var ChallengeTestCase $this */
    $this->withSession(['login.id' => 1, 'login.started_at' => now()->getTimestamp()])->get('/two-factor-challenge?recovery=1')
        ->assertSee('name="recovery_code"', false)
        ->assertSee('autocomplete="off"', false)
        ->assertDontSee('name="code"', false)
        ->assertSee('Enter one of your emergency recovery codes.')
        ->assertSee('href="'.route('two-factor.login').'"', false)
        ->assertSee('Use an authentication code');
});

it('shows the error of the session in a summary and does not focus a field by itself', function () {
    /** @var ChallengeTestCase $this */
    $errors = (new ViewErrorBag)->put('default', new MessageBag(['code' => ['The provided two factor authentication code was invalid.']]));

    $this->withSession(['login.id' => 1, 'login.started_at' => now()->getTimestamp(), 'errors' => $errors])->get('/two-factor-challenge')
        ->assertSee('data-identity-error-summary', false)
        ->assertSee('The provided two factor authentication code was invalid.')
        ->assertDontSee('autofocus', false);
});
