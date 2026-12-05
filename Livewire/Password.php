<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Studeo\Identity\Actions\ChangePasswordAction;
use Studeo\Identity\Data\ChangePasswordInput;
use Studeo\IdentityLivewire\Livewire\Concerns\ChecksPasswords;
use Studeo\IdentityLivewire\Livewire\Concerns\RequiresPasswordConfirmation;

/**
 * The screen `account.password.edit`. The Action of Identity asks for the current password and applies the rules; the live checklist is the one of the
 * register screen. The three passwords are typed into properties of the component, so they are emptied at the end of every save, whatever its outcome:
 * a password never stays in the state that the page keeps. Changing the password signs the other devices out (`AuthenticateSession` of the `web`
 * group, SPEC), and the session of this request stays.
 */
#[ScreenTitle('identity-livewire::account.password_title')]
final class Password extends AccountScreen
{
    use ChecksPasswords;
    use RequiresPasswordConfirmation;

    private const SECRETS = ['current_password', 'password', 'password_confirmation'];

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    #[Throttled('password_change', clears: self::SECRETS)]
    public function save(ChangePasswordAction $change): void
    {
        $user = $this->user();
        $input = ChangePasswordInput::fromValidated([
            'current_password' => $this->current_password,
            'password' => $this->password,
            'password_confirmation' => $this->password_confirmation,
        ]);

        try {
            $change($user, $user, $input);
        } finally {
            $this->reset(...self::SECRETS);
        }

        $this->toast(__('identity-livewire::account.saved_title'), __('identity-livewire::account.password_saved'));
    }

    protected function screenView(): string
    {
        return 'identity-livewire::screens.password';
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        return ['requirements' => $this->passwordRequirements()];
    }
}
