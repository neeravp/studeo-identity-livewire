<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Attribute;
use Closure;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Livewire\Component;
use Livewire\Features\SupportAttributes\Attribute as LivewireAttribute;
use Studeo\Identity\Support\ActionLimit;

/**
 * The limit of an action of a screen. A Livewire update request does not pass the route that Identity throttles for the same action, so the method takes
 * the attempt itself, from the named limiter of that route (`ActionLimit`), before it runs. When the limiter refuses, the method does not run: the user
 * sees a message with the seconds to wait, and the properties that the attribute names (the passwords) are emptied. Everything else that the user typed stays.
 */
#[Attribute(Attribute::TARGET_METHOD)]
final class Throttled extends LivewireAttribute
{
    /**
     * @param  list<string>  $clears  The properties that a refused call empties.
     */
    public function __construct(
        private readonly string $limit,
        private readonly array $clears = [],
    ) {}

    /**
     * @param  array<int|string, mixed>  $parameters
     */
    public function call(array $parameters, Closure $returnEarly): void
    {
        if (! self::attempt($this->component, $this->limit, $this->clears)) {
            $returnEarly();
        }
    }

    /**
     * Takes the attempt from the limiter and tells whether the method may run. A lifecycle hook (`updatedAvatar`) is not a call of the client, so Livewire
     * does not read the attribute on it: the hook asks here, and gets the same refusal.
     *
     * @param  list<string>  $clears
     */
    public static function attempt(Component $component, string $limit, array $clears = []): bool
    {
        try {
            app(ActionLimit::class)->consume($limit);
        } catch (ThrottleRequestsException $refused) {
            self::refuse($component, (int) ($refused->getHeaders()['Retry-After'] ?? 60), $clears);

            return false;
        }

        return true;
    }

    /**
     * @param  list<string>  $clears
     */
    private static function refuse(Component $component, int $seconds, array $clears): void
    {
        // `reset()` without names would reset every public property: a refusal keeps what the user typed, except what the attribute names.
        if ($clears !== []) {
            $component->reset(...$clears);
        }

        $component->dispatch(
            'studeo:toast',
            variant: 'danger',
            title: __('identity-livewire::account.throttled_title'),
            message: __('identity-livewire::account.throttled_action', ['seconds' => $seconds]),
            duration: 5000,
        );
    }
}
