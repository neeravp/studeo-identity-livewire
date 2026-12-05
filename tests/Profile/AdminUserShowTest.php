<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Notification;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Studeo\Identity\Models\UserProfile;
use Studeo\Identity\Notifications\EmailChangedByAdministratorNotification;
use Studeo\Identity\Notifications\UserDeletedNotification;
use Studeo\Identity\Notifications\UserSuspendedNotification;
use Studeo\Identity\Screens;
use Studeo\IdentityLivewire\Livewire\AdminUserShow;
use Studeo\IdentityLivewire\Livewire\RequiresConfirmation;
use Studeo\IdentityLivewire\Livewire\Throttled;
use Studeo\IdentityLivewire\ScreenComponents;
use Studeo\IdentityLivewire\Tests\Fixtures\ProfileUser;
use Studeo\IdentityLivewire\Tests\Support\Directory;
use Studeo\IdentityLivewire\Tests\Support\UpdateRequests;
use Studeo\IdentityLivewire\Tests\TestCase;

/**
 * The screen `admin.users.show`: one user for the administrator, with what the administrator may do to them (suspend, reinstate, delete, change the
 * address) and the history of the address, on the Actions of Identity.
 */
beforeEach(function () {
    config()->set('identity.confirmation_timeout', 900);
});

function showPath(ProfileUser $user): string
{
    return route(Screens::name('admin.users.show'), ['user' => $user->getKey()]);
}

function suspendedAt(ProfileUser $user): mixed
{
    return UserProfile::query()->where('user_id', $user->getKey())->value('suspended_at');
}

it('provides the screen', function () {
    expect(ScreenComponents::all())->toHaveKey('admin.users.show');
});

it('sends a guest to the sign-in and refuses a user who is not an administrator', function () {
    /** @var TestCase $this */
    $person = Directory::person('Pat Person', 'pat@example.test');

    $this->get(showPath($person))->assertRedirect(route('login'));
    $this->actingAs(Directory::delegate())->get(showPath($person))->assertForbidden();
});

it('shows the user to an administrator, and a user who is not there is a 404', function () {
    /** @var TestCase $this */
    $person = Directory::person('Pat Person', 'pat@example.test');
    $this->actingAs(Directory::administrator());

    $this->get(showPath($person))->assertOk()->assertSee('Pat Person')->assertSee('pat@example.test');
    $this->get(route(Screens::name('admin.users.show'), ['user' => 999999]))->assertNotFound();
});

it('shows the status, the roles and the date of the user', function () {
    $person = Directory::delegate();

    $html = Livewire::actingAs(Directory::administrator())->test(AdminUserShow::class, ['user' => (string) $person->getKey()])->html();

    expect($html)->toContain('data-identity-user-status="active"')
        ->and($html)->toContain('Dee Delegate')
        ->and($html)->toContain('editor');
});

it('offers suspending and deleting and changing the address of an active user, and not reinstating', function () {
    $person = Directory::person('Pat Person', 'pat@example.test');

    $html = Livewire::actingAs(Directory::administrator())->test(AdminUserShow::class, ['user' => (string) $person->getKey()])->html();

    expect($html)->toContain('data-identity-user-suspend')
        ->and($html)->not->toContain('data-identity-user-reinstate')
        ->and($html)->toContain('data-identity-user-delete')
        ->and($html)->toContain('data-identity-user-email-form');
});

it('offers reinstating and not suspending to the administrator of a suspended user', function () {
    $person = Directory::suspended();

    $html = Livewire::actingAs(Directory::administrator())->test(AdminUserShow::class, ['user' => (string) $person->getKey()])->html();

    expect($html)->toContain('data-identity-user-reinstate')
        ->and($html)->not->toContain('data-identity-user-suspend')
        ->and($html)->toContain('data-identity-user-status="suspended"');
});

it('offers no action on another administrator or on the administrator themself, because the flags of Identity say so', function () {
    $admin = Directory::administrator();
    $other = Directory::administrator('second@example.test');

    foreach ([$admin, $other] as $target) {
        $html = Livewire::actingAs($admin)->test(AdminUserShow::class, ['user' => (string) $target->getKey()])->html();

        expect($html)->not->toContain('data-identity-user-suspend')
            ->and($html)->not->toContain('data-identity-user-reinstate')
            ->and($html)->not->toContain('data-identity-user-delete')
            ->and($html)->not->toContain('data-identity-user-email-form');
    }
});

