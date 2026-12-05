<?php

declare(strict_types=1);

use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Studeo\IdentityLivewire\Tests\Fixtures\FakeUser;
use Studeo\IdentityLivewire\Tests\RegisterTestCase;
use Studeo\IdentityLivewire\Tests\Support\UpdateRequests;

/**
 * Sends one live check as the browser does and answers the value that the method returned.
 *
 * @return array<string, mixed>
 */
function liveCheck(RegisterTestCase $test, string $method, string $value): array
{
    $response = UpdateRequests::send($test, $test->get('/register'), $method, UpdateRequests::BROWSER, [$value]);

    $response->assertOk();

    expect($response->json('components.0.effects'))->not->toHaveKey('html');

    /** @var array<string, mixed> $answer */
    $answer = $response->json('components.0.effects.returns.0');

    return $answer;
}

function usersTable(): void
{
    config(['identity.user_model' => FakeUser::class]);
    Schema::create('users', function ($table): void {
        $table->id();
        $table->string('email');
    });
}

it('shows the form for a guest, in the layout, with the title of the screen', function () {
    /** @var RegisterTestCase $this */
    $this->get('/register')
        ->assertOk()
        ->assertSee('<title>Create your account · ', false)
        ->assertSee('<h1', false)
        ->assertSee('id="register-form"', false)
        ->assertSee('method="POST"', false)
        ->assertSee('action="'.route('register.store').'"', false)
        ->assertSee('name="_token"', false)
        ->assertSee('data-identity-form', false);
});

it('has the four fields that Fortify takes, with what password managers and browsers look for', function () {
    /** @var RegisterTestCase $this */
    $this->get('/register')
        ->assertSee('name="name"', false)
        ->assertSee('autocomplete="name"', false)
        ->assertSee('name="email"', false)
        ->assertSee('type="email"', false)
        ->assertSee('autocomplete="email"', false)
        ->assertSee('name="password"', false)
        ->assertSee('name="password_confirmation"', false)
        ->assertSee('autocomplete="new-password"', false)
        ->assertDontSee('name="username"', false)
        ->assertDontSee('autocomplete="current-password"', false);
});

it('names the live checks of the screen and writes every state that they can answer', function () {
    /** @var RegisterTestCase $this */
    $this->get('/register')
        ->assertSee('data-identity-live="checkEmail"', false)
        ->assertSee('data-identity-live="checkPassword"', false)
        ->assertSee('data-identity-live="match"', false)
        ->assertSee('data-identity-same-as="register_password"', false)
        ->assertSee('data-identity-debounce="600"', false)
        ->assertSee('data-identity-state="available"', false)
        ->assertSee('data-identity-state="taken"', false)
        ->assertSee('data-identity-state="invalid_format"', false)
        ->assertSee('data-identity-state="throttled"', false)
        ->assertSee('data-identity-state="ok"', false)
        ->assertSee('data-identity-state="match"', false)
        ->assertSee('data-identity-state="mismatch"', false)
        ->assertSee('aria-live="polite"', false);
});

it('lists the requirements that the configuration of Identity puts on a password, and no other', function () {
    /** @var RegisterTestCase $this */
    config(['identity.password' => ['min_length' => 14, 'require_letters' => true, 'require_numbers' => false, 'require_symbols' => true]]);

    $this->get('/register')
        ->assertSee('data-identity-rule="length"', false)
        ->assertSee('At least 14 characters')
        ->assertSee('data-identity-rule="letters"', false)
        ->assertSee('data-identity-rule="symbols"', false)
        ->assertDontSee('data-identity-rule="numbers"', false)
        ->assertDontSee('A number');
});

it('keeps what the user typed after a failed registration, except the passwords', function () {
    /** @var RegisterTestCase $this */
    $this->withSession(['_old_input' => ['name' => 'Alex Doe', 'email' => 'alex@example.test', 'password' => 'secret-password']])->get('/register')
        ->assertSee('value="Alex Doe"', false)
        ->assertSee('value="alex@example.test"', false)
        ->assertDontSee('secret-password');
});

