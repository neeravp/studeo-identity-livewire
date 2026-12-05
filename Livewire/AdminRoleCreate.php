<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Route;
use Livewire\Attributes\Renderless;
use Studeo\Identity\Actions\CheckRoleSlugAvailabilityAction;
use Studeo\Identity\Actions\CreateRoleAction;
use Studeo\Identity\Actions\ListRolesAction;
use Studeo\Identity\Data\CreateRoleInput;
use Studeo\Identity\Exceptions\OwnerRoleDefinitionException;
use Studeo\Identity\Exceptions\UnknownRoleDomainException;
use Studeo\Identity\Screens;
use Studeo\IdentityLivewire\Livewire\Concerns\AnswersChecks;

/**
 * The screen `admin.roles.create`: a name, a slug that is checked as it is typed (`CheckRoleSlugAvailabilityAction`), a description, a tier and a domain.
 * The select of tiers offers only the tiers that the actor may define (`ActorTier`), the domain field is drawn only for the tiers that take a domain and
 * offers the domains of the abilities that Identity lists; none of them is trusted when it comes back: `CreateRoleAction` checks the tier, the domain and
 * the rules again. A rule of a field is an error at that field, any other refusal a danger toast with the text of Identity. Saving asks for the password
 * confirmation and takes an attempt of the limiter `admin`.
 */
#[ScreenTitle('identity-livewire::roles.create_title')]
final class AdminRoleCreate extends AccountScreen
{
    use AnswersChecks;

    public string $name = '';

    public string $slug = '';

    public string $description = '';

    public string $tier = 'ordinary';

    public string $domain = '';

    #[RequiresConfirmation]
    #[Throttled('admin')]
    public function save(CreateRoleAction $create): void
    {
        try {
            $role = $create($this->user(), CreateRoleInput::fromValidated([
                'name' => $this->name,
                'slug' => $this->slug,
                'description' => $this->description,
                'tier' => $this->tier,
                'domain' => RoleTiers::takesDomain($this->tier) ? $this->domain : null,
            ]));
        } catch (AuthorizationException|OwnerRoleDefinitionException|UnknownRoleDomainException $refused) {
            $this->toast(__('identity-livewire::roles.refused_title'), $refused->getMessage(), 'danger');

            return;
        }

        $this->toast(__('identity-livewire::roles.created_title'), __('identity-livewire::roles.created', ['name' => $role->name]));

        $this->redirect($this->nextUrl($role->slug), navigate: true);
    }

    /**
     * The screen that Identity names after a creation (the page of the role), with the role only where the route takes one.
     */
    private function nextUrl(string $slug): string
    {
        $next = Screens::name((string) Screens::then('admin.roles.create', 'store'));

        if (! Route::has($next)) {
            return Screens::path('admin.roles.index');
        }

        $takesARole = in_array('role', Route::getRoutes()->getByName($next)?->parameterNames() ?? [], true);

        return route($next, $takesARole ? ['role' => $slug] : []);
    }

    /**
     * Whether a slug is free, as the Action that saves it would say.
     *
     * @return array{state: string, retry?: int}
     */
    #[Renderless]
    public function checkSlug(string $slug, CheckRoleSlugAvailabilityAction $check): array
    {
        return $this->stateOf(fn () => $check($this->user(), $slug));
    }

    protected function screenView(): string
    {
        return 'identity-livewire::screens.admin-role-create';
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $standing = ActorTier::of($this->user(), app(ListRolesAction::class)($this->user()));

        return [
            'tiers' => $standing->tiers(),
            'domains' => RoleTiers::domains($this->user()),
            'takesDomain' => RoleTiers::takesDomain($this->tier),
        ];
    }
}
