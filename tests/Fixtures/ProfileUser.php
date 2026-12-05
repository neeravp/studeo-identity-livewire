<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests\Fixtures;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Studeo\Identity\Models\Concerns\HasProfile;
use Studeo\Identity\Models\Concerns\HasRoles;
use Studeo\Identity\Models\Concerns\ResolvesLoginIdentifier;

/**
 * A user of a host application, as the tests of the screens that need the tables of Identity make one.
 */
class ProfileUser extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    use HasProfile, HasRoles, Notifiable, PasskeyAuthenticatable, ResolvesLoginIdentifier, TwoFactorAuthenticatable;

    protected $table = 'users';

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    public function getForeignKey(): string
    {
        return 'user_id';
    }

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed'];
    }
}
