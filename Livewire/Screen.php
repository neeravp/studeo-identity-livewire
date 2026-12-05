<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * The base of every screen: it is shown in the layout that the configuration names (the key `layout`), so that a host replaces the shell in one
 * place. A screen names its view and the data of the view; it never names a layout.
 */
#[ConfiguredLayout]
abstract class Screen extends Component
{
    /**
     * The name of the view of the screen.
     *
     * @return view-string
     */
    abstract protected function screenView(): string;

    /**
     * The data of the view.
     *
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        return [];
    }

    public function render(): View
    {
        return view($this->screenView(), $this->screenData());
    }
}
