<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Livewire\Attributes\Url;

/**
 * The screen `two-factor.login`, for a visitor who has passed the first step. The form is a plain post to the route of Fortify (decision 20: it
 * completes a sign-in). The recovery code is the same screen with `?recovery=1`, a link and not a script, so that it works without one.
 */
#[ScreenTitle('identity-livewire::two-factor.title')]
final class TwoFactorChallenge extends Screen
{
    #[Url(as: 'recovery')]
    public bool $recovery = false;

    /**
     * Fortify's own controller sends a visitor who has not passed the first step to the sign-in; this screen replaces that controller's view, so it asks
     * the same question (the session holds the user that is challenged).
     */
    public function mount(): void
    {
        if (! session()->has('login.id')) {
            $this->redirectRoute('login');
        }
    }

    protected function screenView(): string
    {
        return 'identity-livewire::screens.two-factor-challenge';
    }
}
