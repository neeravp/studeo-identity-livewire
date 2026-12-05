<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Studeo\Identity\Actions\ChangeUserEmailAction;
use Studeo\Identity\Actions\DeleteUserAction;
use Studeo\Identity\Actions\ListEmailChangesAction;
use Studeo\Identity\Actions\ListRolesAction;
use Studeo\Identity\Actions\ReinstateUserAction;
use Studeo\Identity\Actions\ShowUserAction;
use Studeo\Identity\Actions\SuspendUserAction;
use Studeo\Identity\Data\AdminUserListItemData;
use Studeo\Identity\Data\RoleData;
use Studeo\Identity\Exceptions\LastOwnerException;
use Studeo\Identity\Screens;
use Studeo\Identity\Support\OwnerRole;
use Studeo\Identity\Support\UserKey;

/**
 * The screen `admin.users.show`: one user for the administrator. What the administrator may do comes from the flags of the user that Identity gives
 * (`can`), and every Action checks again. The user of the page is the route parameter, kept in a locked property: the client never writes it. Every
 * method that changes something asks for the password confirmation first and takes an attempt of the limiter after it (`admin`; the change of the
 * address is `sensitive`, as the route of Identity has it). The reasons are optional and checked by the Actions; a refusal of the Action about the user
 * (already suspended, not suspended, a role that cannot be left) is shown in a message and the rules of the fields at the fields. After a deletion the
 * page has nothing to show, so it leaves for the screen that the contract names.
 */
#[ScreenTitle('identity-livewire::admin.show_title')]
final class AdminUserShow extends AccountScreen
{
    #[Locked]
    public string $userId = '';

    public string $reason = '';

    public string $deleteReason = '';

    public string $email = '';

    public function mount(string $user): void
    {
        $this->userId = $user;
        $this->target();
    }

    #[RequiresConfirmation]
    #[Throttled('admin')]
    public function suspend(SuspendUserAction $suspend): void
    {
        $name = $this->nameOf();

        $this->manage(fn () => $suspend($this->user(), $this->target(), $this->reason), __('identity-livewire::admin.show_suspended_title'), __('identity-livewire::admin.show_suspended', ['name' => $name]), 'reason');
    }

    #[RequiresConfirmation]
    #[Throttled('admin')]
    public function reinstate(ReinstateUserAction $reinstate): void
    {
        $name = $this->nameOf();

        $this->manage(fn () => $reinstate($this->user(), $this->target(), $this->reason), __('identity-livewire::admin.show_reinstated_title'), __('identity-livewire::admin.show_reinstated', ['name' => $name]), 'reason');
    }

    #[RequiresConfirmation]
    #[Throttled('admin')]
    public function destroy(DeleteUserAction $delete): void
    {
        $name = $this->nameOf();

        if (! $this->manage(fn () => $delete($this->user(), $this->target(), $this->deleteReason), __('identity-livewire::admin.show_deleted_title'), __('identity-livewire::admin.show_deleted', ['name' => $name]), 'deleteReason', 'reason')) {
            return;
        }

        $this->redirect(Screens::path((string) Screens::then('admin.users.show', 'destroy')), navigate: true);
    }

    #[RequiresConfirmation]
    #[Throttled('sensitive')]
    public function changeEmail(ChangeUserEmailAction $change): void
    {
        $name = $this->nameOf();

        $this->manage(fn () => $change($this->user(), $this->target(), $this->email), __('identity-livewire::admin.show_email_changed_title'), __('identity-livewire::admin.show_email_changed', ['name' => $name]), 'email');
    }

    protected function screenView(): string
    {
        return 'identity-livewire::screens.admin-user-show';
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $person = app(ShowUserAction::class)($this->user(), $this->target());
        $roles = app(ListRolesAction::class)($this->user());

        return [
            'person' => $person,
            'rolesHref' => $this->rolesHref($person),
            'handOverRoute' => $this->handOverRoute($person, $roles),
            'changes' => $person->can->changeEmail ? app(ListEmailChangesAction::class)($this->user(), $this->target()) : [],
        ];
    }

    /**
     * The link to the roles of the user, drawn only when Identity lets this actor change them and the application has the screen.
     */
    private function rolesHref(AdminUserListItemData $person): ?string
    {
        $screen = Screens::name('users.roles.edit');

        return $this->mayChangeRoles($screen) ? route($screen, ['user' => $person->id]) : null;
    }

    private function mayChangeRoles(string $screen): bool
    {
        return Route::has($screen) && Gate::allows('identity.show-assignment-target', $this->target());
    }

    /**
     * The link to the hand-over, drawn only for the Owner and only for a user who can receive the role; nobody else is shown it.
     *
     * @param  list<RoleData>  $roles
     */
    private function handOverRoute(AdminUserListItemData $person, array $roles): ?string
    {
        if (! ActorTier::of($this->user(), $roles)->isOwner()) {
            return null;
        }

        return $this->canHandOver($person) ? Screens::path('owner.handover.show').'?user='.$person->id : null;
    }

    private function canHandOver(AdminUserListItemData $person): bool
    {
        return Route::has(Screens::name('owner.handover.show'))
            && HandOverHeir::accepts($person, app(OwnerRole::class)->slug(), (string) $this->user()->getKey());
    }

    private function target(): Model
    {
        return UserKey::find($this->userId) ?? abort(404);
    }

    /**
     * Runs an Action and says what came of it. The rules of a field (the reason, the address) stay errors at that field; a refusal about the user is a
     * message, and nothing changed. The field that the action used is emptied when it worked; the title and the message are what the toast says when it worked.
     *
     * @param  Closure(): void  $action
     */
    private function manage(Closure $action, string $title, string $message, string $field, ?string $key = null): bool
    {
        try {
            $action();
        } catch (ValidationException $refused) {
            return $this->refused($refused, $field, $key ?? $field);
        } catch (AuthorizationException) {
            $this->toast(__('identity-livewire::admin.show_error_title'), __('identity-livewire::admin.show_not_allowed'), 'danger');

            return false;
        } catch (LastOwnerException) {
            $this->toast(__('identity-livewire::admin.show_error_title'), __('identity-livewire::admin.show_last_holder'), 'danger');

            return false;
        }

        $this->reset($field);
        $this->toast($title, $message);

        return true;
    }

    /**
     * The rules of a field stay errors at that field (the Action names the field `reason` for both reasons, so the error is put under the field of the form that was used); anything else about the user is a message.
     */
    private function refused(ValidationException $refused, string $field, string $key): bool
    {
        $errors = $refused->errors();

        throw_if(array_key_exists($key, $errors), ValidationException::withMessages([$field => $errors[$key] ?? []]));

        $this->toast(__('identity-livewire::admin.show_error_title'), (string) collect($refused->errors())->flatten()->first(), 'danger');

        return false;
    }

    private function nameOf(): string
    {
        return (string) $this->target()->getAttribute('name');
    }
}
