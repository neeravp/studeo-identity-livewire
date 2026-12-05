<?php

declare(strict_types=1);

use Studeo\Identity\Screens;
use Studeo\IdentityLivewire\ScreenComponents;
use Studeo\IdentityLivewire\Tests\Support\Directory;
use Studeo\IdentityLivewire\Tests\TestCase;

/**
 * Every screen of a signed-in user that this package provides is drawn inside the shell. The screens need the real tables, so this is the place where each
 * of them is rendered as a whole page: a view that names a component that does not exist (the old name of the shell) is found here, not only in a browser.
 */
beforeEach(function () {
    config()->set('identity.confirmation_timeout', 900);
});

/**
 * The screens of a signed-in user are the ones of the account, of the administration and of the Owner; the list is read from the package, before the application starts.
 *
 * @return list<string>
 */
function signedInScreens(): array
{
    return array_values(array_filter(array_keys(ScreenComponents::all()), fn (string $key): bool => str_starts_with($key, 'account.') || str_starts_with($key, 'admin.') || str_starts_with($key, 'owner.')));
}

it('finds the signed-in screens that the package provides', function () {
    expect(signedInScreens())->toContain('account.profile.edit')->toContain('account.username.edit')->toContain('admin.users.show')->toContain('owner.handover.show');
});

it('draws every signed-in screen inside the shell, with its navigation', function (string $key) {
    /** @var TestCase $this */
    $admin = Directory::administrator();
    $person = Directory::person('Pat Person', 'pat@example.test');
    Directory::role('editor', 'Editor');
    Directory::confirmed();
    expect(Screens::available($key))->toBeTrue();

    $path = str_replace(['{user}', '{role}'], [(string) $person->getKey(), 'editor'], Screens::path($key));
    $html = (string) $this->actingAs($admin)->get($path)->assertOk()->getContent();

    expect(preg_match('~<div[^>]* data-identity-signed-in class=~', $html))->toBe(1)->and($html)->toContain('<nav data-identity-signed-in-nav ')->and($html)->toContain('id="account-menu-button"');
})->with(fn (): array => signedInScreens());
