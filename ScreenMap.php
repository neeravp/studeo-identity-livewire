<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire;

use InvalidArgumentException;
use Studeo\Identity\Screens;
use Studeo\IdentityLivewire\Livewire\Screen;

/**
 * The screens that are provided, checked against the contract of Identity: a key that `Screens` does not know is refused.
 */
final class ScreenMap
{
    /**
     * @param  array<string, class-string<Screen>>  $components
     */
    public function __construct(private readonly array $components)
    {
        foreach (array_keys($components) as $key) {
            if (! array_key_exists($key, Screens::all())) {
                throw new InvalidArgumentException("Unknown screen [{$key}].");
            }
        }
    }

    /**
     * @return array<string, class-string<Screen>>
     */
    public function components(): array
    {
        return $this->components;
    }

    public function provides(string $key): bool
    {
        return array_key_exists($key, $this->components);
    }
}
