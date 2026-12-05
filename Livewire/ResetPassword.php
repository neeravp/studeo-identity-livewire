<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Studeo\IdentityLivewire\Livewire\Concerns\ChecksPasswords;

/**
 * The screen `password.reset`, opened from the link of the mail. The form is an ordinary post to the route of Fortify and ends in a full page load
 * (decision 20): the token of the link and the address travel as fields of the form and are never kept in the state of the page.
 */
#[ScreenTitle('identity-livewire::reset.title')]
final class ResetPassword extends Screen
{
    use ChecksPasswords;

    protected function screenView(): string
    {
        return 'identity-livewire::screens.reset-password';
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        return [
            'requirements' => $this->passwordRequirements(),
            'token' => (string) request()->route('token'),
            'email' => (string) request()->query('email', ''),
        ];
    }
}
