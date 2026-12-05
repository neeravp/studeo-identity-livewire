<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Route;
use Livewire\Attributes\Locked;
use Studeo\Identity\Actions\DeleteRoleAction;
use Studeo\Identity\Actions\ListRolesAction;
use Studeo\Identity\Actions\ShowRoleAction;
use Studeo\Identity\Exceptions\OwnerRoleDefinitionException;
use Studeo\Identity\Exceptions\RoleInUseException;
use Studeo\Identity\Exceptions\RoleNotFoundException;
use Studeo\Identity\Models\Role;
use Studeo\Identity\Screens;

/**
 * The screen `admin.roles.show`: one role, read only, for the Owner and the Global Admin. The role is the route parameter, kept in a locked property
 * (the client never writes it) and looked up again at every request (a role that is gone is a 404). Edit and Delete are drawn only for an actor who
 * may define that role (`ActorTier`); the Action decides again, an update of an open page is refused with 403 by the hook `hydrate` when the actor may not define the role, and a refusal (a role that is held, the default role, the owner role, a tier above
 * the actor's) is a danger toast with the text of Identity. The delete asks for the password confirmation, then takes an attempt of the limiter
 * `admin`, and leaves for the screen that the contract names.
 */
#[ScreenTitle('identity-livewire::roles.show_title')]
final class AdminRoleShow extends AccountScreen
{
    #[Locked]
    public string $slug = '';

    public function mount(string $role): void
    {
        $this->slug = $role;
        $this->target();
    }

    /**
     * Every update of an open page is for an actor who may define the role (the only update is the delete): anyone else, a role that became one that
     * the actor may not define, and the owner role are refused with 403 before the method runs.
     */
    public function hydrate(): void
    {
        abort_unless($this->standing()->mayDefine(app(ShowRoleAction::class)($this->user(), $this->target())), 403);
    }

    #[RequiresConfirmation]
    #[Throttled('admin')]
    public function destroy(DeleteRoleAction $delete): void
    {
        $role = $this->target();
        $name = $role->name;

        try {
            $delete($this->user(), $role);
        } catch (AuthorizationException|OwnerRoleDefinitionException|RoleInUseException|RoleNotFoundException $refused) {
            $this->toast(__('identity-livewire::roles.refused_title'), $refused->getMessage(), 'danger');

            return;
        }

        $this->toast(__('identity-livewire::roles.deleted_title'), __('identity-livewire::roles.deleted', ['name' => $name]));
        $this->redirect(Screens::path((string) Screens::then('admin.roles.show', 'destroy')), navigate: true);
    }

    protected function screenView(): string
    {
        return 'identity-livewire::screens.admin-role-show';
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $role = app(ShowRoleAction::class)($this->user(), $this->target());
        $standing = $this->standing();
        $edit = Screens::name('admin.roles.edit');

        return [
            'role' => $role,
            'mayDefine' => $standing->mayDefine($role),
            'editHref' => Route::has($edit) ? route($edit, ['role' => $role->slug]) : null,
        ];
    }

    private function standing(): ActorTier
    {
        return ActorTier::of($this->user(), app(ListRolesAction::class)($this->user()));
    }

    private function target(): Role
    {
        return Role::query()->forSlug($this->slug)->first() ?? abort(404);
    }
}
