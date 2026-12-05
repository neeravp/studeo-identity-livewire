<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests\Fixtures;

use Studeo\IdentityLivewire\Livewire\Concerns\RequiresPasswordConfirmation;
use Studeo\IdentityLivewire\Livewire\Screen;

/**
 * A sensitive screen (the contract requires the password confirmation for it) that carries the guard.
 */
final class FakeSensitive extends Screen
{
    use RequiresPasswordConfirmation;

    public int $count = 0;

    public function increment(): void
    {
        $this->count++;
    }

    /**
     * @return view-string
     */
    protected function screenView(): string
    {
        return 'fixtures::counter';
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        return ['count' => $this->count];
    }
}
