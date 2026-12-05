<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Studeo\Identity\Actions\ListRolesAction;
use Studeo\Identity\Actions\ListUsersAction;
use Studeo\Identity\Actions\ResendInvitationAction;
use Studeo\Identity\Data\AdminUserListItemData;
use Studeo\Identity\Data\UserListInput;
use Studeo\Identity\Exceptions\InvitationNotPendingException;
use Studeo\Identity\Exceptions\InvitationsUnavailableException;
use Studeo\Identity\Screens;
use Studeo\Identity\Support\UserKey;
use Studeo\Identity\Support\UserListLimits;
use Studeo\Identity\Support\UserListSorts;

/**
 * The screen `admin.users.index`: the users, for an administrator, in the table of blade-ui. The page, the page size, the order, the filters and the
 * search live in the address (`#[Url]`), so that a link is a view and the back button works; a plain GET form of the table writes them, and the
 * list is read from `ListUsersAction` at every render and kept in no property. What the address carries is not trusted: a value that Identity refuses
 * (an unknown status, a page beyond the last) gives the list as it is without it. The buttons of a row come from the flags of the row (`can`) and
 * from its invitation; every method that changes something asks for the password confirmation and takes an attempt of the limiter `admin`.
 */
#[ScreenTitle('identity-livewire::admin.users_title')]
final class AdminUsers extends AccountScreen
{
    #[Url(except: 1)]
    public int $page = 1;

    #[Url(as: 'per_page', except: UserListLimits::DEFAULT_PER_PAGE)]
    public int $perPage = UserListLimits::DEFAULT_PER_PAGE;

    #[Url(except: UserListSorts::DEFAULT)]
    public string $sort = UserListSorts::DEFAULT;

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $invitation = '';

    #[Url(except: '')]
    public string $role = '';

    #[Url(except: '')]
    public string $search = '';

    #[RequiresConfirmation]
    #[Throttled('admin')]
    public function resend(string $id, ResendInvitationAction $resend): void
    {
        $user = UserKey::model()->newQuery()->find($id);

        if ($user === null) {
            $this->toast(__('identity-livewire::admin.create_error_title'), __('identity-livewire::admin.resend_gone'), 'danger');

            return;
        }

        try {
            $resend($this->user(), $user);
        } catch (InvitationNotPendingException) {
            $this->toast(__('identity-livewire::admin.create_error_title'), __('identity-livewire::admin.resend_not_pending'), 'danger');

            return;
        } catch (InvitationsUnavailableException) {
            $this->toast(__('identity-livewire::admin.create_error_title'), __('identity-livewire::admin.invitations_unavailable'), 'danger');

            return;
        } catch (ValidationException) {
            $this->toast(__('identity-livewire::admin.create_error_title'), __('identity-livewire::admin.resend_suspended'), 'danger');

            return;
        }

        $this->toast(__('identity-livewire::admin.resent_title'), __('identity-livewire::admin.resent', ['address' => (string) $user->getAttribute('email')]));
    }

    /**
     * The address of a view of the list: the settings that differ from the defaults, written to the query string, for the links of the table.
     *
     * @param  array<string, mixed>  $changes
     */
    public function addressOf(array $changes = []): string
    {
        $query = [
            'search' => $this->search,
            'status' => $this->status,
            'invitation' => $this->invitation,
            'role' => $this->role,
            'sort' => $this->sort === UserListSorts::DEFAULT ? '' : $this->sort,
            'per_page' => $this->perPage === UserListLimits::DEFAULT_PER_PAGE ? '' : $this->perPage,
            'page' => $this->page,
            ...$changes,
        ];

        if (($query['page'] ?? 1) === 1) {
            $query['page'] = '';
        }

        $query = array_filter($query, filled(...));

        return Screens::path('admin.users.index').($query === [] ? '' : '?'.http_build_query($query));
    }

    protected function screenView(): string
    {
        return 'identity-livewire::screens.admin-users';
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $users = $this->listing();

        return [
            'users' => $users,
            'roles' => app(ListRolesAction::class)($this->user()),
            'canCreate' => Route::has(Screens::name('admin.users.create')),
            'showRoute' => Route::has(Screens::name('admin.users.show')) ? Screens::name('admin.users.show') : null,
        ];
    }

    /**
     * @return LengthAwarePaginator<int, AdminUserListItemData>
     */
    private function listing(): LengthAwarePaginator
    {
        $list = app(ListUsersAction::class);

        $this->page = min(UserListLimits::MAXIMUM_PAGE, $this->page);

        try {
            $users = $list($this->user(), $this->input());
        } catch (ValidationException) {
            $this->clearView();

            return $list($this->user(), $this->input());
        }

        if ($this->isPastTheEnd($users)) {
            $this->page = max(1, $users->lastPage());

            return $list($this->user(), $this->input());
        }

        return $users;
    }

    /**
     * @param  LengthAwarePaginator<int, AdminUserListItemData>  $users
     */
    private function isPastTheEnd(LengthAwarePaginator $users): bool
    {
        return $users->isEmpty() && $users->total() > 0;
    }

    private function input(): UserListInput
    {
        return UserListInput::fromValidated([
            'page' => $this->page,
            'per_page' => $this->perPage,
            'sort' => $this->sort,
            'status' => $this->status === '' ? null : $this->status,
            'invitation' => $this->invitation === '' ? null : $this->invitation,
            'role' => $this->role === '' ? null : $this->role,
            'q' => $this->search === '' ? null : $this->search,
        ]);
    }

    private function clearView(): void
    {
        $this->reset('page', 'perPage', 'sort', 'status', 'invitation', 'role', 'search');
    }
}
