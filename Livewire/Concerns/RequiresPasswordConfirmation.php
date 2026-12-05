<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire\Concerns;

use Studeo\IdentityLivewire\Livewire\RequiresConfirmation;

/**
 * The guard of a sensitive screen on every update request. The route of the screen asks for the confirmation when the page is first loaded
 * (`password.confirm` from `Screens::middleware`); an update request of Livewire is a POST to Livewire's own route, and the confirmation middleware
 * as persistent middleware does not stop a request that asks for JSON, so the component checks the confirmation itself, whatever the request
 * asks for. The check is the one of the framework's middleware: the time of the last confirmation is in the session, the timeout is the key
 * `confirmation_timeout` of Identity.
 */
trait RequiresPasswordConfirmation
{
    public function hydrateRequiresPasswordConfirmation(): void
    {
        RequiresConfirmation::ensure();
    }
}
