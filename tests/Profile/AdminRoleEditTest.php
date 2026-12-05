<?php

declare(strict_types=1);

use Livewire\Component;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Studeo\Identity\Models\Role;
use Studeo\Identity\Screens;
use Studeo\Identity\Support\AbilityRegistry;
use Studeo\IdentityLivewire\Livewire\AdminRoleEdit;
use Studeo\IdentityLivewire\Livewire\RequiresConfirmation;
use Studeo\IdentityLivewire\Livewire\Throttled;
use Studeo\IdentityLivewire\ScreenComponents;
use Studeo\IdentityLivewire\Tests\Fixtures\ProfileUser;
use Studeo\IdentityLivewire\Tests\Support\Directory;
use Studeo\IdentityLivewire\Tests\Support\UpdateRequests;
use Studeo\IdentityLivewire\Tests\TestCase;

/**
 * The screen `admin.roles.edit`, in two forms: the details of a role (name, description, tier, domain) and its abilities (checkboxes; only the abilities
 * of the role's domain when it has one). It is for an actor who may define that role: the Owner for every role but the owner role, a Global Admin for the
 * tiers `ordinary` and `domain_admin`; for anyone else the page answers 403 on the first load and on every update, and the Actions decide again.
 */
beforeEach(function () {
    config()->set('identity.confirmation_timeout', 900);
    app(AbilityRegistry::class)->register(['forum.topics.move', 'forum.topics.pin', 'app.forum.export', 'blog.posts.publish', 'reports.view']);
});

function editPath(string $slug): string
{
    return route(Screens::name('admin.roles.edit'), ['role' => $slug]);
}

/**
 * @return Testable<Component>
 */
function editing(ProfileUser $actor, string $slug): Testable
{
    return Livewire::actingAs($actor)->test(AdminRoleEdit::class, ['role' => $slug]);
}

/**
 * @return list<string>
 */
function mappedTo(string $slug): array
{
    return Role::query()->where('slug', $slug)->firstOrFail()->abilityNames();
}

it('provides the screen', function () {
    expect(ScreenComponents::all())->toHaveKey('admin.roles.edit');
});

it('sends a guest to the sign-in', function () {
    /** @var TestCase $this */
    Directory::role('editor', 'Editor');

    $this->get(editPath('editor'))->assertRedirect(route('login'));
});

it('shows the form to an actor who may define the role and refuses everyone else with 403', function (string $who, string $slug, int $status) {
    /** @var TestCase $this */
    Directory::role('editor', 'Editor');
    Directory::role('moderator', 'Moderator', 'domain_admin', 'forum');
    Directory::role('super', 'Super', 'global_admin');
    Directory::role((string) config('identity.owner_role'), 'Administrator');

    $this->actingAs(Directory::$who())->get(editPath($slug))->assertStatus($status);
})->with([
    'the Owner, an ordinary role' => ['owner', 'editor', 200],
    'the Owner, a domain_admin role' => ['owner', 'moderator', 200],
    'the Owner, a global_admin role' => ['owner', 'super', 200],
    'the Owner, the owner role (read only on the page of the role)' => ['owner', 'admin', 403],
    'a Global Admin, an ordinary role' => ['globalAdmin', 'editor', 200],
    'a Global Admin, a domain_admin role' => ['globalAdmin', 'moderator', 200],
    'a Global Admin, a global_admin role' => ['globalAdmin', 'super', 403],
    'a Global Admin, their own global_admin role' => ['globalAdmin', 'global', 403],
    'a Global Admin, the owner role' => ['globalAdmin', 'admin', 403],
    'a Domain Admin' => ['domainAdmin', 'editor', 403],
    'a user without role rights' => ['delegate', 'editor', 403],
]);

it('answers 404 for a role that is not there', function () {
    /** @var TestCase $this */
    $this->actingAs(Directory::owner())->get(editPath('no-such-role'))->assertNotFound();
});

it('keeps the slug in a locked property', function () {
    Directory::role('editor', 'Editor');

    expect(fn () => editing(Directory::owner(), 'editor')->set('slug', 'admin'))->toThrow(CannotUpdateLockedPropertyException::class);
});

it('has the confirmation first and the limiter of the administrator second on both methods that save', function (string $method) {
    $reflection = new ReflectionMethod(AdminRoleEdit::class, $method);
    $attributes = array_map(fn (ReflectionAttribute $attribute): string => $attribute->getName(), $reflection->getAttributes());

    expect($attributes)->toBe([RequiresConfirmation::class, Throttled::class])
        ->and($reflection->getAttributes(Throttled::class)[0]->getArguments())->toBe(['admin']);
})->with(['saveDetails', 'saveAbilities']);

it('fills the details form from the role', function () {
    Directory::role('moderator', 'Moderator', 'domain_admin', 'forum')->update(['description' => 'Keeps the forum tidy']);

    $page = editing(Directory::owner(), 'moderator');

    expect($page->get('name'))->toBe('Moderator')
        ->and($page->get('description'))->toBe('Keeps the forum tidy')
        ->and($page->get('tier'))->toBe('domain_admin')
        ->and($page->get('domain'))->toBe('forum');
});

