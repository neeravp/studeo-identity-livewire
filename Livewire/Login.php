<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

/**
 * The screen `login`. The form is an ordinary post to the route of Fortify (decision 2): Fortify signs the user in and answers with a redirect to the
 * page that sent the user here, or shows the error from the session on this screen again.
 */
#[ScreenTitle('identity-livewire::login.title')]
final class Login extends Screen
{
    protected function screenView(): string
    {
        return 'identity-livewire::screens.login';
    }
}
