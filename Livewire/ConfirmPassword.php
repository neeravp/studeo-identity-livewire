<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

/**
 * The screen `password.confirm`. The form is a post to the route of Fortify, enhanced by the script (decision 20): a confirmation changes one time stamp
 * in the session and nothing else, so the answer is read in place and the user goes on to the page that sent them here (the intended address of the
 * session, which Laravel stores when the confirmation middleware stops a request). A user without the script gets the plain post and Fortify's own redirect.
 */
#[ScreenTitle('identity-livewire::confirm.title')]
final class ConfirmPassword extends Screen
{
    protected function screenView(): string
    {
        return 'identity-livewire::screens.confirm-password';
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        return ['go' => (string) session('url.intended', url((string) config('fortify.home', '/')))];
    }
}
