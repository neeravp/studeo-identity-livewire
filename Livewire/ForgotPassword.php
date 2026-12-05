<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

/**
 * The screen `password.request`. The form posts to the route of Fortify (decision 2) and is enhanced by the script (decision 20): the answer shows in
 * place and is the same for every address (Identity answers every failure of the broker as a success), so nothing about an account is revealed. Without
 * the script the post answers with a redirect back and the status line of the session.
 */
#[ScreenTitle('identity-livewire::forgot.title')]
final class ForgotPassword extends Screen
{
    protected function screenView(): string
    {
        return 'identity-livewire::screens.forgot-password';
    }
}