it('offers the hand-over of the administrator role to a user who can receive it, as a link that names the user', function () {
    $person = Directory::person('Pat Person', 'pat@example.test');

    $html = Livewire::actingAs(Directory::administrator())->test(AdminUserShow::class, ['user' => (string) $person->getKey()])->html();

    expect($html)->toContain('data-identity-user-handover')
        ->and($html)->toContain('href="'.Screens::path('owner.handover.show').'?user='.$person->getKey().'"');
});

it('offers the Owner and a Global Admin the button that leads to the roles of the user, after the details and before the status section', function (string $who) {
    $person = Directory::person('Pat Person', 'pat@example.test');

    $html = Livewire::actingAs(Directory::$who())->test(AdminUserShow::class, ['user' => (string) $person->getKey()])->html();

    expect($html)->toContain('data-identity-user-roles')
        ->and($html)->toContain('href="'.route(Screens::name('users.roles.edit'), ['user' => $person->getKey()]).'"')
        ->and(strpos($html, 'data-identity-user-details'))->toBeLessThan((int) strpos($html, 'data-identity-user-roles'))
        ->and(strpos($html, 'data-identity-user-roles'))->toBeLessThan((int) strpos($html, 'data-identity-user-suspend'));
})->with(['owner', 'globalAdmin']);

it('offers no button for the roles of a user whom the actor may not give roles to', function () {
    $owner = Directory::owner();

    $html = Livewire::actingAs(Directory::globalAdmin())->test(AdminUserShow::class, ['user' => (string) $owner->getKey()])->html();

    expect($html)->not->toContain('data-identity-user-roles');
});

it('offers the hand-over to the Owner only: a Global Admin sees no section and no link', function () {
    $person = Directory::person('Pat Person', 'pat@example.test');

    $html = Livewire::actingAs(Directory::globalAdmin())->test(AdminUserShow::class, ['user' => (string) $person->getKey()])->html();

    expect($html)->not->toContain('data-identity-user-handover')
        ->and($html)->not->toContain(Screens::path('owner.handover.show'));
});

it('offers no hand-over for a user who cannot receive the role', function (callable $make) {
    $person = $make();

    $html = Livewire::actingAs(Directory::administrator())->test(AdminUserShow::class, ['user' => (string) $person->getKey()])->html();

    expect($html)->not->toContain('data-identity-user-handover');
})->with([
    'a suspended user' => fn () => Directory::suspended(),
    'another administrator' => fn () => Directory::administrator('second@example.test'),
    'an unverified user' => function () {
        $user = Directory::person('Una Unverified', 'una@example.test');
        $user->forceFill(['email_verified_at' => null])->save();

        return $user;
    },
]);

it('has the confirmation first and the right limiter second on every method that changes something', function (string $method, string $limiter) {
    $reflection = new ReflectionMethod(AdminUserShow::class, $method);
    $attributes = array_map(fn (ReflectionAttribute $attribute): string => $attribute->getName(), $reflection->getAttributes());

    expect($attributes)->toBe([RequiresConfirmation::class, Throttled::class], $method)
        ->and($reflection->getAttributes(Throttled::class)[0]->getArguments())->toBe([$limiter]);
})->with([['suspend', 'admin'], ['reinstate', 'admin'], ['destroy', 'admin'], ['changeEmail', 'sensitive']]);

it('keeps the user of the page in a locked property that the client cannot write', function () {
    $person = Directory::person('Pat Person', 'pat@example.test');
    $other = Directory::person('Other Person', 'other@example.test');

    expect(fn () => Livewire::actingAs(Directory::administrator())->test(AdminUserShow::class, ['user' => (string) $person->getKey()])
        ->set('userId', (string) $other->getKey()))->toThrow(CannotUpdateLockedPropertyException::class);
});

it('suspends the user with a reason, tells them and says so', function () {
    Notification::fake();
    $person = Directory::person('Pat Person', 'pat@example.test');
    Directory::confirmed();

    Livewire::actingAs(Directory::administrator())->test(AdminUserShow::class, ['user' => (string) $person->getKey()])
        ->set('reason', 'Too many complaints')
        ->call('suspend')
        ->assertDispatched('studeo:toast', fn (string $event, array $params): bool => $params['variant'] === 'success')
        ->assertSet('reason', '');

    expect(suspendedAt($person))->not->toBeNull();
    Notification::assertSentTo($person, UserSuspendedNotification::class, fn (UserSuspendedNotification $notification): bool => $notification->reason === 'Too many complaints');
});

