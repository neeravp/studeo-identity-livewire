<?php

declare(strict_types=1);

use Studeo\IdentityLivewire\Tests\Support\HostFiles;
use Studeo\IdentityLivewire\Tests\Support\InstallRun;
use Studeo\IdentityLivewire\Tests\Support\Questions;
use Studeo\IdentityLivewire\Tests\TestCase;

const PUBLISHED_BY_IDENTITY = <<<'PHP'
<?php

return [
    'redirect_routes' => [
        'for_password_change' => null,
        'for_second_factor' => null,
        'for_email_verification' => null,
    ],
];
PHP;

it('publishes the configuration of Identity with the route names of the screens when the host has none', function () {
    /** @var TestCase $this */
    InstallRun::start($this)
        ->expectsConfirmation(Questions::PUBLISH, 'no')
        ->expectsOutputToContain('Published config/identity.php with the redirect routes of the screens.')
        ->expectsOutputToContain('identity.redirect_routes.for_password_change is set to identity.screens.account.password.edit.')
        ->expectsOutputToContain('identity.redirect_routes.for_second_factor is set to identity.screens.account.two-factor.show.')
        ->expectsOutputToContain('identity.redirect_routes.for_email_verification is set to verification.notice.')
        ->assertSuccessful();

    $written = HostFiles::read('config/identity.php');

    expect($written)->toContain("'for_password_change' => 'identity.screens.account.password.edit',")
        ->and($written)->toContain("'for_second_factor' => 'identity.screens.account.two-factor.show',")
        ->and($written)->toContain("'for_email_verification' => 'verification.notice',");
});

it('never rewrites a configuration of the host that exists; it prints the lines to set', function () {
    /** @var TestCase $this */
    HostFiles::put('config/identity.php', PUBLISHED_BY_IDENTITY);

    InstallRun::start($this)
        ->expectsConfirmation(Questions::PUBLISH, 'no')
        ->expectsOutputToContain('config/identity.php exists; it is not changed.')
        ->expectsOutputToContain("'for_password_change' => 'identity.screens.account.password.edit',")
        ->expectsOutputToContain("'for_second_factor' => 'identity.screens.account.two-factor.show',")
        ->expectsOutputToContain("'for_email_verification' => 'verification.notice',")
        ->assertSuccessful();

    expect(HostFiles::read('config/identity.php'))->toBe(PUBLISHED_BY_IDENTITY);
});

it('says that a redirect is set and prints only the lines of the others', function () {
    /** @var TestCase $this */
    config(['identity.redirect_routes.for_password_change' => 'identity.screens.account.password.edit']);
    HostFiles::put('config/identity.php', PUBLISHED_BY_IDENTITY);

    InstallRun::start($this)
        ->expectsConfirmation(Questions::PUBLISH, 'no')
        ->expectsOutputToContain('identity.redirect_routes.for_password_change is set to identity.screens.account.password.edit.')
        ->doesntExpectOutputToContain("'for_password_change' => 'identity.screens.account.password.edit',")
        ->expectsOutputToContain("'for_second_factor' => 'identity.screens.account.two-factor.show',")
        ->assertSuccessful();
});

it('publishes nothing when every redirect is already set', function () {
    /** @var TestCase $this */
    config([
        'identity.redirect_routes.for_password_change' => 'identity.screens.account.password.edit',
        'identity.redirect_routes.for_second_factor' => 'identity.screens.account.two-factor.show',
        'identity.redirect_routes.for_email_verification' => 'verification.notice',
    ]);

    InstallRun::start($this)
        ->expectsConfirmation(Questions::PUBLISH, 'no')
        ->doesntExpectOutputToContain('Published config/identity.php')
        ->assertSuccessful();

    expect(HostFiles::exists('config/identity.php'))->toBeFalse();
});
