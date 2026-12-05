<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests\Fixtures;

use Livewire\Component;
use Studeo\IdentityLivewire\Livewire\Throttled;

/**
 * A component with one limited method: it counts how often the method ran, and it holds a typed value that a refused call empties.
 */
final class FakeLimitedComponent extends Component
{
    public string $secret = '';

    public string $kept = '';

    public int $ran = 0;

    public function mount(): void
    {
        $this->secret = 'typed';
        $this->kept = 'also typed';
    }

    #[Throttled('sensitive', clears: ['secret'])]
    public function run(): void
    {
        $this->ran++;
    }

    #[Throttled('sensitive')]
    public function plain(): void
    {
        $this->ran++;
    }

    public function render(): string
    {
        return '<div></div>';
    }
}
