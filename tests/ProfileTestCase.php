<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passkeys\Passkeys;
use ReflectionClass;
use Studeo\Identity\IdentityServiceProvider;
use Studeo\IdentityLivewire\Tests\Fixtures\ProfileUser;
use Studeo\IdentityLivewire\Tests\Support\TestDatabase;

/**
 * The screens that read and write the tables of Identity: a test database, the migrations of Identity and of the passkeys, a users table of
 * the fixtures, and the pictures on a fake disk. It runs on Postgres and on MySQL (`phpunit.xml.dist`, `phpunit.mysql.xml.dist`), not on SQLite.
 */
abstract class ProfileTestCase extends TestCase
{
    use RefreshDatabase;

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $connection = TestDatabase::connection();
        TestDatabase::assertSafe($connection['host'], $connection['database']);

        $app['config']->set('database.default', TestDatabase::driver());
        $app['config']->set('database.connections.'.TestDatabase::driver(), $connection);

        $app['config']->set('identity.user_model', ProfileUser::class);
        $app['config']->set('auth.providers.users.model', ProfileUser::class);
        $app['config']->set('identity.password.uncompromised', false);
        $app['config']->set('identity.require_second_factor', false);
        $app['config']->set('passkeys.user_handle_secret', 'test-user-handle-secret-32-bytes');
        Passkeys::useUserModel(ProfileUser::class);
    }

    /**
     * @return array<string, mixed>
     */
    protected function migrateFreshUsing()
    {
        return [
            '--drop-views' => true,
            ...(TestDatabase::driver() === 'pgsql' ? ['--drop-types' => true] : []),
            '--path' => [
                (string) realpath(__DIR__.'/Fixtures/database/migrations'),
                (string) realpath(Passkeys::migrationPath()),
                (string) realpath(dirname((string) (new ReflectionClass(IdentityServiceProvider::class))->getFileName()).'/database/migrations'),
            ],
            '--realpath' => true,
        ];
    }
}
