<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Studeo\Identity\Actions\HandOverAdministratorAction;
use Studeo\Identity\Actions\ListUsersAction;
use Studeo\Identity\Actions\ShowUserAction;
use Studeo\Identity\Data\AdminUserListItemData;
use Studeo\Identity\Data\UserListInput;
use Studeo\Identity\Screens;
use Studeo\Identity\Support\OwnerRole;
use Studeo\Identity\Support\UserKey;
use Studeo\Identity\Support\UserListLimits;

/**
 * The screen `owner.handover.show`: the Owner gives the owner role to another user and stops being the Owner. The users who can receive it are
 * chosen from a list that the screen reads from `ListUsersAction` (active users, the first page, narrowed by a search) and keeps only those whom
 * Identity would accept (verified, not the Owner); the choice is never typed, and the Action checks the target again. The hand-over cannot be
 * undone by the administrator, so it asks for the tick that they understand, the password confirmation and an attempt of the limiter `admin`. After it
 * the user holds no owner role, so the screen leaves for the one that the contract names, and the next update of the open page is refused by the
 * guard of the screen of the Owner.
 */
#[ScreenTitle('identity-livewire::admin.handover_title')]
final class OwnerHandover extends AccountScreen
{
    public string $search = '';

    #[Url(as: 'user', except: '')]
    public string $target = '';

    public bool $understood = false;

    #[RequiresConfirmation]
    #[Throttled('admin')]
    public function handOver(HandOverAdministratorAction $handOver): void
    {
        $this->validate(
            ['target' => 'required', 'understood' => 'accepted'],
            ['target.required' => __('identity-livewire::admin.handover_target_required'), 'understood.accepted' => __('identity-livewire::admin.handover_understood_required')],
        );

        $heir = UserKey::find($this->target);

        if ($heir === null) {
            $this->addError('target', __('identity-livewire::admin.handover_target_gone'));

            return;
        }

        $handOver($this->user(), $heir);

        $this->toast(__('identity-livewire::admin.handover_done_title'), __('identity-livewire::admin.handover_done', ['name' => (string) $heir->getAttribute('name')]));
        $this->redirect(Screens::path((string) Screens::then('owner.handover.show', 'store')), navigate: true);
    }

    protected function screenView(): string
    {
        return 'identity-livewire::screens.owner-handover';
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $found = $this->listing();
        $ownerRole = app(OwnerRole::class)->slug();

        $candidates = array_values(array_filter(
            $found['rows'],
            fn (AdminUserListItemData $row): bool => HandOverHeir::accepts($row, $ownerRole, $this->actorKey()),
        ));
        $candidates = $this->withChosen($candidates, $ownerRole);

        return ['candidates' => $candidates, 'truncated' => $found['total'] > count($found['rows'])];
    }

    private function actorKey(): string
    {
        return (string) $this->user()->getKey();
    }

    /**
     * The user that the address or the select names is offered even when the list (a hundred, narrowed by the search) does not hold them, if they
     * can receive the role; a key that names nobody, or somebody who cannot receive it, adds nothing.
     *
     * @param  list<AdminUserListItemData>  $candidates
     * @return list<AdminUserListItemData>
     */
    private function withChosen(array $candidates, string $ownerRole): array
    {
        $chosen = $this->chosenWho($ownerRole);

        if ($chosen === null) {
            return $candidates;
        }

        $others = array_filter($candidates, fn (AdminUserListItemData $row): bool => $row->id !== $chosen->id);

        return [$chosen, ...array_values($others)];
    }

    private function chosenWho(string $ownerRole): ?AdminUserListItemData
    {
        $chosen = $this->chosen();

        if ($chosen === null) {
            return null;
        }

        return HandOverHeir::accepts($chosen, $ownerRole, $this->actorKey()) ? $chosen : null;
    }

    private function chosen(): ?AdminUserListItemData
    {
        $user = UserKey::find($this->target);

        if ($user === null) {
            return null;
        }

        try {
            return app(ShowUserAction::class)($this->user(), $user);
        } catch (AuthorizationException) {
            return null;
        }
    }

    private function isSearchable(string $search): bool
    {
        return mb_strlen($search) >= UserListLimits::MINIMUM_SEARCH_LENGTH;
    }

    /**
     * @return array{rows: list<AdminUserListItemData>, total: int}
     */
    private function listing(): array
    {
        $search = mb_substr(trim($this->search), 0, UserListLimits::MAXIMUM_SEARCH_LENGTH);

        try {
            $users = app(ListUsersAction::class)($this->user(), UserListInput::fromValidated([
                'page' => 1,
                'per_page' => UserListLimits::MAXIMUM_PER_PAGE,
                'sort' => 'name',
                'status' => 'active',
                'q' => $this->isSearchable($search) ? $search : null,
            ]));
        } catch (ValidationException) {
            return ['rows' => [], 'total' => 0];
        }

        return ['rows' => array_values($users->items()), 'total' => $users->total()];
    }
}
