<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire;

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
use Studeo\IdentityLivewire\Livewire\Screen;
use Studeo\IdentityLivewire\Livewire\Sessions;
use Studeo\IdentityLivewire\Livewire\TwoFactor;
use Studeo\IdentityLivewire\Livewire\TwoFactorChallenge;
use Studeo\IdentityLivewire\Livewire\Username;
use Studeo\IdentityLivewire\Livewire\UserRoles;
use Studeo\IdentityLivewire\Livewire\VerifyEmail;

/**
 * The one list of the screens that this package provides: the key of a screen in `Studeo\Identity\Screens` and the class of its component.
 * A screen that is not in the list is not registered. Each screen step adds its line.
 */
final class ScreenComponents
{
    /**
     * @var array<string, class-string<Screen>>
     */
    private const array COMPONENTS = [
        'login' => Login::class,
        'register' => Register::class,
        'password.request' => ForgotPassword::class,
        'password.reset' => ResetPassword::class,
        'verification.notice' => VerifyEmail::class,
        'password.confirm' => ConfirmPassword::class,
        'two-factor.login' => TwoFactorChallenge::class,
        'account.profile.edit' => Profile::class,
        'account.username.edit' => Username::class,
        'account.email.edit' => Email::class,
        'account.password.edit' => Password::class,
        'account.sessions.index' => Sessions::class,
        'account.deletion.show' => Deletion::class,
        'account.two-factor.show' => TwoFactor::class,
        'account.passkeys.index' => Passkeys::class,
        'admin.users.index' => AdminUsers::class,
        'admin.users.create' => AdminUserCreate::class,
        'admin.users.show' => AdminUserShow::class,
        'admin.roles.index' => AdminRoles::class,
        'admin.roles.create' => AdminRoleCreate::class,
        'admin.roles.show' => AdminRoleShow::class,
        'admin.roles.edit' => AdminRoleEdit::class,
        'users.roles.edit' => UserRoles::class,
        'owner.handover.show' => OwnerHandover::class,
    ];

    /**
     * @return array<string, class-string<Screen>>
     */
    public static function all(): array
    {
        return self::COMPONENTS;
    }
}
