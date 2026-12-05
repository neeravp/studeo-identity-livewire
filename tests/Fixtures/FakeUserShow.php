<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests\Fixtures;

use Studeo\IdentityLivewire\Livewire\Screen;

final class FakeUserShow extends Screen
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
        return ['text' => 'fake user'];
    }
}
