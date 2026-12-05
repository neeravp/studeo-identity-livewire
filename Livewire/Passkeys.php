<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Attributes\On;
use Studeo\Identity\Actions\DeletePasskeyAction;
use Studeo\Identity\Actions\ListPasskeysAction;
use Studeo\Identity\Support\UserAgentLabel;
use Studeo\IdentityLivewire\Livewire\Concerns\RequiresPasswordConfirmation;

/**
 * The screen `account.passkeys.index`: the passkeys of the user (name, when it was added, when it was last used), a form that adds one and a question
 * before one is removed. The registration is the ceremony of the browser, run by the official client (`passkeys.ts`) against the routes of Identity; when
 * it succeeds the script tells this component with the event `identity-passkey-added`, which shows a message and renders the list again. The name of a
 * new passkey starts as the readable label of this device. The screen sits behind the password confirmation (the route and every update); the list is
 * read at every render and kept in no property.
 */
#[ScreenTitle('identity-livewire::account.passkeys_title')]
final class Passkeys extends AccountScreen
{
    use RequiresPasswordConfirmation;

    public string $name = '';

    public function mount(): void
    {
        $this->name = UserAgentLabel::of(request()->userAgent());
    }

    #[On('identity-passkey-added')]
    public function added(): void
    {
        $this->toast(__('identity-livewire::account.saved_title'), __('identity-livewire::account.passkeys_added'));
    }

    #[Throttled('sensitive')]
    public function remove(string $id, DeletePasskeyAction $delete): void
    {
        $user = $this->user();

        try {
            $delete($user, $user, $id);
        } catch (ModelNotFoundException) {
            // Removed already, in another tab: the list is shown again, as it is now.
        }

        $this->toast(__('identity-livewire::account.saved_title'), __('identity-livewire::account.passkeys_removed'));
    }

    protected function screenView(): string
    {
        return 'identity-livewire::screens.passkeys';
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $user = $this->user();

        return ['passkeys' => app(ListPasskeysAction::class)($user, $user)];
    }
}
