<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Studeo\Identity\Screens;
use Studeo\IdentityLivewire\IdentityLivewireServiceProvider;
use Studeo\IdentityLivewire\Livewire\AdminRoleCreate;
use Studeo\IdentityLivewire\Livewire\AdminRoleEdit;
use Studeo\IdentityLivewire\Livewire\AdminRoles;
use Studeo\IdentityLivewire\Livewire\AdminRoleShow;
use Studeo\IdentityLivewire\Livewire\AdminUserCreate;
use Studeo\IdentityLivewire\Livewire\AdminUsers;
use Studeo\IdentityLivewire\Livewire\AdminUserShow;
use Studeo\IdentityLivewire\Livewire\ConfirmPassword;
use Studeo\IdentityLivewire\Livewire\Deletion;
use Studeo\IdentityLivewire\Livewire\Email;
use Studeo\IdentityLivewire\Livewire\ForgotPassword;
use Studeo\IdentityLivewire\Livewire\Login;
use Studeo\IdentityLivewire\Livewire\OwnerHandover;
use Studeo\IdentityLivewire\Livewire\Passkeys;
use Studeo\IdentityLivewire\Livewire\Password;
use Studeo\IdentityLivewire\Livewire\Profile;
use Studeo\IdentityLivewire\Livewire\Register;
use Studeo\IdentityLivewire\Livewire\ResetPassword;
use Studeo\IdentityLivewire\Livewire\Sessions;
use Studeo\IdentityLivewire\Livewire\TwoFactor;
use Studeo\IdentityLivewire\Livewire\TwoFactorChallenge;
use Studeo\IdentityLivewire\Livewire\Username;
use Studeo\IdentityLivewire\Livewire\UserRoles;
use Studeo\IdentityLivewire\Livewire\VerifyEmail;
use Studeo\IdentityLivewire\ScreenComponents;
use Studeo\IdentityLivewire\ScreenMap;
use Studeo\IdentityLivewire\Tests\TestCase;

it('has the layout key with the default layout of the package', function () {
    expect(config('identity-livewire'))->toBe(['layout' => 'identity-livewire::layouts.app', 'roles_search_above' => 10, 'roles_paginate_above' => 25]);
});

it('publishes the configuration under its own tag', function () {
    $paths = ServiceProvider::pathsToPublish(IdentityLivewireServiceProvider::class, 'identity-livewire-config');

    expect(array_values($paths))->toBe([config_path('identity-livewire.php')])
        ->and(array_keys($paths)[0])->toEndWith('config/identity-livewire.php');
});

it('provides the screens that are built and no other, registers only their routes and lists every screen in the gallery', function () {
    /** @var TestCase $this */
    $provided = ['login', 'register', 'password.request', 'password.reset', 'verification.notice', 'password.confirm', 'two-factor.login', 'account.profile.edit', 'account.username.edit', 'account.email.edit', 'account.password.edit', 'account.sessions.index', 'account.deletion.show', 'account.two-factor.show', 'account.passkeys.index', 'admin.users.index', 'admin.users.create', 'admin.users.show', 'admin.roles.index', 'admin.roles.create', 'admin.roles.show', 'admin.roles.edit', 'users.roles.edit', 'owner.handover.show'];

    expect(ScreenComponents::all())->toBe(['login' => Login::class, 'register' => Register::class, 'password.request' => ForgotPassword::class, 'password.reset' => ResetPassword::class, 'verification.notice' => VerifyEmail::class, 'password.confirm' => ConfirmPassword::class, 'two-factor.login' => TwoFactorChallenge::class, 'account.profile.edit' => Profile::class, 'account.username.edit' => Username::class, 'account.email.edit' => Email::class, 'account.password.edit' => Password::class, 'account.sessions.index' => Sessions::class, 'account.deletion.show' => Deletion::class, 'account.two-factor.show' => TwoFactor::class, 'account.passkeys.index' => Passkeys::class, 'admin.users.index' => AdminUsers::class, 'admin.users.create' => AdminUserCreate::class, 'admin.users.show' => AdminUserShow::class, 'admin.roles.index' => AdminRoles::class, 'admin.roles.create' => AdminRoleCreate::class, 'admin.roles.show' => AdminRoleShow::class, 'admin.roles.edit' => AdminRoleEdit::class, 'users.roles.edit' => UserRoles::class, 'owner.handover.show' => OwnerHandover::class])
        ->and(array_keys(app(ScreenMap::class)->components()))->toBe($provided);

    foreach (Screens::all() as $key => $screen) {
        if (in_array($key, $provided, true)) {
            expect(Route::getRoutes()->getByName($screen['name']))->not->toBeNull();

            continue;
        }

        expect(Route::getRoutes()->getByName($screen['name']))->toBeNull();
    }

    $this->get('/identity-livewire-gallery')->assertOk()->assertDontSee('not yet')->assertSee('<a href="'.url('/login').'">/login</a>', false)->assertSee('<a href="'.url('/register').'">/register</a>', false);
});

it('renders the default layout with the Vite entries, the toast region persisted, the progress bar rule and the styles of Livewire', function () {
    $html = view('identity-livewire::layouts.app', ['slot' => 'the content'])->render();

    expect($html)->toContain('http://localhost:5173/resources/css/app.css')
        ->and($html)->toContain('http://localhost:5173/resources/js/app.js')
        ->and($html)->toContain('<title>Laravel</title>')
        ->and($html)->toContain('<div x-persist="toasts">')
        ->and($html)->toContain('data-studeo-toast-region')
        ->and($html)->toContain('#nprogress .bar { background: var(--studeo-color-accent) !important; }')
        ->and($html)->toContain('<!-- Livewire Styles -->')
        ->and($html)->toContain('the content')
        ->and($html)->not->toContain('nonce=');
});

it('puts the nonce of the policy on the inline style of the layout', function () {
    Vite::useCspNonce('abc123');

    expect(view('identity-livewire::layouts.app', ['slot' => 'x'])->render())->toContain('<style nonce="abc123">#nprogress');
});

it('puts the title of a screen before the name of the application', function () {
    $html = view('identity-livewire::layouts.app', ['slot' => 'x', 'title' => 'Sign in'])->render();

    expect($html)->toContain('<title>Sign in · Laravel</title>');
});
