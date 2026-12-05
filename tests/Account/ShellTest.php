<?php

declare(strict_types=1);

use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Studeo\Identity\Screens;
use Studeo\IdentityLivewire\Livewire\Concerns\RequiresPasswordConfirmation;
use Studeo\IdentityLivewire\Livewire\Username;
use Studeo\IdentityLivewire\ScreenComponents;
use Studeo\IdentityLivewire\Tests\TestCase;

/**
 * The shell as a signed-in user sees it, rendered on its own: the screens need the tables of Identity, the browser tests run them for real.
 */
function shell(TestCase $test, string $current = 'account.email.edit', string $avatar = ''): string
{
    $test->actingAs(new GenericUser(['id' => 1, 'name' => 'Sam van Example', 'profile' => (object) ['avatar' => $avatar]]));

    return Blade::render('<x-identity-livewire::signed-in current="'.$current.'">the page</x-identity-livewire::signed-in>');
}

it('provides the three account screens behind the sign-in', function (string $key) {
    /** @var TestCase $this */
    expect(ScreenComponents::all())->toHaveKey($key);

    $this->get(Screens::path($key))->assertRedirect(route('login'));
})->with(['account.profile.edit', 'account.username.edit', 'account.email.edit']);

it('puts the username behind the confirmation too, on the route and on every update', function () {
    $middleware = Route::getRoutes()->getByName(Screens::name('account.username.edit'))?->gatherMiddleware() ?? [];

    expect(Screens::all()['account.username.edit']['requires'])->toContain('confirm')
        ->and(array_diff(Screens::middleware('account.username.edit'), $middleware))->toBe([])
        ->and(count(Screens::middleware('account.username.edit')))->toBeGreaterThan(count(Screens::middleware('account.email.edit')))
        ->and(class_uses_recursive(Username::class))->toContain(RequiresPasswordConfirmation::class);
});

it('leads the name of the application to the home of Fortify', function () {
    /** @var TestCase $this */
    config(['fortify.home' => '/home']);

    expect(shell($this))->toContain('data-identity-brand href="'.url('/home').'"');
});

it('marks the screen that the component names, in the sidebar and in the menu of a phone, and no other', function () {
    /** @var TestCase $this */
    $html = shell($this, 'account.email.edit');

    $marked = static fn (string $key): int => (int) preg_match_all('~<a [^>]*href="'.preg_quote(Screens::path($key), '~').'"[^>]*\saria-current="page"~', $html);

    expect(substr_count($html, 'aria-current="page"'))->toBe(2)
        ->and($marked('account.email.edit'))->toBe(2)
        ->and($marked('account.profile.edit'))->toBe(0);
});

it('lists only the screens that are available, with the names of the language file', function () {
    /** @var TestCase $this */
    $html = shell($this);

    expect($html)->toContain('>Profile<')
        ->and($html)->toContain('>Username<')
        ->and($html)->toContain('>Email address<')
        ->and($html)->toContain('>Sessions<')
        ->and($html)->toContain('>Delete account<');

    config(['fortify.features' => []]);

    $html = shell($this);

    expect($html)->not->toContain('>Passkeys<')
        ->and($html)->not->toContain('>Two-factor authentication<')
        ->and($html)->toContain('>Profile<');
});

it('shows the initials of the name when there is no picture or the address is not safe', function (string $avatar) {
    /** @var TestCase $this */
    $html = shell($this, avatar: $avatar);

    expect($html)->toContain('data-studeo-avatar-initials aria-hidden="true">SE</span>')
        ->and($html)->not->toContain('<img');
})->with(['', 'javascript:alert(1)', 'data:text/html,x']);

it('shows a picture of a safe address', function () {
    /** @var TestCase $this */
    expect(shell($this, avatar: 'https://example.test/me.png'))->toContain('data-studeo-avatar-image src="https://example.test/me.png"');
});

it('ends the session by a plain post to the route of Fortify', function () {
    /** @var TestCase $this */
    $html = shell($this);

    expect($html)->toContain('method="POST" action="'.route('logout').'"')
        ->and($html)->toContain('id="account-signout"');
});

it('holds the dialog that asks for the password in place, kept when the user navigates, posting to the confirmation of Fortify', function () {
    /** @var TestCase $this */
    $html = shell($this);

    expect($html)->toContain('<div x-persist="confirm-dialog">')
        ->and($html)->toContain('id="identity-confirm-dialog"')
        ->and($html)->toContain('data-identity-confirm-dialog')
        ->and($html)->toContain('backdrop:backdrop-blur-md')
        ->and($html)->toContain('action="'.route('password.confirm.store').'"')
        ->and($html)->toContain('data-identity-form')
        ->and($html)->toContain('data-identity-enhance')
        ->and($html)->toContain('autocomplete="current-password"');
});

it('writes no style of its own, so that a policy that refuses inline style still draws the menu', function () {
    /** @var TestCase $this */
    Vite::useCspNonce('abc123');

    $html = shell($this);

    expect(str_contains($html, '<style'))->toBeFalse()
        ->and(str_contains($html, ' style="'))->toBeFalse();
});
