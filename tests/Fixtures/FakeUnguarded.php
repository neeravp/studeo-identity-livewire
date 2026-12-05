<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests\Fixtures;

use Studeo\IdentityLivewire\Livewire\Screen;

/**
 * A screen without the guard: provided under the key of a sensitive screen, the walker of the tests must find it.
 */
final class FakeUnguarded extends Screen
{
    /**
     * @return view-string
     */
    protected function screenView(): string
    {
        return 'fixtures::screen';
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        return ['text' => 'unguarded'];
    }
}
