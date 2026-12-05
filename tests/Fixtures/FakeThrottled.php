<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests\Fixtures;

use Studeo\IdentityLivewire\Livewire\Screen;

/**
 * A screen on a route that carries a throttle of its own (the contract has none; the route is made by the test provider).
 */
final class FakeThrottled extends Screen
{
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
