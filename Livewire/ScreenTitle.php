<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Attribute;
use Livewire\Attributes\Title;

/**
 * The title attribute of Livewire with a translation key instead of a text. Livewire builds an attribute when it renders the page, so the text is
 * translated then, in the language of the request.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final class ScreenTitle extends Title
{
    public function __construct(string $key)
    {
        parent::__construct((string) __($key));
    }
}
