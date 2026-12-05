<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Attribute;
use Closure;
use Livewire\Features\SupportAttributes\Attribute as LivewireAttribute;

/**
 * The password confirmation for one method of a screen: a method that changes something carries it, a method that only reads (a filter, a page, a
 * live check) does not. The check is the one that the trait `RequiresPasswordConfirmation` makes for a whole screen and the middleware of the framework
 * makes for a route (the time of the last confirmation is in the session, the timeout is the key `confirmation_timeout` of Identity), written once, here.
 * When the confirmation has run out the answer is 423 and the method does not run; the script of this package opens the dialog and runs the stopped
 * action again. Put it before `Throttled`, so that a call that is stopped here takes no attempt from the limiter.
 */
#[Attribute(Attribute::TARGET_METHOD)]
final class RequiresConfirmation extends LivewireAttribute
{
    /**
     * @param  array<int|string, mixed>  $parameters
     */
    public function call(array $parameters, Closure $returnEarly): void
    {
        self::ensure();
    }

    /**
     * Stops the request with 423 when the last confirmation of the password is older than the timeout.
     */
    public static function ensure(): void
    {
        $confirmedAt = (int) session('auth.password_confirmed_at', 0);

        if (time() - $confirmedAt > (int) config('identity.confirmation_timeout')) {
            abort(423, 'Password confirmation required.');
        }
    }
}
