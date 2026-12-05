<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Livewire\Attributes\Renderless;
use Studeo\Identity\Actions\CheckEmailAvailabilityAction;
use Studeo\IdentityLivewire\Livewire\Concerns\AnswersChecks;
use Studeo\IdentityLivewire\Livewire\Concerns\ChecksPasswords;

/**
 * The screen `register`. The form is an ordinary post to the route of Fortify (decision 2, decision 20): Fortify and Identity register the user and sign
 * them in. The checks only give feedback while the user types: they are `Renderless` (no state of the page is kept or sent back, so a password never
 * reaches the snapshot of the page) and use nothing but what Identity makes public (decision 4).
 */
#[ScreenTitle('identity-livewire::register.title')]
final class Register extends Screen
{
    use AnswersChecks;
    use ChecksPasswords;

    protected function screenView(): string
    {
        return 'identity-livewire::screens.register';
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        return ['requirements' => $this->passwordRequirements()];
    }

    /**
     * Whether an address is free, by the Action of Identity (the same rules as the Action that saves it, under its named limiter).
     *
     * @return array{state: string, retry?: int}
     */
    #[Renderless]
    public function checkEmail(string $email, CheckEmailAvailabilityAction $check): array
    {
        return $this->stateOf(fn () => $check($email));
    }
}
