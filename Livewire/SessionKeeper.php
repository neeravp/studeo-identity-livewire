<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Livewire\Attributes\Renderless;
use Livewire\Component;

/**
 * The part of the session keeper that talks to the server (the watch over the user is the script of this package). Any request to the server renews the
 * session, so the one method does nothing; it is `Renderless`, so that the answer is empty. The shell of the signed-in screens holds the component in a
 * kept region, so that there is one of it whatever the user navigates to.
 */
final class SessionKeeper extends Component
{
    #[Renderless]
    public function ping(): void {}

    public function render(): string
    {
        return '<div data-identity-keeper-root></div>';
    }

    /**
     * The times that the script works with, in seconds, from the lifetime of the session: the lifetime itself, the time before its end at which the user is
     * warned (two minutes, or a third of a short lifetime) and the longest time that an active user goes without a request (a quarter of the lifetime).
     *
     * @return array{lifetime: int, warnBefore: int, interval: int}
     */
    public static function timing(): array
    {
        $lifetime = max(1, (int) config('session.lifetime')) * 60;

        return ['lifetime' => $lifetime, 'warnBefore' => min(120, intdiv($lifetime, 3)), 'interval' => intdiv($lifetime, 4)];
    }
}
