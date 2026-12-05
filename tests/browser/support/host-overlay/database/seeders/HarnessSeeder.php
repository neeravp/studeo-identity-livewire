<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Studeo\Identity\Database\Seeders\IdentityRolesSeeder;
use Studeo\Identity\Models\Role;
use Studeo\Identity\Support\UserProfileAllocator;

class HarnessSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::create(['name' => 'Alex Example', 'email' => 'alex@example.test', 'password' => 'correct-horse-battery-9']);
        $user->forceFill(['email_verified_at' => now()])->save();

        // The recovery screens: for each engine, a user whose password a test resets, two whose address is not verified (one resends, one is throttled).
        foreach (['chromium', 'firefox', 'webkit'] as $engine) {
            User::create(['name' => 'Reset '.$engine, 'email' => "reset-{$engine}@example.test", 'password' => 'correct-horse-battery-9'])->forceFill(['email_verified_at' => now()])->save();
            User::create(['name' => 'Unverified '.$engine, 'email' => "unverified-{$engine}@example.test", 'password' => 'correct-horse-battery-9']);
            // The second factor: a confirmed secret that the test knows (see `totp.mjs`); a user of its own for the code and for the recovery code. Fortify
            // refuses a code that was used within the last minute whoever used it, so every engine has a secret of its own.
            $secret = ['chromium' => 'JBSWY3DPEHPK3PXP', 'firefox' => 'KRSXG5CTMVRXEZLU', 'webkit' => 'MFRGGZDFMZTWQ2LK'][$engine];

            foreach (['twofactor' => ['aaaaa-11111', 'bbbbb-22222'], 'recovery' => ['ccccc-33333', 'ddddd-44444']] as $prefix => $codes) {
                User::create(['name' => ucfirst($prefix).' '.$engine, 'email' => "{$prefix}-{$engine}@example.test", 'password' => 'correct-horse-battery-9'])->forceFill([
                    'email_verified_at' => now(),
                    'two_factor_secret' => encrypt($secret),
                    'two_factor_recovery_codes' => encrypt(json_encode($codes)),
                    'two_factor_confirmed_at' => now(),
                ])->save();
            }

            // The passkeys: a user of its own for each flow, so that the tests of one engine never share a credential.
            foreach (['signin', 'confirm'] as $flow) {
                User::create(['name' => 'Passkey '.$flow, 'email' => "passkey-{$flow}-{$engine}@example.test", 'password' => 'correct-horse-battery-9'])->forceFill(['email_verified_at' => now()])->save();
            }

            User::create(['name' => 'Throttled '.$engine, 'email' => "throttled-{$engine}@example.test", 'password' => 'correct-horse-battery-9']);

            // The account screens: a user of its own for each screen that changes something, with a known username (one has no profile row at all).
            // The last five of the first row are step 3.2, and the five after them are step 3.2b (each limit is used up by one test); a `deletionveto-` account is refused by the listener of the harness.
            foreach (['profile', 'username', 'email', 'shell', 'pwchange', 'pwwrong', 'pwother', 'pwdialog', 'sessionlist', 'sessionout', 'deletion', 'deletionveto', 'deletiondialog', 'keeper', 'limitpassword', 'limitprofile', 'limitusername', 'limitsessions', 'deletionvetolimit', 'restrictpw', 'restrictpwb', 'restrictpwc', 'tfflow', 'tfrestrict', 'tflimit', 'pkflow', 'pklimit', 'suspendpw', 'suspendpage', 'avatarflow', 'avatarrefuse', 'avatarbar', 'avatarlimit'] as $screen) {
                $account = User::create(['name' => ucfirst($screen).' '.$engine, 'email' => "{$screen}-{$engine}@example.test", 'password' => 'correct-horse-battery-9']);
                $account->forceFill(['email_verified_at' => now()])->save();
                app(UserProfileAllocator::class)->ensureFor($account);
                $account->profile()->update(['username' => "{$screen}-{$engine}"]);

                // A user whose password must change (a restricted account): every page sends them to the password screen.
                if (str_starts_with($screen, 'restrictpw') || $screen === 'suspendpw') {
                    $account->profile()->update(['password_change_required_at' => now()]);
                }
            }

            // The administrator screens: an administrator for each test that changes something, a delegate (a role that gives no right to manage users), a
            // suspended user and an invited user to find in the list, and a second invited user for each flow that sends an invitation again.
            $administrator = Role::query()->firstOrCreate(['slug' => (string) config('identity.owner_role')], ['name' => 'Administrator']);
            $editor = Role::query()->firstOrCreate(['slug' => 'editor'], ['name' => 'Editor']);

            // The role that every user who registers receives (the shipped default of Identity); the browser tests register users.
            $this->call(IdentityRolesSeeder::class);

            foreach (['adminlist', 'adminresend', 'admincreate', 'adminsuspend', 'delegate', 'usersuspend', 'userdelete', 'useremail', 'userphone', 'userlocked', 'handover', 'handovertwo', 'rolesadmin'] as $who) {
                $person = User::create(['name' => ucfirst($who).' '.$engine, 'email' => "{$who}-{$engine}@example.test", 'password' => 'correct-horse-battery-9']);
                $person->forceFill(['email_verified_at' => now()])->save();
                app(UserProfileAllocator::class)->ensureFor($person);
                ($who === 'delegate' ? $editor : $administrator)->users()->attach($person->getKey());
            }

            // The users that the administrator acts on in the detail screen (each flow has its own), and the user who receives the administrator role.
            foreach (['tsuspend', 'tdelete', 'temail', 'tphone', 'tlocked', 'heir', 'heirtwo'] as $who) {
                $person = User::create(['name' => ucfirst($who).' '.$engine, 'email' => "{$who}-{$engine}@example.test", 'password' => 'correct-horse-battery-9']);
                $person->forceFill(['email_verified_at' => now()])->save();
                app(UserProfileAllocator::class)->ensureFor($person);
            }

            foreach (['gone' => ['suspended_at' => now()], 'pending' => ['invited_at' => now()], 'pendingtwo' => ['invited_at' => now()]] as $who => $state) {
                $person = User::create(['name' => ucfirst($who).' '.$engine, 'email' => "{$who}-{$engine}@example.test", 'password' => 'correct-horse-battery-9']);
                $person->forceFill(['email_verified_at' => now()])->save();
                app(UserProfileAllocator::class)->ensureFor($person);
                $person->profile()->update($state);
            }

            User::create(['name' => 'No profile '.$engine, 'email' => "noprofile-{$engine}@example.test", 'password' => 'correct-horse-battery-9'])->forceFill(['email_verified_at' => now()])->save();
        }

        // The name that the live check of the username finds taken.
        app(UserProfileAllocator::class)->ensureFor($user);
        $user->profile()->update(['username' => 'alex-example']);
    }
}
