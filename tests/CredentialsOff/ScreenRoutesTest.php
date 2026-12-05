<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studeo\IdentityLivewire\Tests\CredentialsOffTestCase;

it('registers no route for any screen of the group credentials when the group is off', function (string $name, string $path) {
    /** @var CredentialsOffTestCase $this */
    expect(Route::has($name))->toBeFalse();

    $this->get($path)->assertNotFound();
})->with([
    'login' => ['login', '/login'],
    'register' => ['register', '/register'],
    'forgot password' => ['password.request', '/forgot-password'],
    'reset password' => ['password.reset', '/reset-password/a-token'],
]);
