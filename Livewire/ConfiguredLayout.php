<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Attribute;
use Livewire\Attributes\Layout;

/**
 * The layout attribute of Livewire with the view that the key `layout` of the configuration names. Livewire builds an attribute when it renders the
 * page, so the key is read then and a host that sets it in its own configuration is obeyed.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final class ConfiguredLayout extends Layout
{
    public function __construct()
    {
        parent::__construct(config('identity-livewire.layout'));
    }
}
