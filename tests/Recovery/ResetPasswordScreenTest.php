<?php

declare(strict_types=1);

use Illuminate\Auth\GenericUser;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Studeo\IdentityLivewire\Tests\TestCase;

it('shows the form from the link of the mail: the token as a hidden field and the address filled in', function () {
    /** @var TestCase $this */
    $this->get('/reset-password/the-token?email=alex%40example.test')
        ->assertOk()
        ->assertSee('<title>Choose a new password · ', false)
        ->assertSee('id="reset-form"', false)
        ->assertSee('action="'.route('password.update').'"', false)
        ->assertSee('name="_token"', false)
        ->assertSee('<input type="hidden" name="token" value="the-token">', false)
        ->assertSee('name="email"', false)
        ->assertSee('value="alex@example.test"', false)
        ->assertSee('autocomplete="username"', false)
        ->assertSee('name="password"', false)
        ->assertSee('name="password_confirmation"', false)
        ->assertSee('autocomplete="new-password"', false)
        ->assertSee('id="reset_password"', false)
        ->assertSee('data-identity-same-as="reset_password"', false)
        ->assertSee('data-identity-rule="length"', false)
        ->assertDontSee('data-identity-enhance', false);
});

it('escapes the token and the address of the link', function () {
    /** @var TestCase $this */
    $this->get('/reset-password/%22%3E%3Cb%3E?email=%22%3E%3Cscript%3E')->assertOk()->assertDontSee('<b>', false)->assertDontSee('<script>', false);
});

it('keeps the token out of the data of the page: it is a field of the form, not a property of the component', function () {
    /** @var TestCase $this */
    preg_match('/wire:snapshot="([^"]*)"/', $this->get('/reset-password/secret-token-value?email=alex%40example.test')->getContent() ?: '', $found);

    $data = json_decode(html_entity_decode($found[1] ?? '', ENT_QUOTES), true)['data'];

    expect(json_encode($data))->not->toContain('secret-token-value')->and(json_encode($data))->not->toContain('alex@example.test');
});

it('lists the errors of a failed reset, keeps the address and never a password, and links back to the sign-in', function () {
    /** @var TestCase $this */
    $this->withSession(['_old_input' => ['email' => 'alex@example.test', 'password' => 'secret-password'], 'errors' => (new ViewErrorBag)->put('default', new MessageBag(['email' => ['This password reset token is invalid.']]))])
        ->get('/reset-password/t')
        ->assertSee('This password reset token is invalid.')
        ->assertSee('Your password was not reset')
        ->assertSee('value="alex@example.test"', false)
        ->assertDontSee('secret-password')
        ->assertSee('href="'.route('login').'"', false);
});

it('lets a signed-in user away', function () {
    /** @var TestCase $this */
    $this->actingAs(new GenericUser(['id' => 1]))->get('/reset-password/t')->assertRedirect();
});
