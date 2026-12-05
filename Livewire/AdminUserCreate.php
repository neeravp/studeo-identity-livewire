<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Illuminate\Support\Facades\Route;
use Livewire\Attributes\Renderless;
use Studeo\Identity\Actions\CheckEmailAvailabilityAction;
use Studeo\Identity\Actions\CreateUserAction;
use Studeo\Identity\Actions\ListAssignableRolesAction;
use Studeo\Identity\Data\CreateUserInput;
use Studeo\Identity\Exceptions\InvitationsUnavailableException;
use Studeo\Identity\Exceptions\OwnerRoleException;
use Studeo\Identity\Exceptions\RoleNotFoundException;
use Studeo\Identity\Screens;
use Studeo\IdentityLivewire\Livewire\Concerns\AnswersChecks;

/**
 * The screen `admin.users.create`: a name, an address and the roles that Identity offers to this administrator (`ListAssignableRolesAction`: never a
 * reserved role, and the roles are chosen from that list, not typed). `CreateUserAction` makes the account and mails the invitation; its refusals (a
 * owner role, a role that is gone, invitations that are off) are shown in an alert, and the errors of the rules at the fields. The address is
 * checked live with the Action that the rules of the save share. Saving asks for the password confirmation and takes an attempt of the limiter `admin`.
 */
#[ScreenTitle('identity-livewire::admin.create_title')]
final class AdminUserCreate extends AccountScreen
{
    use AnswersChecks;

    public string $name = '';

    public string $email = '';

    /**
     * @var list<string>
     */
    public array $roles = [];

    public ?string $alert = null;

    #[RequiresConfirmation]
    #[Throttled('admin')]
    public function save(CreateUserAction $create): void
    {
        $this->alert = null;

        try {
            $user = $create($this->user(), CreateUserInput::fromValidated(['name' => $this->name, 'email' => $this->email, 'roles' => $this->roles]));
        } catch (OwnerRoleException) {
            $this->alert = __('identity-livewire::admin.create_role_refused');

            return;
        } catch (RoleNotFoundException) {
            $this->alert = __('identity-livewire::admin.create_role_missing');

            return;
        } catch (InvitationsUnavailableException) {
            $this->alert = __('identity-livewire::admin.invitations_unavailable');

            return;
        }

        $this->toast(__('identity-livewire::admin.created_title'), __('identity-livewire::admin.created', ['address' => (string) $user->getAttribute('email')]));

        $this->redirect($this->nextUrl($user->getKey()), navigate: true);
    }

    /**
     * The screen that Identity names after a creation (the list of users, or the page of the user), with the user only where the route takes one.
     */
    private function nextUrl(mixed $key): string
    {
        $next = Screens::name((string) Screens::then('admin.users.create', 'store'));

        if (! Route::has($next)) {
            return Screens::path('admin.users.index');
        }

        $takesAUser = in_array('user', Route::getRoutes()->getByName($next)?->parameterNames() ?? [], true);

        return route($next, $takesAUser ? ['user' => $key] : []);
    }

    /**
     * Whether an address is free, as the Action that saves it would say.
     *
     * @return array{state: string, retry?: int}
     */
    #[Renderless]
    public function checkEmail(string $email, CheckEmailAvailabilityAction $check): array
    {
        return $this->stateOf(fn () => $check($email));
    }

    protected function screenView(): string
    {
        return 'identity-livewire::screens.admin-user-create';
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        return ['assignable' => app(ListAssignableRolesAction::class)($this->user())];
    }
}
