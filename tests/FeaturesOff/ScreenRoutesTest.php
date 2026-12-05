<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studeo\IdentityLivewire\Tests\FeaturesOffTestCase;

it('registers no route for a screen whose Fortify feature is off, so that its address answers 404', function (string $name, string $path) {
    /** @var FeaturesOffTestCase $this */
    expect(Route::has($name))->toBeFalse();

    $this->get($path)->assertNotFound();
})->with([
    'register' => ['register', '/register'],
    'forgot password' => ['password.request', '/forgot-password'],
    'reset password' => ['password.reset', '/reset-password/a-token'],
    'verification notice' => ['verification.notice', '/email/verify'],
]);

it('still registers the screens whose features are on', function () {
    /** @var FeaturesOffTestCase $this */
    expect(Route::has('login'))->toBeTrue();

    $this->get('/login')->assertOk();
});

it('shows no link to a screen that is not available', function () {
    /** @var FeaturesOffTestCase $this */
    $this->get('/login')
        ->assertOk()
        ->assertDontSee('Forgot your password?')
        ->assertDontSee('Create an account');
});
