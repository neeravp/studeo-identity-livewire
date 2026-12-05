<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Attributes\Locked;
use Studeo\Identity\Actions\ListAbilitiesAction;
use Studeo\Identity\Actions\ListRolesAction;
use Studeo\Identity\Actions\ShowRoleAction;
use Studeo\Identity\Actions\SyncRoleAbilitiesAction;
use Studeo\Identity\Actions\UpdateRoleAction;
use Studeo\Identity\Data\RoleData;
use Studeo\Identity\Data\UpdateRoleInput;
use Studeo\Identity\Exceptions\AbilityNotMappableException;
use Studeo\Identity\Exceptions\OwnerRoleDefinitionException;
use Studeo\Identity\Exceptions\UnknownRoleDomainException;
use Studeo\Identity\Models\Role;
use Studeo\Identity\Screens;
use Studeo\Identity\Support\AbilityDomain;

/**
 * The screen `admin.roles.edit`, in two forms: the details of a role (name, description, tier, domain; `UpdateRoleAction`) and its abilities (one
 * checkbox each; `SyncRoleAbilitiesAction`). It is for an actor who may define that role (`ActorTier`; the owner role never): for anyone else the page
 * answers 403 on the first load and, through the hook `hydrate`, before any update runs. The role is the route parameter in a locked property. The
 * abilities are chosen from the list that `ListAbilitiesAction` gives, narrowed to the domain of the role when it has one; a name that is not in it
 * is an error at the field and the Action checks it again. A rule of a field is an error at that field, any other refusal a danger toast with the text
 * of Identity. Both methods ask for the password confirmation, then take an attempt of the limiter `admin`, and leave for the screen that the contract names.
 */
#[ScreenTitle('identity-livewire::roles.edit_title')]
final class AdminRoleEdit extends AccountScreen
{
    #[Locked]
    public string $slug = '';

    public string $name = '';

    public string $description = '';

    public string $tier = 'ordinary';

    public string $domain = '';

    /**
     * @var list<string>
     */
    public array $abilities = [];

    public function mount(string $role): void
    {
        $this->slug = $role;
        $data = $this->definable();

        $this->name = $data->name;
        $this->description = (string) $data->description;
        $this->tier = $data->tier;
        $this->domain = (string) $data->domain;
        // An ability that the catalogue no longer lists has no checkbox, so it starts unticked and a save drops it.
        $this->abilities = array_values(array_intersect($data->abilities, $this->offered()));
    }

    public function hydrate(): void
    {
        $this->definable();
    }

    #[RequiresConfirmation]
    #[Throttled('admin')]
    public function saveDetails(UpdateRoleAction $update): void
    {
        $input = UpdateRoleInput::fromValidated([
            'name' => $this->name,
            'description' => $this->description,
            'tier' => $this->tier,
            'domain' => RoleTiers::takesDomain($this->tier) ? $this->domain : null,
        ]);

        try {
            $update($this->user(), $this->target(), $input);
        } catch (AuthorizationException|OwnerRoleDefinitionException|UnknownRoleDomainException|AbilityNotMappableException $refused) {
            $this->toast(__('identity-livewire::roles.refused_title'), $refused->getMessage(), 'danger');

            return;
        }

        $this->saved();
    }

    #[RequiresConfirmation]
    #[Throttled('admin')]
    public function saveAbilities(SyncRoleAbilitiesAction $sync): void
    {
        if ($this->isForged($this->offered())) {
            $this->addError('abilities', __('identity-livewire::roles.abilities_not_offered'));

            return;
        }

        try {
            $sync($this->user(), $this->target(), array_values(array_unique($this->abilities)));
        } catch (AuthorizationException|OwnerRoleDefinitionException|AbilityNotMappableException $refused) {
            $this->toast(__('identity-livewire::roles.refused_title'), $refused->getMessage(), 'danger');

            return;
        }

        $this->saved();
    }

    protected function screenView(): string
    {
        return 'identity-livewire::screens.admin-role-edit';
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $role = $this->definable();

        return [
            'role' => $role,
            'tiers' => ActorTier::of($this->user(), app(ListRolesAction::class)($this->user()))->tiers(),
            'domains' => RoleTiers::domains($this->user()),
            'takesDomain' => RoleTiers::takesDomain($this->tier),
            'offered' => $this->offered(),
        ];
    }

    private function saved(): void
    {
        $this->toast(__('identity-livewire::roles.saved_title'), __('identity-livewire::roles.saved', ['name' => $this->target()->name]));
        $this->redirect(route(Screens::name((string) Screens::then('admin.roles.edit', 'update')), ['role' => $this->slug]), navigate: true);
    }

    /**
     * The role as Identity shows it, for an actor who may define it: anyone else, and the owner role, is refused with 403.
     */
    private function definable(): RoleData
    {
        $data = app(ShowRoleAction::class)($this->user(), $this->target());

        abort_unless(ActorTier::of($this->user(), app(ListRolesAction::class)($this->user()))->mayDefine($data), 403);

        return $data;
    }

    private function target(): Role
    {
        return Role::query()->forSlug($this->slug)->first() ?? abort(404);
    }

    /**
     * The abilities that the form offers: those that Identity lists, and of the domain of the role when it has one.
     *
     * @return list<string>
     */
    private function offered(): array
    {
        $domain = $this->target()->domain;

        return array_values(array_filter(
            app(ListAbilitiesAction::class)($this->user()),
            fn (string $ability): bool => AbilityDomain::fits($domain, $ability),
        ));
    }

    /**
     * @param  list<string>  $offered
     */
    private function isForged(array $offered): bool
    {
        return array_filter($this->abilities, fn (mixed $ability): bool => ! is_string($ability) || ! in_array($ability, $offered, true)) !== [];
    }
}
