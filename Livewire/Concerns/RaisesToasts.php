<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire\Concerns;

/**
 * A message that the user sees after an action, in the toast region of the layout. The region is kept when the user navigates, so a message that is
 * raised just before a redirect is still shown on the next screen.
 */
trait RaisesToasts
{
    protected function toast(string $title, string $message, string $variant = 'success'): void
    {
        $this->dispatch('studeo:toast', variant: $variant, title: $title, message: $message, duration: 5000);
    }
}
