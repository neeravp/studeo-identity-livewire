<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire\Concerns;

use Livewire\Attributes\Renderless;
use Studeo\Identity\Rules\PasswordRules;

/**
 * The live feedback of a screen that asks for a new password: the list of the requirements of Identity for the checklist and the answer of the live
 * check (the list and the answer both come from the rules of Identity, decision 186). The check is `Renderless`: no state of the page is kept or sent
 * back, so a password never reaches the snapshot of the page.
 */
trait ChecksPasswords
{
    /**
     * @return list<array{rule: 'length'|'letters'|'numbers'|'symbols', min: int|null}>
     */
    protected function passwordRequirements(): array
    {
        return app(PasswordRules::class)->requirements();
    }

    /**
     * Which requirements of Identity a password meets; nothing about it is kept or sent back.
     *
     * @return array{state: string, met: array<string, bool>}
     */
    #[Renderless]
    public function checkPassword(string $password, PasswordRules $rules): array
    {
        $met = $rules->evaluate($password);

        return ['state' => in_array(false, $met, true) ? 'incomplete' : 'ok', 'met' => $met];
    }
}
