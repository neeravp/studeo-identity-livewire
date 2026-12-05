<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire\Concerns;

use Closure;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Studeo\Identity\Support\Availability;

/**
 * The answer of a live check of a screen: the state that an Action of Identity gives, or `throttled` with the seconds to wait when the named limiter
 * of the Action refuses.
 */
trait AnswersChecks
{
    /**
     * @param  Closure(): Availability  $check
     * @return array{state: string, retry?: int}
     */
    protected function stateOf(Closure $check): array
    {
        try {
            return ['state' => $check()->value];
        } catch (ThrottleRequestsException $refused) {
            return ['state' => 'throttled', 'retry' => (int) ($refused->getHeaders()['Retry-After'] ?? 60)];
        }
    }
}
