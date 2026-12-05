<?php

declare(strict_types=1);

use Studeo\Identity\Screens;
use Studeo\IdentityLivewire\ScreenMap;
use Studeo\IdentityLivewire\Tests\Fixtures\FakeSensitive;
use Studeo\IdentityLivewire\Tests\Fixtures\FakeUnguarded;
use Studeo\IdentityLivewire\Tests\Support\SensitiveScreens;

it('finds no provided sensitive screen without the guard in the real list', function () {
    expect(SensitiveScreens::withoutGuard(app(ScreenMap::class)))->toBe([]);
});

it('knows which screens of the contract are sensitive', function () {
    $sensitive = array_keys(array_filter(Screens::all(), fn (array $screen): bool => in_array('confirm', $screen['requires'], true)));

    expect($sensitive)->toBe(['account.username.edit', 'account.password.edit', 'account.two-factor.show', 'account.passkeys.index', 'account.deletion.show']);
});

it('accepts a sensitive screen that carries the guard', function () {
    expect(SensitiveScreens::withoutGuard(new ScreenMap(['account.password.edit' => FakeSensitive::class])))->toBe([]);
});

it('finds a sensitive screen that lacks the guard', function () {
    expect(SensitiveScreens::withoutGuard(new ScreenMap(['account.password.edit' => FakeUnguarded::class, 'account.username.edit' => FakeSensitive::class])))
        ->toBe(['account.password.edit']);
});

it('does not ask a screen that is not sensitive for the guard', function () {
    expect(SensitiveScreens::withoutGuard(new ScreenMap(['login' => FakeUnguarded::class])))->toBe([]);
});
