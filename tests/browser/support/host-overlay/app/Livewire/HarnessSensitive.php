<?php

namespace App\Livewire;

use Livewire\Attributes\Layout;
use Livewire\Component;
use Studeo\IdentityLivewire\Livewire\Concerns\RequiresPasswordConfirmation;

// Harness only: a page that needs a recent confirmation of the password, as the account screens of Cycle 3 will.
#[Layout('components.layouts.harness')]
class HarnessSensitive extends Component
{
    use RequiresPasswordConfirmation;

    public int $count = 0;

    public function increment(): void
    {
        $this->count++;
    }

    public function render()
    {
        return view('livewire.harness-sensitive');
    }
}
