<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests\Support;

use Studeo\Identity\Models\Role;
use Studeo\Identity\Models\UserProfile;
use Studeo\Identity\Support\UserProfileAllocator;
use Studeo\IdentityLivewire\Tests\Fixtures\ProfileUser;

/**
 * The people that the screens of the administrator list: an administrator, a delegate, a suspended user, an invited user, made on the real tables.
 */
final class Directory
{
    public static function administrator(string $email = 'boss@example.test'): ProfileUser
    {
        return self::holder('Boss Administrator', $email, self::role((string) config('identity.owner_role'), 'Administrator'));
    }

    /**
     * The Owner: the holder of the owner role (the same person as the administrator of the earlier screens).
     */
    public static function owner(string $email = 'boss@example.test'): ProfileUser
    {
        return self::administrator($email);
    }

    /**
     * A Global Admin: the holder of a role of the tier `global_admin`.
     */
    public static function globalAdmin(string $email = 'global@example.test'): ProfileUser
    {
        return self::holder('Gail Global', $email, self::role('global', 'Global', 'global_admin'));
    }

    /**
     * A Domain Admin: the holder of a role of the tier `domain_admin` with a domain.
     */
    public static function domainAdmin(string $domain = 'forum', string $email = 'domain@example.test'): ProfileUser
    {
        return self::holder('Dom Domain', $email, self::role($domain.'-admin', ucfirst($domain).' admin', 'domain_admin', $domain));
    }

    /**
     * A user who holds a role that gives no right to manage users.
     */
    public static function delegate(string $email = 'delegate@example.test'): ProfileUser
    {
        return self::holder('Dee Delegate', $email, self::role('editor', 'Editor'));
    }

    public static function suspended(string $email = 'gone@example.test'): ProfileUser
    {
        $user = self::person('Sam Suspended', $email);
        UserProfile::query()->where('user_id', $user->getKey())->update(['suspended_at' => now()]);

        return $user;
    }

    public static function invited(string $email = 'invited@example.test'): ProfileUser
    {
        $user = self::person('Ina Invited', $email);
        UserProfile::query()->where('user_id', $user->getKey())->update(['invited_at' => now()]);

        return $user;
    }

    /**
     * The user with this address (made once, so that a test may ask for the same person twice) holding the role.
     */
    private static function holder(string $name, string $email, Role $role): ProfileUser
    {
        $user = ProfileUser::query()->where('email', $email)->first() ?? self::person($name, $email);
        $role->users()->syncWithoutDetaching([$user->getKey()]);

        return $user;
    }

    public static function person(string $name, string $email): ProfileUser
    {
        $user = ProfileUser::create(['name' => $name, 'email' => $email, 'password' => 'correct-horse-battery-9']);
        $user->forceFill(['email_verified_at' => now()])->save();
        app(UserProfileAllocator::class)->ensureFor($user);

        return $user;
    }

    public static function role(string $slug, string $name, string $tier = 'ordinary', ?string $domain = null): Role
    {
        return Role::query()->firstOrCreate(['slug' => $slug], ['name' => $name, 'tier' => $tier, 'domain' => $domain]);
    }

    /**
     * The password was confirmed a moment ago, as in the session of a user who has just passed the dialog.
     */
    public static function confirmed(): void
    {
        session(['auth.password_confirmed_at' => time()]);
    }
}
