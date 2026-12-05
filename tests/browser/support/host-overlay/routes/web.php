<?php

use App\Livewire\HarnessDashboard;
use App\Livewire\HarnessSensitive;
use Illuminate\Support\Facades\Route;

// Harness only. A route that Identity redirects to is registered here only while the package under test does not provide its screen: as the screens of
// Cycle 2 arrive, the stand-ins leave by themselves.
Route::getRoutes()->refreshNameLookups();

$standIns = [
    'two-factor.login' => ['/two-factor-challenge', fn () => 'two-factor stand-in'],
    'password.confirm' => ['/user/confirm-password', fn () => 'confirm stand-in'],
    'verification.notice' => ['/email/verify', fn () => 'verify stand-in'],
    'verification.verify' => ['/email/verify/{id}/{hash}', fn () => 'verify link stand-in'],
    'password.reset' => ['/reset-password/{token}', fn () => 'reset stand-in'],
];

foreach ($standIns as $name => [$uri, $action]) {
    if (! Route::has($name)) {
        Route::get($uri, $action)->name($name);
    }
}

Route::livewire('/dashboard', HarnessDashboard::class)->middleware('auth')->name('dashboard');

// Harness only: a page behind the confirmation of the password, and a way for a test to let the confirmation run out.
Route::livewire('/sensitive', HarnessSensitive::class)->middleware(['auth', 'password.confirm'])->name('sensitive');
Route::post('/harness/expire-confirmation', function () {
    session()->forget('auth.password_confirmed_at');

    return response()->noContent();
})->middleware('auth');