it('offers the Owner the three tiers and a Global Admin only the two below', function () {
    Directory::role('editor', 'Editor');

    $owner = editing(Directory::owner(), 'editor')->html();
    $global = editing(Directory::globalAdmin(), 'editor')->html();

    expect($owner)->toContain('value="global_admin"')
        ->and($owner)->toContain('value="domain_admin"')
        ->and($global)->not->toContain('value="global_admin"')
        ->and($global)->toContain('value="domain_admin"')
        ->and($global)->toContain('value="ordinary"');
});

it('offers every ability of the catalogue for a role with no domain, ticked where the role maps it', function () {
    Directory::role('editor', 'Editor')->syncAbilities(['forum.topics.move']);

    $page = editing(Directory::owner(), 'editor');
    $html = $page->html();

    expect($html)->toContain('value="forum.topics.move"')
        ->and($html)->toContain('value="app.forum.export"')
        ->and($html)->toContain('value="blog.posts.publish"')
        ->and($html)->toContain('value="reports.view"')
        ->and($page->get('abilities'))->toBe(['forum.topics.move']);
});

it('offers only the abilities of the domain of a role that has one, in both spellings', function () {
    Directory::role('moderator', 'Moderator', 'domain_admin', 'forum');

    $html = editing(Directory::owner(), 'moderator')->html();

    expect($html)->toContain('value="forum.topics.move"')
        ->and($html)->toContain('value="forum.topics.pin"')
        ->and($html)->toContain('value="app.forum.export"')
        ->and($html)->not->toContain('value="blog.posts.publish"')
        ->and($html)->not->toContain('value="reports.view"');
});

it('updates the details and leaves for the page of the role', function () {
    Directory::role('editor', 'Editor');
    Directory::confirmed();

    editing(Directory::owner(), 'editor')
        ->set('name', 'Chief editor')
        ->set('description', 'Edits everything')
        ->set('tier', 'domain_admin')
        ->set('domain', 'blog')
        ->call('saveDetails')
        ->assertHasNoErrors()
        ->assertDispatched('studeo:toast', variant: 'success')
        ->assertRedirect(route(Screens::name('admin.roles.show'), ['role' => 'editor']));

    $role = Role::query()->where('slug', 'editor')->firstOrFail();

    expect($role->name)->toBe('Chief editor')
        ->and($role->description)->toBe('Edits everything')
        ->and($role->tier->value)->toBe('domain_admin')
        ->and($role->domain)->toBe('blog');
});

it('drops a domain that is sent for a tier that takes none', function () {
    Directory::role('editor', 'Editor');
    Directory::confirmed();

    editing(Directory::owner(), 'editor')->set('tier', 'global_admin')->set('domain', 'forum')->call('saveDetails')->assertHasNoErrors();

    expect(Role::query()->where('slug', 'editor')->firstOrFail()->domain)->toBeNull();
});

it('shows the rule of a field as an error at that field and changes nothing', function () {
    Directory::role('editor', 'Editor');
    Directory::confirmed();
    $owner = Directory::owner();

    editing($owner, 'editor')->set('name', '')->call('saveDetails')->assertHasErrors(['name']);
    editing($owner, 'editor')->set('tier', 'domain_admin')->set('domain', '')->call('saveDetails')->assertHasErrors(['domain']);

    $role = Role::query()->where('slug', 'editor')->firstOrFail();

    expect($role->name)->toBe('Editor')->and($role->tier->value)->toBe('ordinary');
});

it('shows any other refusal as a danger toast and changes nothing: an unknown domain, a domain that does not fit the mapped abilities', function () {
    $role = Directory::role('editor', 'Editor');
    $role->syncAbilities(['blog.posts.publish']);
    Directory::confirmed();
    $owner = Directory::owner();

    editing($owner, 'editor')->set('tier', 'ordinary')->set('domain', 'nowhere')->call('saveDetails')->assertDispatched('studeo:toast', variant: 'danger')->assertNoRedirect();
    editing($owner, 'editor')->set('tier', 'ordinary')->set('domain', 'forum')->call('saveDetails')->assertDispatched('studeo:toast', variant: 'danger')->assertNoRedirect();

    expect(Role::query()->where('slug', 'editor')->firstOrFail()->domain)->toBeNull();
});

it('refuses a Global Admin who forges the tier global_admin in the details form, with a danger toast', function () {
    Directory::role('editor', 'Editor');
    Directory::confirmed();

    editing(Directory::globalAdmin(), 'editor')->set('tier', 'global_admin')->call('saveDetails')->assertDispatched('studeo:toast', variant: 'danger')->assertNoRedirect();

    expect(Role::query()->where('slug', 'editor')->firstOrFail()->tier->value)->toBe('ordinary');
});

