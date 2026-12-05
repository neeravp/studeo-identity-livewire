<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Studeo\Identity\Actions\ListUserSessionsAction;
use Studeo\Identity\Actions\LogoutOtherSessionsAction;
use Studeo\Identity\Data\SessionData;
use Studeo\Identity\Exceptions\UnsupportedSessionDriverException;

/**
 * The screen `account.sessions.index`: the devices that are signed in, each with the readable label that Identity makes (the raw user agent is the
 * tooltip), and the button that signs out every other device. The list is read at every render and kept in no property, so nothing of it travels in the
 * state of the page. Identity can list sessions only with the `database` session driver: with another driver the screen says so and offers nothing.
 */
#[ScreenTitle('identity-livewire::account.sessions_title')]
final class Sessions extends AccountScreen
{
    #[Throttled('sensitive')]
    public function signOutOthers(LogoutOtherSessionsAction $logout): void
    {
        $user = $this->user();

        try {
            $logout($user, $user, session()->getId());
        } catch (UnsupportedSessionDriverException) {
            return;
        }

        $this->toast(__('identity-livewire::account.saved_title'), __('identity-livewire::account.sessions_signed_out'));
    }

    protected function screenView(): string
    {
        return 'identity-livewire::screens.sessions';
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $user = $this->user();

        try {
            /** @var list<SessionData> $sessions */
            $sessions = app(ListUserSessionsAction::class)($user, $user, session()->getId());
        } catch (UnsupportedSessionDriverException) {
            return ['supported' => false, 'sessions' => []];
        }

        return ['supported' => true, 'sessions' => $sessions];
    }
}
