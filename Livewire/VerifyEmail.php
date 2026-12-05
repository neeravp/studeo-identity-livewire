<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

/**
 * The screen `verification.notice`, for a signed-in user whose address is not verified. The resend is a post to the route of Fortify, enhanced by the
 * script (decision 20): the status line shows in place and the user stays signed in; signing out is a plain post.
 */
#[ScreenTitle('identity-livewire::verify.title')]
final class VerifyEmail extends Screen
{
    protected function screenView(): string
    {
        return 'identity-livewire::screens.verify-email';
    }
}