it('lists every error in a summary and shows it beside its field, and does not focus the first field by itself', function () {
    /** @var RegisterTestCase $this */
    $errors = (new ViewErrorBag)->put('default', new MessageBag([
        'email' => ['The email has already been taken.'],
        'password' => ['The password field confirmation does not match.'],
    ]));

    $this->withSession(['errors' => $errors])->get('/register')
        ->assertSee('data-identity-error-summary', false)
        ->assertSee('Please correct the following')
        ->assertSee('The email has already been taken.')
        ->assertSee('The password field confirmation does not match.')
        ->assertSee('aria-invalid="true"', false)
        ->assertDontSee('autofocus', false);
});

it('focuses the first field when there is no error', function () {
    /** @var RegisterTestCase $this */
    $this->get('/register')->assertSee('autofocus', false)->assertDontSee('data-identity-error-summary', false);
});

it('links to the sign-in that the package provides', function () {
    /** @var RegisterTestCase $this */
    $this->get('/register')
        ->assertSee('href="'.route('login').'"', false)
        ->assertSee('Already have an account?')
        ->assertSee('data-identity-footer', false);
});

it('lets a signed-in user away from the registration', function () {
    /** @var RegisterTestCase $this */
    $this->actingAs(new GenericUser(['id' => 1]))->get('/register')->assertRedirect();
});

it('answers that an address is available, taken or malformed, by the Action of Identity, and renders nothing', function () {
    /** @var RegisterTestCase $this */
    usersTable();
    FakeUser::query()->create(['email' => 'taken@example.test']);

    expect(liveCheck($this, 'checkEmail', 'free@example.test'))->toBe(['state' => 'available'])
        ->and(liveCheck($this, 'checkEmail', ' TAKEN@example.test '))->toBe(['state' => 'taken'])
        ->and(liveCheck($this, 'checkEmail', 'not-an-address'))->toBe(['state' => 'invalid_format']);
});

it('answers a throttled check with the seconds to wait, under the named limiter of Identity', function () {
    /** @var RegisterTestCase $this */
    usersTable();
    config(['identity.rate_limits.availability' => ['attempts' => 1, 'decay_seconds' => 60]]);

    expect(liveCheck($this, 'checkEmail', 'one@example.test'))->toBe(['state' => 'available']);

    $answer = liveCheck($this, 'checkEmail', 'two@example.test');

    expect($answer['state'])->toBe('throttled')->and($answer['retry'])->toBeInt()->toBeGreaterThan(0)->toBeLessThanOrEqual(60);
});

it('says which requirements of Identity a password meets and keeps the password out of the response', function () {
    /** @var RegisterTestCase $this */
    config(['identity.password.min_length' => 12, 'identity.password.require_letters' => true, 'identity.password.require_numbers' => true, 'identity.password.require_symbols' => false]);

    expect(liveCheck($this, 'checkPassword', 'short'))->toBe(['state' => 'incomplete', 'met' => ['length' => false, 'letters' => true, 'numbers' => false]])
        ->and(liveCheck($this, 'checkPassword', 'correct-horse-battery-9'))->toBe(['state' => 'ok', 'met' => ['length' => true, 'letters' => true, 'numbers' => true]]);

    $response = UpdateRequests::send($this, $this->get('/register'), 'checkPassword', UpdateRequests::BROWSER, ['a-very-secret-pass-9']);

    expect($response->getContent())->not->toContain('a-very-secret-pass-9');
});

it('does not call the service of breaches while the user types', function () {
    /** @var RegisterTestCase $this */
    config(['identity.password.uncompromised' => true]);
    Http::fake();

    expect(liveCheck($this, 'checkPassword', 'correct-horse-battery-9')['state'])->toBe('ok');

    Http::assertNothingSent();
});
