<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Livewire\Attributes\Locked;
use Studeo\Identity\Actions\AssignRoleAction;
use Studeo\Identity\Actions\RevokeRoleAction;
use Studeo\Identity\Actions\ShowAssignmentTargetAction;
use Studeo\Identity\Data\AssignableRoleData;
use Studeo\Identity\Data\AssignmentTargetData;
use Studeo\Identity\Events\UserRoleAssigned;
use Studeo\Identity\Events\UserRoleRevoked;
use Studeo\Identity\Exceptions\LastOwnerException;
use Studeo\Identity\Exceptions\RoleNotFoundException;
use Studeo\Identity\Screens;
use Studeo\Identity\Support\UserKey;

/**
 * The screen `users.roles.edit`: the roles of one user. The roles on offer are those of `ListAssignableRolesAction` (through
 * `ShowAssignmentTargetAction`, which also names the user and says which roles they hold), one checkbox each, the held ones ticked; the owner role is
 * never offered and so never taken away, and a role that the actor may not give is not drawn. Saving gives the roles that were ticked and takes away the
 * ones that were not (`AssignRoleAction`, `RevokeRoleAction`), all or nothing, and the events of the Actions are dispatched only after the commit (`Event::defer`), so a rolled-back change tells no listener. The slugs are never trusted: the ticked ones must all be in the list that
 * Identity returns for this actor at this moment, else the field has an error and nothing changes. The user is the route parameter in a locked property,
 * looked up again at every request; the page is refused (403) when the Gate of Identity does not let the actor change this user's roles.
 */
#[ScreenTitle('identity-livewire::roles.user_title')]
final class UserRoles extends AccountScreen
{
    #[Locked]
    public string $userId = '';

    /**
     * @var list<string>
     */
    public array $roles = [];

    public function mount(string $user): void
    {
        $this->userId = $user;
        $this->roles = $this->ticked($this->describe());
    }

    #[RequiresConfirmation]
    #[Throttled('admin')]
    public function save(AssignRoleAction $assign, RevokeRoleAction $revoke): void
    {
        $target = $this->describe();

        if ($this->isForged($this->offeredSlugs($target))) {
            $this->addError('roles', __('identity-livewire::roles.user_not_offered'));

            return;
        }

        try {
            Event::defer(fn () => DB::transaction(fn () => $this->apply($target, $assign, $revoke)), [UserRoleAssigned::class, UserRoleRevoked::class]);
        } catch (AuthorizationException|RoleNotFoundException|LastOwnerException $refused) {
            $this->toast(__('identity-livewire::roles.refused_title'), $refused->getMessage(), 'danger');
            $this->roles = $this->ticked($this->describe());

            return;
        }

        $this->toast(__('identity-livewire::roles.user_saved_title'), __('identity-livewire::roles.user_saved', ['name' => $target->name]));
        $this->roles = $this->ticked($this->describe());
    }

    protected function screenView(): string
    {
        return 'identity-livewire::screens.user-roles';
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $target = $this->describe();
        $show = Screens::name('admin.users.show');

        return [
            'target' => $target,
            'fixed' => array_values(array_diff($target->held, $this->offeredSlugs($target))),
            'backHref' => $this->canGoBack($show) ? route($show, ['user' => $target->id]) : null,
        ];
    }

    private function canGoBack(string $show): bool
    {
        return Route::has($show) && Gate::allows('identity.manage-roles');
    }

    /**
     * Gives the roles that were ticked and are not held, after taking away the offered roles that are held and were not ticked.
     */
    private function apply(AssignmentTargetData $target, AssignRoleAction $assign, RevokeRoleAction $revoke): void
    {
        $user = $this->subject();
        $changeable = array_intersect($target->held, $this->offeredSlugs($target));

        foreach (array_diff($changeable, $this->roles) as $slug) {
            $revoke($this->user(), $user, $slug);
        }

        foreach (array_diff($this->roles, $target->held) as $slug) {
            $assign($this->user(), $user, $slug);
        }
    }

    /**
     * @return list<string>
     */
    private function ticked(AssignmentTargetData $target): array
    {
        return array_values(array_intersect($target->held, $this->offeredSlugs($target)));
    }

    /**
     * @return list<string>
     */
    private function offeredSlugs(AssignmentTargetData $target): array
    {
        return array_map(fn (AssignableRoleData $role): string => $role->slug, $target->assignable);
    }

    /**
     * @param  list<string>  $offered
     */
    private function isForged(array $offered): bool
    {
        return array_filter($this->roles, fn (mixed $slug): bool => ! is_string($slug) || ! in_array($slug, $offered, true)) !== [];
    }

    /**
     * The user, their held roles and the roles that this actor may give; the page is refused when the Gate of Identity refuses.
     */
    private function describe(): AssignmentTargetData
    {
        try {
            return app(ShowAssignmentTargetAction::class)($this->user(), $this->subject());
        } catch (AuthorizationException) {
            abort(403);
        }
    }

    private function subject(): Model
    {
        return UserKey::find($this->userId) ?? abort(404);
    }
}
