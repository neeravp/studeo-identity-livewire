<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Livewire\Attributes\Renderless;
use Studeo\Identity\Actions\CheckUsernameAvailabilityAction;
use Studeo\Identity\Actions\ShowProfileAction;
use Studeo\Identity\Actions\UpdateUsernameAction;
use Studeo\Identity\Support\UserProfileAllocator;
use Studeo\IdentityLivewire\Livewire\Concerns\AnswersChecks;
use Studeo\IdentityLivewire\Livewire\Concerns\RequiresPasswordConfirmation;

/**
 * The screen `account.username.edit`. Changing the username is sensitive: the route asks for the confirmation, and so does every update request
 * (the dialog opens, and the action that was stopped runs again). The live check is the Action of Identity, under its named limiter.
 */
#[ScreenTitle('identity-livewire::account.username_title')]
final class Username extends AccountScreen
{
    use AnswersChecks;
    use RequiresPasswordConfirmation;

    public string $username = '';

    public string $current = '';

    public function mount(UserProfileAllocator $allocator, ShowProfileAction $show): void
    {
        $user = $this->user();

        $allocator->ensureFor($user);

        $this->current = $show($user, $user)->username;
        $this->username = $this->current;
    }

    #[Throttled('username_change')]
    public function save(UpdateUsernameAction $update): void
    {
        $user = $this->user();

        $update($user, $user, $this->username);

        $this->current = trim(mb_strtolower($this->username));
        $this->username = $this->current;

        $this->toast(__('identity-livewire::account.saved_title'), __('identity-livewire::account.username_saved'));
    }

    /**
     * Whether a name can be taken, as the Action that changes it would say.
     *
     * @return array{state: string, retry?: int}
     */
    #[Renderless]
    public function checkUsername(string $username, CheckUsernameAvailabilityAction $check): array
    {
        $user = $this->user();

        return $this->stateOf(fn () => $check($user, $user, $username));
    }

    protected function screenView(): string
    {
        return 'identity-livewire::screens.username';
    }
}
