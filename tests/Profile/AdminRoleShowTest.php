<?php

declare(strict_types=1);

use Livewire\Component;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Studeo\Identity\Models\Role;
use Studeo\Identity\Screens;
use Studeo\Identity\Support\AbilityRegistry;
use Studeo\IdentityLivewire\Livewire\AdminRoleShow;
use Studeo\IdentityLivewire\Livewire\RequiresConfirmation;
use Studeo\IdentityLivewire\Livewire\Throttled;
use Studeo\IdentityLivewire\ScreenComponents;
use Studeo\IdentityLivewire\Tests\Fixtures\ProfileUser;
use Studeo\IdentityLivewire\Tests\Support\Directory;
use Studeo\IdentityLivewire\Tests\Support\UpdateRequests;
use Studeo\IdentityLivewire\Tests\TestCase;

/**
 * The screen `admin.roles.show`: one role, read only, for the Owner and the Global Admin. Edit and Delete are shown only to an actor who may define that
 * role (the Owner every role but the owner role, a Global Admin the tiers `ordinary` and `domain_admin`); the Actions decide again.
 */
beforeEach(function () {
    config()->set('identity.confirmation_timeout', 900);
    app(AbilityRegistry::class)->register(['forum.topics.move', 'forum.topics.pin', 'blog.posts.publish']);
});

function rolePath(string $slug): string
{
    return route(Screens::name('admin.roles.show'), ['role' => $slug]);
}

/**
 * @return Testable<Component>
 */
function showRole(ProfileUser $actor, string $slug): Testable
{
    return Livewire::actingAs($actor)->test(AdminRoleShow::class, ['role' => $slug]);
}

it('provides the screen', function () {
    expect(ScreenComponents::all())->toHaveKey('admin.roles.show');
});

it('sends a guest to the sign-in', function () {
    /** @var TestCase $this */
    Directory::role('editor', 'Editor');

    $this->get(rolePath('editor'))->assertRedirect(route('login'));
});

it('refuses a user without role rights and a Domain Admin, and shows the role to the Owner and a Global Admin', function (string $who, int $status) {
    /** @var TestCase $this */
    Directory::role('editor', 'Editor');

    $this->actingAs(Directory::$who())->get(rolePath('editor'))->assertStatus($status);
})->with([['delegate', 403], ['domainAdmin', 403], ['owner', 200], ['globalAdmin', 200]]);

it('answers 404 for a role that is not there', function () {
    /** @var TestCase $this */
    $this->actingAs(Directory::owner())->get(rolePath('no-such-role'))->assertNotFound();
});

it('shows the details, the tier, the domain, the holders and the abilities of the role', function () {
    $role = Directory::role('moderator', 'Moderator', 'domain_admin', 'forum');
    $role->update(['description' => 'Keeps the forum tidy']);
    $role->syncAbilities(['forum.topics.move']);
    $role->users()->attach(Directory::person('Pat Person', 'pat@example.test')->getKey());

    $html = showRole(Directory::owner(), 'moderator')->html();

    expect($html)->toContain('Moderator')
        ->and($html)->toContain('Keeps the forum tidy')
        ->and($html)->toContain('data-identity-role-tier="domain_admin"')
        ->and($html)->toContain('data-identity-role-domain="forum"')
        ->and($html)->toContain('data-identity-role-holders="1"')
        ->and($html)->toContain('forum.topics.move')
        ->and($html)->not->toContain('forum.topics.pin');
});

it('says so when the role maps no ability, and shows the Owner badge on the owner role', function () {
    Directory::role('editor', 'Editor');

    expect(showRole(Directory::owner(), 'editor')->html())->toContain('data-identity-role-no-abilities')
        ->and(showRole(Directory::owner(), 'editor')->html())->not->toContain('data-identity-role-owner')
        ->and(showRole(Directory::owner(), 'admin')->html())->toContain('data-identity-role-owner');
});

it('shows Edit and Delete to the Owner for a role of each tier, and neither for the owner role', function () {
    Directory::role('editor', 'Editor');
    Directory::role('moderator', 'Moderator', 'domain_admin', 'forum');
    Directory::role('super', 'Super', 'global_admin');
    $owner = Directory::owner();

    foreach (['editor', 'moderator', 'super'] as $slug) {
        $html = showRole($owner, $slug)->html();

        expect($html)->toContain('data-identity-role-delete')
            ->and($html)->toContain('data-identity-role-edit')
            ->and($html)->toContain('href="'.route(Screens::name('admin.roles.edit'), ['role' => $slug]).'"');
    }

    $own = showRole($owner, 'admin')->html();

    expect($own)->not->toContain('data-identity-role-delete')
        ->and($own)->not->toContain('data-identity-role-edit');
});

it('shows Edit and Delete to a Global Admin only for the tiers ordinary and domain_admin, and shows nothing else of them', function () {
    Directory::role('editor', 'Editor');
    Directory::role('moderator', 'Moderator', 'domain_admin', 'forum');
    Directory::role('super', 'Super', 'global_admin');
    $global = Directory::globalAdmin();

    foreach (['editor', 'moderator'] as $slug) {
        expect(showRole($global, $slug)->html())->toContain('data-identity-role-delete')
            ->and(showRole($global, $slug)->html())->toContain('data-identity-role-edit');
    }

    foreach (['super', 'global', 'admin'] as $slug) {
        $html = showRole($global, $slug)->html();

        expect($html)->not->toContain('data-identity-role-delete')
            ->and($html)->not->toContain('data-identity-role-edit')
            ->and($html)->not->toContain('data-identity-role-delete-dialog');
    }
});

