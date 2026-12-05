<?php

declare(strict_types=1);

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Livewire\Component;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Studeo\Identity\Events\UserRoleAssigned;
use Studeo\Identity\Events\UserRoleRevoked;
use Studeo\Identity\Models\Role;
use Studeo\Identity\Screens;
use Studeo\IdentityLivewire\Livewire\RequiresConfirmation;
use Studeo\IdentityLivewire\Livewire\Throttled;
use Studeo\IdentityLivewire\Livewire\UserRoles;
use Studeo\IdentityLivewire\ScreenComponents;
use Studeo\IdentityLivewire\Tests\Fixtures\ProfileUser;
use Studeo\IdentityLivewire\Tests\Support\Directory;
use Studeo\IdentityLivewire\Tests\TestCase;

/**
 * The screen `users.roles.edit`: the roles of one user, as one checkbox per role that Identity says the actor may give (`ListAssignableRolesAction`),
 * the held ones ticked. Saving gives and takes away the difference with `AssignRoleAction` and `RevokeRoleAction`. The slugs come only from the list that
 * Identity returns, never from the property alone; the owner role is never offered and never taken away. The Owner may edit their own roles.
 */
beforeEach(function () {
    config()->set('identity.confirmation_timeout', 900);
});

function rolesPath(ProfileUser $user): string
{
    return route(Screens::name('users.roles.edit'), ['user' => $user->getKey()]);
}

/**
 * @return Testable<Component>
 */
function changing(ProfileUser $actor, ProfileUser $target): Testable
{
    return Livewire::actingAs($actor)->test(UserRoles::class, ['user' => (string) $target->getKey()]);
}

/**
 * The giving of a role fails inside the transaction of the save: the insert into the table of the holders is refused.
 */
function failGivingARole(): void
{
    DB::listen(function ($query): void {
        if (str_starts_with(strtolower($query->sql), 'insert into') && str_contains($query->sql, 'identity_role_user')) {
            throw new AuthorizationException;
        }
    });
}

/**
 * @return list<string>
 */
function heldBy(ProfileUser $user): array
{
    return Role::slugsHeldBy($user);
}

it('provides the screen', function () {
    expect(ScreenComponents::all())->toHaveKey('users.roles.edit');
});

it('sends a guest to the sign-in', function () {
    /** @var TestCase $this */
    $this->get(rolesPath(Directory::person('Pat Person', 'pat@example.test')))->assertRedirect(route('login'));
});

it('refuses a user whom the Gate of Identity does not let change roles', function () {
    /** @var TestCase $this */
    $person = Directory::person('Pat Person', 'pat@example.test');

    $this->actingAs(Directory::delegate())->get(rolesPath($person))->assertForbidden();
});

it('answers 404 for a user who is not there', function () {
    /** @var TestCase $this */
    $this->actingAs(Directory::owner())->get(route(Screens::name('users.roles.edit'), ['user' => 999999]))->assertNotFound();
});

it('shows the Owner a checkbox for every role but the owner role, the held roles ticked, and names the user', function () {
    Directory::role('editor', 'Editor');
    Directory::role('writer', 'Writer');
    Directory::role('super', 'Super', 'global_admin');
    $person = Directory::person('Pat Person', 'pat@example.test');
    Role::query()->where('slug', 'writer')->firstOrFail()->users()->attach($person->getKey());

    $page = changing(Directory::owner(), $person);
    $html = $page->html();

    expect($html)->toContain('Pat Person')
        ->and($html)->toContain('value="editor"')
        ->and($html)->toContain('value="writer"')
        ->and($html)->toContain('value="super"')
        ->and($html)->not->toContain('value="admin"')
        ->and($page->get('roles'))->toBe(['writer']);
});

it('shows a Global Admin only the roles below their tier: nothing of global_admin', function () {
    Directory::role('editor', 'Editor');
    Directory::role('moderator', 'Moderator', 'domain_admin', 'forum');
    Directory::role('super', 'Super', 'global_admin');

    $html = changing(Directory::globalAdmin(), Directory::person('Pat Person', 'pat@example.test'))->html();

    expect($html)->toContain('value="editor"')
        ->and($html)->toContain('value="moderator"')
        ->and($html)->not->toContain('value="super"')
        ->and($html)->not->toContain('value="admin"');
});

it('shows a Domain Admin, who reaches the page by an address, only the ordinary roles of their domain, and nothing else', function () {
    Directory::role('forum-mod', 'Forum moderator', 'ordinary', 'forum');
    Directory::role('blog-mod', 'Blog moderator', 'ordinary', 'blog');
    Directory::role('super', 'Super', 'global_admin');
    $person = Directory::person('Pat Person', 'pat@example.test');

    $html = changing(Directory::domainAdmin('forum'), $person)->html();

    expect($html)->toContain('value="forum-mod"')
        ->and($html)->not->toContain('value="blog-mod"')
        ->and($html)->not->toContain('value="super"')
        ->and($html)->not->toContain('value="admin"');
});

it('lists the roles that the user holds and the actor may not change, as text and without a checkbox', function () {
    Directory::role('editor', 'Editor');
    $second = Directory::owner('second@example.test');

    $html = changing(Directory::owner(), $second)->html();

    expect($html)->toContain('data-identity-roles-fixed')
        ->and($html)->not->toContain('value="admin"');
});

it('has the confirmation first and the limiter of the administrator second on the method that saves', function () {
    $method = new ReflectionMethod(UserRoles::class, 'save');
    $attributes = array_map(fn (ReflectionAttribute $attribute): string => $attribute->getName(), $method->getAttributes());

    expect($attributes)->toBe([RequiresConfirmation::class, Throttled::class])
        ->and($method->getAttributes(Throttled::class)[0]->getArguments())->toBe(['admin']);
});

