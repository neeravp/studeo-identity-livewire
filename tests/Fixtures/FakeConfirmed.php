<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests\Fixtures;

use Studeo\IdentityLivewire\Livewire\RequiresConfirmation;
use Studeo\IdentityLivewire\Livewire\Screen;
use Studeo\IdentityLivewire\Livewire\Throttled;

/**
 * A screen of which one method reads (no confirmation) and one changes something (the attribute asks for the confirmation, before the limiter).
 */
final class FakeConfirmed extends Screen
{
    public int $read = 0;

    public int $changed = 0;

    /**
     * How often `change` ran in this process: a stopped request leaves no component to read, so the test counts here.
     */
    public static int $runs = 0;

    public function read(): void
    {
        $this->read++;
    }

    #[RequiresConfirmation]
    #[Throttled('sensitive')]
    public function change(): void
    {
        $this->changed++;
        self::$runs++;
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
        return ['count' => $this->changed];
    }
}
