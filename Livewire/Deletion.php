<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Auth;
use Studeo\Identity\Actions\DeleteAccountAction;
use Studeo\Identity\Exceptions\AccountDeletionVetoedException;
use Studeo\Identity\Exceptions\LastOwnerException;
use Studeo\Identity\Screens;
use Studeo\IdentityLivewire\Livewire\Concerns\RequiresPasswordConfirmation;

/**
 * The screen `account.deletion.show`. Deleting the account cannot be undone, so the screen sits behind the confirmation of the password (the route and
 * every update request) and asks the user to tick that they understand. When Identity refuses (the last holder of a owner role, or a listener that
 * vetoes) the reason is shown as an alert on the screen and nothing is deleted. After the deletion the user is signed out, as the route of Identity
 * does, and sent to the screen that the contract names for it (`then`).
 */
#[ScreenTitle('identity-livewire::account.deletion_title')]
final class Deletion extends AccountScreen
{
    use RequiresPasswordConfirmation;

    public bool $understood = false;

    public ?string $refusal = null;

    #[Throttled('sensitive', clears: ['refusal'])]
    public function delete(DeleteAccountAction $delete): void
    {
        $this->refusal = null;

        $this->validate(['understood' => 'accepted'], ['understood.accepted' => __('identity-livewire::account.deletion_understood_required')]);

        $user = $this->user();

        try {
            $delete($user, $user);
        } catch (LastOwnerException) {
            $this->refusal = __('identity-livewire::account.deletion_last_holder');

            return;
        } catch (AccountDeletionVetoedException $exception) {
            $this->refusal = $exception->reason;

            return;
        }

        $this->endSessionOf($user);
        $this->redirect(Screens::path((string) Screens::then('account.deletion.show', 'destroy')));
    }

    /**
     * Signs the user out of the browser session, as the route of Identity does. The account is gone and nothing must be saved: an empty remember token
     * keeps the logout from saving the deleted model.
     */
    private function endSessionOf(Authenticatable $user): void
    {
        $user->setRememberToken('');
        Auth::guard((string) config('fortify.guard'))->logout();
        session()->invalidate();
        session()->regenerateToken();
    }

    protected function screenView(): string
    {
        return 'identity-livewire::screens.deletion';
    }
}