it('suspends without a reason', function () {
    Notification::fake();
    $person = Directory::person('Pat Person', 'pat@example.test');
    Directory::confirmed();

    Livewire::actingAs(Directory::administrator())->test(AdminUserShow::class, ['user' => (string) $person->getKey()])->call('suspend')->assertHasNoErrors();

    expect(suspendedAt($person))->not->toBeNull();
});

it('refuses a reason of more than 500 characters at the field, and suspends nobody', function () {
    $person = Directory::person('Pat Person', 'pat@example.test');
    Directory::confirmed();

    Livewire::actingAs(Directory::administrator())->test(AdminUserShow::class, ['user' => (string) $person->getKey()])
        ->set('reason', str_repeat('x', 501))
        ->call('suspend')
        ->assertHasErrors('reason');

    expect(suspendedAt($person))->toBeNull();
});

it('refuses a reason of more than 500 characters in the delete dialog at its own field, and deletes nobody', function () {
    $person = Directory::person('Pat Person', 'pat@example.test');
    Directory::confirmed();

    Livewire::actingAs(Directory::administrator())->test(AdminUserShow::class, ['user' => (string) $person->getKey()])
        ->set('deleteReason', str_repeat('x', 501))
        ->call('destroy')
        ->assertHasErrors('deleteReason')
        ->assertNoRedirect();

    expect(ProfileUser::query()->whereKey($person->getKey())->exists())->toBeTrue();
});

it('reinstates a suspended user', function () {
    Notification::fake();
    $person = Directory::suspended();
    Directory::confirmed();

    Livewire::actingAs(Directory::administrator())->test(AdminUserShow::class, ['user' => (string) $person->getKey()])
        ->call('reinstate')
        ->assertDispatched('studeo:toast', fn (string $event, array $params): bool => $params['variant'] === 'success');

    expect(suspendedAt($person))->toBeNull();
});

it('deletes the user with the reason of the dialog and leaves for the list', function () {
    Notification::fake();
    $person = Directory::person('Pat Person', 'pat@example.test');
    Directory::confirmed();

    Livewire::actingAs(Directory::administrator())->test(AdminUserShow::class, ['user' => (string) $person->getKey()])
        ->set('deleteReason', 'Asked to leave')
        ->call('destroy')
        ->assertRedirect(Screens::path((string) Screens::then('admin.users.show', 'destroy')));

    expect(ProfileUser::query()->whereKey($person->getKey())->exists())->toBeFalse();
    Notification::assertSentOnDemand(UserDeletedNotification::class, fn (UserDeletedNotification $notification): bool => $notification->reason === 'Asked to leave');
});

it('has a delete button that opens a dialog with a reason and a confirmation that calls the method', function () {
    $person = Directory::person('Pat Person', 'pat@example.test');

    $html = Livewire::actingAs(Directory::administrator())->test(AdminUserShow::class, ['user' => (string) $person->getKey()])->html();

    expect($html)->toContain('data-identity-open="#admin-user-delete-dialog"')
        ->and($html)->toContain('id="admin-user-delete-dialog"')
        ->and($html)->toContain('wire:model="deleteReason"')
        ->and($html)->toContain('data-identity-user-delete-confirm')
        ->and($html)->toContain('wire:click="destroy"');
});

it('changes the address, tells both addresses and shows the change in the history', function () {
    Notification::fake();
    $person = Directory::person('Pat Person', 'pat@example.test');
    Directory::confirmed();

    $page = Livewire::actingAs(Directory::administrator())->test(AdminUserShow::class, ['user' => (string) $person->getKey()]);
    expect($page->html())->not->toContain('data-identity-email-change');

    $page->set('email', 'New.Pat@Example.test')->call('changeEmail')->assertHasNoErrors()->assertSet('email', '');

    $html = $page->html();

    expect($person->refresh()->getAttribute('email'))->toBe('new.pat@example.test')
        ->and($html)->toContain('data-identity-email-change')
        ->and($html)->toContain('pat@example.test')
        ->and($html)->toContain('new.pat@example.test');
    Notification::assertSentOnDemand(EmailChangedByAdministratorNotification::class);
});

