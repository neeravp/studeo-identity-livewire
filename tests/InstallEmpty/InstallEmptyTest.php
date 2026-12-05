<?php

declare(strict_types=1);

use Studeo\IdentityLivewire\Tests\HostEmptyTestCase;
use Studeo\IdentityLivewire\Tests\Support\HostFiles;
use Studeo\IdentityLivewire\Tests\Support\InstallRun;
use Studeo\IdentityLivewire\Tests\Support\Questions;

it('leaves a redirect null when the screen is not available in the application, and publishes nothing', function () {
    /** @var HostEmptyTestCase $this */
    InstallRun::start($this)
        ->expectsConfirmation(Questions::PUBLISH, 'no')
        ->expectsOutputToContain('identity.redirect_routes.for_password_change stays null: the screen [account.password.edit] is not available in this application (its Fortify feature may be off in config/fortify.php; run this command again when it is on).')
        ->expectsOutputToContain('identity.redirect_routes.for_second_factor stays null: the screen [account.two-factor.show] is not available in this application (its Fortify feature may be off in config/fortify.php; run this command again when it is on).')
        ->expectsOutputToContain('identity.redirect_routes.for_email_verification stays null: the screen [verification.notice] is not available in this application (its Fortify feature may be off in config/fortify.php; run this command again when it is on).')
        ->assertSuccessful();

    expect(HostFiles::exists('config/identity.php'))->toBeFalse();
});
