<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Livewire\Attributes\Renderless;
use Studeo\Identity\Actions\CheckEmailAvailabilityAction;
use Studeo\Identity\Actions\ShowProfileAction;
use Studeo\Identity\Actions\UpdateAccountDetailsAction;
use Studeo\Identity\Data\UpdateAccountDetailsInput;
use Studeo\Identity\Support\UserProfileAllocator;
use Studeo\IdentityLivewire\Livewire\Concerns\AnswersChecks;

/**
 * The screen `account.email.edit`. A new address is not taken at once: Identity keeps it as a pending change and mails a link to the new address (and a
 * link to cancel to the old one), so the screen shows what is pending. The live check is the Action of Identity, under its named limiter.
 */
#[ScreenTitle('identity-livewire::account.email_title')]
final class Email extends AccountScreen
{
    use AnswersChecks;

    public string $email = '';

    public string $current = '';

    public bool $verified = false;

    public ?string $pending = null;

    public function mount(UserProfileAllocator $allocator, ShowProfileAction $show): void
    {
        $allocator->ensureFor($this->user());

        $this->load($show);
    }

    #[Throttled('account_update')]
    public function save(UpdateAccountDetailsAction $details, ShowProfileAction $show): void
    {
        $user = $this->user();

        $details($user, $user, UpdateAccountDetailsInput::fromValidated(['email' => $this->email]));

        $this->load($show);
        $this->toast(__('identity-livewire::account.email_sent_title'), __('identity-livewire::account.email_sent', ['address' => (string) $this->pending]));
    }

    /**
     * Whether an address is free, as the Action that saves it would say (the own address is `unchanged`).
     *
     * @return array{state: string, retry?: int}
     */
    #[Renderless]
    public function checkEmail(string $email, CheckEmailAvailabilityAction $check): array
    {
        $user = $this->user();

        return $this->stateOf(fn () => $check($email, $user));
    }

    protected function screenView(): string
    {
        return 'identity-livewire::screens.email';
    }

    private function load(ShowProfileAction $show): void
    {
        $user = $this->user();
        $data = $show($user, $user);

        $this->current = $data->email;
        $this->verified = $data->emailVerified;
        $this->pending = $data->pendingEmail?->address;
        $this->email = $this->pending ?? $this->current;
    }
}