it('refuses an address that is unchanged, taken or malformed, at the field', function (string $address) {
    Notification::fake();
    $person = Directory::person('Pat Person', 'pat@example.test');
    Directory::person('Taken Person', 'taken@example.test');
    Directory::confirmed();

    Livewire::actingAs(Directory::administrator())->test(AdminUserShow::class, ['user' => (string) $person->getKey()])
        ->set('email', $address)->call('changeEmail')->assertHasErrors('email');

    expect($person->refresh()->getAttribute('email'))->toBe('pat@example.test');
    Notification::assertNothingSent();
})->with(['unchanged' => 'pat@example.test', 'taken' => 'taken@example.test', 'malformed' => 'not-an-address', 'empty' => '']);

it('shows a refusal of Identity as a message, not an error page, when the action is called on a user it may not touch', function () {
    $admin = Directory::administrator();
    $other = Directory::administrator('second@example.test');
    Directory::confirmed();

    Livewire::actingAs($admin)->test(AdminUserShow::class, ['user' => (string) $other->getKey()])
        ->call('suspend')
        ->assertDispatched('studeo:toast', fn (string $event, array $params): bool => $params['variant'] === 'danger');

    expect(suspendedAt($other))->toBeNull();
});

it('asks for the confirmation before it changes anything, and changes nothing without it', function (string $method) {
    /** @var TestCase $this */
    Notification::fake();
    $person = Directory::person('Pat Person', 'pat@example.test');

    $this->actingAs(Directory::administrator());
    $page = $this->get(showPath($person));

    UpdateRequests::send($this, $page, $method, UpdateRequests::JSON)->assertStatus(423);

    expect(suspendedAt($person))->toBeNull()
        ->and(ProfileUser::query()->whereKey($person->getKey())->exists())->toBeTrue()
        ->and($person->refresh()->getAttribute('email'))->toBe('pat@example.test');
})->with(['suspend', 'destroy', 'changeEmail']);

it('refuses the next update of an administrator who is suspended while the page is open, and the action does not run', function () {
    /** @var TestCase $this */
    Notification::fake();
    $admin = Directory::administrator();
    $person = Directory::person('Pat Person', 'pat@example.test');
    Directory::confirmed();

    $this->actingAs($admin);
    $page = $this->get(showPath($person));
    UserProfile::query()->where('user_id', $admin->getKey())->update(['suspended_at' => now()]);

    UpdateRequests::send($this, $page, 'destroy', UpdateRequests::JSON)->assertForbidden();

    expect(ProfileUser::query()->whereKey($person->getKey())->exists())->toBeTrue();
});

it('refuses the next update of an administrator who lost the role while the page is open, and the action does not run', function () {
    /** @var TestCase $this */
    Notification::fake();
    $admin = Directory::administrator();
    $person = Directory::person('Pat Person', 'pat@example.test');
    Directory::confirmed();

    $this->actingAs($admin);
    $page = $this->get(showPath($person));
    Directory::role((string) config('identity.owner_role'), 'Administrator')->users()->detach($admin->getKey());
    $this->actingAs(ProfileUser::query()->where('id', $admin->getKey())->firstOrFail());

    UpdateRequests::send($this, $page, 'suspend', UpdateRequests::JSON)->assertForbidden();

    expect(suspendedAt($person))->toBeNull();
});

it('does not let a restricted administrator use the page', function () {
    /** @var TestCase $this */
    $admin = Directory::administrator();
    $person = Directory::person('Pat Person', 'pat@example.test');
    Directory::confirmed();

    $this->actingAs($admin);
    $page = $this->get(showPath($person));
    UserProfile::query()->where('user_id', $admin->getKey())->update(['password_change_required_at' => now()]);

    expect(UpdateRequests::send($this, $page, 'suspend', UpdateRequests::JSON)->getStatusCode())->toBe(428)
        ->and(suspendedAt($person))->toBeNull();
});

it('answers 404 to an update when the user is gone', function () {
    /** @var TestCase $this */
    $person = Directory::person('Pat Person', 'pat@example.test');
    Directory::confirmed();

    $this->actingAs(Directory::administrator());
    $page = $this->get(showPath($person));
    $person->delete();

    UpdateRequests::send($this, $page, 'suspend', UpdateRequests::JSON)->assertNotFound();
});