it('has the confirmation first and the limiter of the administrator second on the method that deletes', function () {
    $method = new ReflectionMethod(AdminRoleShow::class, 'destroy');
    $attributes = array_map(fn (ReflectionAttribute $attribute): string => $attribute->getName(), $method->getAttributes());

    expect($attributes)->toBe([RequiresConfirmation::class, Throttled::class])
        ->and($method->getAttributes(Throttled::class)[0]->getArguments())->toBe(['admin']);
});

it('keeps the slug in a locked property', function () {
    Directory::role('editor', 'Editor');

    expect(fn () => showRole(Directory::owner(), 'editor')->set('slug', 'admin'))->toThrow(CannotUpdateLockedPropertyException::class);
});

it('deletes an unused role, leaves for the list and says so', function () {
    Directory::role('editor', 'Editor');
    Directory::confirmed();

    showRole(Directory::owner(), 'editor')
        ->call('destroy')
        ->assertDispatched('studeo:toast', variant: 'success')
        ->assertRedirect(Screens::path((string) Screens::then('admin.roles.show', 'destroy')));

    expect(Role::query()->where('slug', 'editor')->exists())->toBeFalse();
});

it('is stopped with 423 when the confirmation has run out, and the role stays', function () {
    Directory::role('editor', 'Editor');

    showRole(Directory::owner(), 'editor')->call('destroy')->assertStatus(423);

    expect(Role::query()->where('slug', 'editor')->exists())->toBeTrue();
});

it('shows the refusal of Identity as a danger toast when the role is held, and the role stays', function () {
    Directory::role('editor', 'Editor')->users()->attach(Directory::person('Pat Person', 'pat@example.test')->getKey());
    Directory::confirmed();

    showRole(Directory::owner(), 'editor')
        ->call('destroy')
        ->assertDispatched('studeo:toast', variant: 'danger', message: 'The role [editor] is held by users. Remove it from them before deleting it.')
        ->assertNoRedirect();

    expect(Role::query()->where('slug', 'editor')->exists())->toBeTrue();
});

it('refuses with 403 a delete that a forged call sends for a role the actor may not define, before the method runs', function (string $who, string $slug) {
    /** @var TestCase $this */
    Directory::role('super', 'Super', 'global_admin');
    Directory::role((string) config('identity.owner_role'), 'Administrator');
    $actor = Directory::$who();
    Directory::confirmed();

    $this->actingAs($actor);
    $page = $this->get(rolePath($slug));
    $this->actingAs(ProfileUser::query()->whereKey($actor->getKey())->firstOrFail());

    UpdateRequests::send($this, $page, 'destroy', UpdateRequests::JSON)->assertForbidden();

    expect(Role::query()->where('slug', $slug)->exists())->toBeTrue();
})->with([
    'the Owner, the owner role' => ['owner', 'admin'],
    'a Global Admin, a global_admin role' => ['globalAdmin', 'super'],
]);

it('refuses with 403 the delete of a role that became a global_admin role while the Global Admin had the page open', function () {
    /** @var TestCase $this */
    $role = Directory::role('editor', 'Editor');
    $global = Directory::globalAdmin();
    Directory::confirmed();

    $this->actingAs($global);
    $page = $this->get(rolePath('editor'));
    $role->update(['tier' => 'global_admin']);
    $this->actingAs(ProfileUser::query()->whereKey($global->getKey())->firstOrFail());

    UpdateRequests::send($this, $page, 'destroy', UpdateRequests::JSON)->assertForbidden();

    expect(Role::query()->where('slug', 'editor')->exists())->toBeTrue();
});

it('still shows the Action refusal as a danger toast when the hook lets the call through and Identity refuses: the default role is held by nobody yet cannot go', function () {
    Directory::role('editor', 'Editor');
    config()->set('identity.default_role', 'editor');
    Directory::confirmed();

    showRole(Directory::owner(), 'editor')->call('destroy')->assertDispatched('studeo:toast', variant: 'danger')->assertNoRedirect();

    expect(Role::query()->where('slug', 'editor')->exists())->toBeTrue();
});

it('refuses the next update of a Global Admin who was demoted while the page is open, and the role stays', function () {
    /** @var TestCase $this */
    Directory::role('editor', 'Editor');
    $global = Directory::globalAdmin();
    Directory::confirmed();

    $this->actingAs($global);
    $page = $this->get(rolePath('editor'));
    Role::query()->where('slug', 'global')->update(['tier' => 'ordinary']);
    $this->actingAs(ProfileUser::query()->whereKey($global->getKey())->firstOrFail());

    UpdateRequests::send($this, $page, 'destroy', UpdateRequests::JSON)->assertForbidden();

    expect(Role::query()->where('slug', 'editor')->exists())->toBeTrue();
});

it('answers 404 to an update when the role is gone', function () {
    /** @var TestCase $this */
    $role = Directory::role('editor', 'Editor');
    Directory::confirmed();

    $this->actingAs(Directory::owner());
    $page = $this->get(rolePath('editor'));
    $role->delete();

    UpdateRequests::send($this, $page, 'destroy', UpdateRequests::JSON)->assertNotFound();
});