it('syncs the abilities and leaves for the page of the role', function () {
    Directory::role('editor', 'Editor')->syncAbilities(['forum.topics.move']);
    Directory::confirmed();

    editing(Directory::owner(), 'editor')
        ->set('abilities', ['forum.topics.pin', 'blog.posts.publish'])
        ->call('saveAbilities')
        ->assertHasNoErrors()
        ->assertDispatched('studeo:toast', variant: 'success')
        ->assertRedirect(route(Screens::name('admin.roles.show'), ['role' => 'editor']));

    expect(mappedTo('editor'))->toEqualCanonicalizing(['forum.topics.pin', 'blog.posts.publish']);
});

it('removes every ability when none is ticked', function () {
    Directory::role('editor', 'Editor')->syncAbilities(['forum.topics.move']);
    Directory::confirmed();

    editing(Directory::owner(), 'editor')->set('abilities', [])->call('saveAbilities')->assertHasNoErrors();

    expect(mappedTo('editor'))->toBe([]);
});

it('takes an ability only from the list that Identity gives: a name that is not in it is an error at the field and nothing changes', function (string $forged) {
    Directory::role('editor', 'Editor')->syncAbilities(['forum.topics.move']);
    Directory::confirmed();

    editing(Directory::owner(), 'editor')->set('abilities', ['forum.topics.pin', $forged])->call('saveAbilities')->assertHasErrors(['abilities'])->assertNoRedirect();

    expect(mappedTo('editor'))->toBe(['forum.topics.move']);
})->with(['not in the catalogue' => 'nothing.at.all', 'reserved by Identity' => 'identity.manage-roles']);

it('refuses an ability outside the domain of the role, at the field, and nothing changes', function () {
    Directory::role('moderator', 'Moderator', 'domain_admin', 'forum')->syncAbilities(['forum.topics.move']);
    Directory::confirmed();

    editing(Directory::owner(), 'moderator')->set('abilities', ['forum.topics.move', 'blog.posts.publish'])->call('saveAbilities')->assertHasErrors(['abilities']);

    expect(mappedTo('moderator'))->toBe(['forum.topics.move']);
});

it('is stopped with 423 when the confirmation has run out, in both forms, and changes nothing', function () {
    Directory::role('editor', 'Editor');
    $owner = Directory::owner();

    editing($owner, 'editor')->set('name', 'Changed')->call('saveDetails')->assertStatus(423);
    editing($owner, 'editor')->set('abilities', ['forum.topics.pin'])->call('saveAbilities')->assertStatus(423);

    expect(Role::query()->where('slug', 'editor')->firstOrFail()->name)->toBe('Editor')
        ->and(mappedTo('editor'))->toBe([]);
});

it('refuses the next update when the role became one that the Global Admin may not define while the page was open, and nothing runs', function (string $method) {
    /** @var TestCase $this */
    $role = Directory::role('editor', 'Editor');
    $global = Directory::globalAdmin();
    Directory::confirmed();

    $this->actingAs($global);
    $page = $this->get(editPath('editor'));
    $role->update(['tier' => 'global_admin']);
    $this->actingAs(ProfileUser::query()->whereKey($global->getKey())->firstOrFail());

    UpdateRequests::send($this, $page, $method, UpdateRequests::JSON)->assertForbidden();

    expect(Role::query()->where('slug', 'editor')->firstOrFail()->name)->toBe('Editor');
})->with(['saveDetails', 'saveAbilities']);

it('refuses the next update of a Global Admin who was demoted while the page is open, and nothing runs', function () {
    /** @var TestCase $this */
    Directory::role('editor', 'Editor');
    $global = Directory::globalAdmin();
    Directory::confirmed();

    $this->actingAs($global);
    $page = $this->get(editPath('editor'));
    Role::query()->where('slug', 'global')->update(['tier' => 'ordinary']);
    $this->actingAs(ProfileUser::query()->whereKey($global->getKey())->firstOrFail());

    UpdateRequests::send($this, $page, 'saveDetails', UpdateRequests::JSON)->assertForbidden();

    expect(Role::query()->where('slug', 'editor')->firstOrFail()->name)->toBe('Editor');
});

it('answers 404 to an update when the role is gone', function () {
    /** @var TestCase $this */
    $role = Directory::role('editor', 'Editor');
    Directory::confirmed();

    $this->actingAs(Directory::owner());
    $page = $this->get(editPath('editor'));
    $role->delete();

    UpdateRequests::send($this, $page, 'saveDetails', UpdateRequests::JSON)->assertNotFound();
});

it('can save the abilities of a role that maps an ability that the catalogue no longer lists, which the save drops', function () {
    $role = Directory::role('editor', 'Editor');
    $role->syncAbilities(['forum.topics.move']);
    Role::query()->whereKey($role->getKey())->firstOrFail()->abilities()->create(['ability' => 'gone.long.ago']);
    Directory::confirmed();

    $page = editing(Directory::owner(), 'editor');

    expect($page->get('abilities'))->toBe(['forum.topics.move']);

    $page->call('saveAbilities')->assertHasNoErrors();

    expect(mappedTo('editor'))->toBe(['forum.topics.move']);
});