it('keeps the user in a locked property', function () {
    $person = Directory::person('Pat Person', 'pat@example.test');

    expect(fn () => changing(Directory::owner(), $person)->set('userId', '1'))->toThrow(CannotUpdateLockedPropertyException::class);
});

it('gives the roles that were ticked and takes away the ones that were not, and says so', function () {
    Directory::role('editor', 'Editor');
    Directory::role('writer', 'Writer');
    Directory::role('reader', 'Reader');
    $person = Directory::person('Pat Person', 'pat@example.test');
    Role::query()->where('slug', 'writer')->firstOrFail()->users()->attach($person->getKey());
    Role::query()->where('slug', 'reader')->firstOrFail()->users()->attach($person->getKey());
    Directory::confirmed();

    changing(Directory::owner(), $person)
        ->set('roles', ['reader', 'editor'])
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('studeo:toast', variant: 'success');

    expect(heldBy($person))->toEqualCanonicalizing(['reader', 'editor']);
});

it('leaves a role that the actor may not change alone: another holder of the owner role keeps it', function () {
    Directory::role('editor', 'Editor');
    $second = Directory::owner('second@example.test');
    Directory::confirmed();

    changing(Directory::owner(), $second)->set('roles', ['editor'])->call('save')->assertHasNoErrors();

    expect(heldBy($second))->toEqualCanonicalizing(['admin', 'editor']);
});

it('lets the Owner change their own roles but never take away the owner role', function () {
    Directory::role('editor', 'Editor');
    $owner = Directory::owner();
    Role::query()->where('slug', 'editor')->firstOrFail()->users()->attach($owner->getKey());
    Directory::confirmed();

    $page = changing($owner, $owner);

    expect($page->html())->toContain('value="editor"')->and($page->get('roles'))->toBe(['editor']);

    $page->set('roles', [])->call('save')->assertHasNoErrors();

    expect(heldBy($owner))->toBe(['admin']);
});

it('takes a slug only from the list that Identity gives: a role that is not offered is an error at the field and nothing changes', function (string $forged) {
    Directory::role('editor', 'Editor');
    Directory::role('writer', 'Writer');
    Directory::role('super', 'Super', 'global_admin');
    $person = Directory::person('Pat Person', 'pat@example.test');
    Role::query()->where('slug', 'writer')->firstOrFail()->users()->attach($person->getKey());
    Directory::confirmed();

    changing(Directory::globalAdmin(), $person)->set('roles', ['editor', $forged])->call('save')->assertHasErrors(['roles'])->assertNoRedirect();

    expect(heldBy($person))->toBe(['writer']);
})->with(['the owner role' => 'admin', 'a role of a tier above the actor' => 'super', 'a role that does not exist' => 'no-such-role']);

it('refuses a forged owner role for the Owner too, and gives nothing', function () {
    $person = Directory::person('Pat Person', 'pat@example.test');
    Directory::confirmed();

    changing(Directory::owner(), $person)->set('roles', ['admin'])->call('save')->assertHasErrors(['roles']);

    expect(heldBy($person))->toBe([]);
});

it('does everything or nothing: when giving a role fails, the roles taken away are back', function () {
    Directory::role('editor', 'Editor');
    Directory::role('writer', 'Writer');
    $person = Directory::person('Pat Person', 'pat@example.test');
    Role::query()->where('slug', 'writer')->firstOrFail()->users()->attach($person->getKey());
    Directory::confirmed();

    $owner = Directory::owner();
    failGivingARole();

    changing($owner, $person)->set('roles', ['editor'])->call('save')->assertDispatched('studeo:toast', variant: 'danger')->assertSet('roles', ['writer']);

    expect(heldBy($person))->toBe(['writer']);
});

it('tells no listener about a change that was rolled back', function () {
    Directory::role('editor', 'Editor');
    Directory::role('writer', 'Writer');
    $person = Directory::person('Pat Person', 'pat@example.test');
    Role::query()->where('slug', 'writer')->firstOrFail()->users()->attach($person->getKey());
    Directory::confirmed();

    $told = [];
    Event::listen(UserRoleRevoked::class, function () use (&$told): void {
        $told[] = 'revoked';
    });
    $owner = Directory::owner();
    failGivingARole();

    changing($owner, $person)->set('roles', ['editor'])->call('save');

    expect($told)->toBe([])->and(heldBy($person))->toBe(['writer']);
});

it('tells the listeners about a change that was committed, after the commit', function () {
    Directory::role('editor', 'Editor');
    $person = Directory::person('Pat Person', 'pat@example.test');
    Directory::confirmed();

    $seen = null;
    Event::listen(UserRoleAssigned::class, function () use (&$seen, $person): void {
        $seen = heldBy($person);
    });

    changing(Directory::owner(), $person)->set('roles', ['editor'])->call('save')->assertHasNoErrors();

    expect($seen)->toBe(['editor']);
});

it('is stopped with 423 when the confirmation has run out, and changes nothing', function () {
    Directory::role('editor', 'Editor');
    $person = Directory::person('Pat Person', 'pat@example.test');

    changing(Directory::owner(), $person)->set('roles', ['editor'])->call('save')->assertStatus(423);

    expect(heldBy($person))->toBe([]);
});

it('refuses a Global Admin the page of the Owner and of another Global Admin, who are not below them', function (string $who) {
    /** @var TestCase $this */
    $other = Directory::$who('other@example.test');

    $this->actingAs(Directory::globalAdmin())->get(rolesPath($other))->assertForbidden();
})->with(['owner', 'globalAdmin']);
