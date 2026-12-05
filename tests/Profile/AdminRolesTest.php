<?php

declare(strict_types=1);

use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Studeo\Identity\Models\Role;
use Studeo\Identity\Screens;
use Studeo\IdentityLivewire\Livewire\AdminRoles;
use Studeo\IdentityLivewire\ScreenComponents;
use Studeo\IdentityLivewire\Tests\Fixtures\ProfileUser;
use Studeo\IdentityLivewire\Tests\Support\Directory;
use Studeo\IdentityLivewire\Tests\TestCase;

/**
 * The screen `admin.roles.index`: the roles for the Owner and the Global Admin. The table grows with the number of roles: up to ten rows a plain
 * table, over ten a search, the order and a filter by tier, over twenty-five the pages too. A setting that does not apply to the size is ignored.
 */
beforeEach(function () {
    config()->set('identity.confirmation_timeout', 900);
});

/**
 * Makes ordinary roles until the table holds exactly this many roles (the Owner's own role counts).
 */
function rolesTotal(int $total): void
{
    Directory::role((string) config('identity.owner_role'), 'Administrator');
    $made = 0;

    while (Role::query()->count() < $total) {
        $made++;
        Directory::role(sprintf('role-%03d', $made), sprintf('Role %03d', $made));
    }
}

/**
 * @return Testable<Component>
 */
function rolesPage(?ProfileUser $actor = null): Testable
{
    return Livewire::actingAs($actor ?? Directory::owner())->test(AdminRoles::class);
}

it('provides the screen', function () {
    expect(ScreenComponents::all())->toHaveKey('admin.roles.index');
});

it('sends a guest to the sign-in', function () {
    /** @var TestCase $this */
    $this->get(Screens::path('admin.roles.index'))->assertRedirect(route('login'));
});

it('refuses a user without role rights and a Domain Admin', function (string $who) {
    /** @var TestCase $this */
    $this->actingAs(Directory::$who())->get(Screens::path('admin.roles.index'))->assertForbidden();
})->with(['delegate', 'domainAdmin']);

it('shows the roles to the Owner and to a Global Admin', function (string $who) {
    /** @var TestCase $this */
    Directory::role('editor', 'Editor');

    $this->actingAs(Directory::$who())->get(Screens::path('admin.roles.index'))->assertOk()->assertSee('Editor');
})->with(['owner', 'globalAdmin']);

it('shows a row for each role with the Owner badge, the tier, the domain and the number of holders', function () {
    Directory::role('moderator', 'Moderator', 'domain_admin', 'forum');
    Directory::role('editor', 'Editor')->users()->attach(Directory::person('Pat Person', 'pat@example.test')->getKey());

    $html = rolesPage()->html();

    expect($html)->toContain('data-identity-role="moderator"')
        ->and($html)->toContain('data-identity-role="editor"')
        ->and($html)->toContain('data-identity-role-tier="domain_admin"')
        ->and($html)->toContain('data-identity-role-tier="ordinary"')
        ->and($html)->toContain('data-identity-role-domain="forum"')
        ->and(preg_match_all('/ data-identity-role-owner[= >]/', $html))->toBe(1)
        ->and($html)->toContain(Screens::path('admin.roles.create'))
        ->and($html)->toContain(route(Screens::name('admin.roles.show'), ['role' => 'editor']));
});

it('is a plain table up to ten roles: no search, no order, no filter, no pages', function () {
    rolesTotal(10);
    $html = rolesPage()->html();

    expect(Role::query()->count())->toBe(10)
        ->and($html)->not->toContain('data-identity-roles-toolbar')
        ->and($html)->not->toContain('data-studeo-pagination')
        ->and($html)->not->toContain('data-identity-roles-sort')
        ->and(substr_count($html, 'data-identity-role="'))->toBe(10);

});

it('gets a search, the order and a filter by tier over ten roles, and still no pages', function () {
    rolesTotal(11);
    $html = rolesPage()->html();

    expect(Role::query()->count())->toBe(11)
        ->and($html)->toContain('data-identity-roles-toolbar')
        ->and($html)->toContain('data-identity-roles-search')
        ->and($html)->toContain('data-identity-roles-tier-filter')
        ->and($html)->toContain('data-identity-roles-sort')
        ->and($html)->not->toContain('data-studeo-pagination')
        ->and(substr_count($html, 'data-identity-role="'))->toBe(11);
});

it('has no pages up to twenty-five roles and pages over twenty-five', function () {
    rolesTotal(25);
    $html = rolesPage()->html();

    expect($html)->toContain('data-identity-roles-toolbar')
        ->and($html)->not->toContain('data-studeo-pagination')
        ->and(substr_count($html, 'data-identity-role="'))->toBe(25);

    rolesTotal(26);
    $paged = rolesPage()->html();

    expect($paged)->toContain('data-studeo-pagination')
        ->and(substr_count($paged, 'data-identity-role="'))->toBe(25);
});

it('shows the second page of a long list', function () {
    rolesTotal(30);

    $html = rolesPage()->set('page', 2)->html();

    expect(substr_count($html, 'data-identity-role="'))->toBe(5);
});

it('ignores the search, the filter and the page when the list is too short for them', function () {
    Directory::role('editor', 'Editor');
    Directory::role('moderator', 'Moderator', 'domain_admin', 'forum');

    $html = rolesPage()->set('search', 'zzz-no-such-role')->set('tier', 'domain_admin')->set('page', 3)->set('sort', '-name')->html();

    expect($html)->toContain('data-identity-role="editor"')
        ->and($html)->toContain('data-identity-role="moderator"')
        ->and($html)->toContain('data-identity-role="admin"');
});

it('shows the last page when the page of the address is beyond it', function () {
    rolesTotal(30);

    expect(substr_count(rolesPage()->set('page', 9)->html(), 'data-identity-role="'))->toBe(5);
});

it('ignores the page over a list that fits on one page, however short', function () {
    rolesTotal(15);

    $html = rolesPage()->set('page', 2)->html();

    expect(substr_count($html, 'data-identity-role="'))->toBe(15);
});

it('searches the name, the slug and the description over ten roles', function () {
    rolesTotal(12);
    Directory::role('zebra-keeper', 'Keeper of animals');
    Role::query()->where('slug', 'role-003')->update(['description' => 'Handles the Quagga queue']);

    $found = fn (string $search): string => rolesPage()->set('search', $search)->html();

    expect($found('zebra'))->toContain('data-identity-role="zebra-keeper"')
        ->and($found('zebra'))->not->toContain('data-identity-role="role-001"')
        ->and($found('keeper of'))->toContain('data-identity-role="zebra-keeper"')
        ->and($found('QUAGGA'))->toContain('data-identity-role="role-003"')
        ->and($found('QUAGGA'))->not->toContain('data-identity-role="zebra-keeper"');
});

it('filters by tier over ten roles and ignores a tier that is not one', function () {
    rolesTotal(12);
    Directory::role('moderator', 'Moderator', 'domain_admin', 'forum');

    $filtered = rolesPage()->set('tier', 'domain_admin')->html();
    $unknown = rolesPage()->set('tier', 'wizard')->html();

    expect($filtered)->toContain('data-identity-role="moderator"')
        ->and($filtered)->not->toContain('data-identity-role="role-001"')
        ->and(substr_count($unknown, 'data-identity-role="'))->toBe(13);
});

it('orders by name, slug and tier in both directions, and falls back to the slug for an order that is not one', function () {
    rolesTotal(12);
    Directory::role('aaa', 'Zulu role');
    Directory::role('bbb', 'Alpha role');

    $order = fn (string $sort): array => (function (string $html): array {
        preg_match_all('/data-identity-role="([^"]+)"/', $html, $found);

        return $found[1];
    })(rolesPage()->set('sort', $sort)->html());

    expect($order('name')[0])->toBe('admin')
        ->and($order('-name')[0])->toBe('aaa')
        ->and($order('slug')[0])->toBe('aaa')
        ->and($order('-slug')[0])->toBe('role-011')
        ->and($order('wizard')[0])->toBe('aaa')
        ->and($order('-wizard')[0])->toBe('aaa');
});

it('shows only what the list that Identity gives holds: the count is the count of that list', function () {
    rolesTotal(10);

    expect(rolesPage()->html())->not->toContain('data-identity-roles-toolbar');

    Directory::role('one-more', 'One more');

    expect(rolesPage()->html())->toContain('data-identity-roles-toolbar');
});

it('survives an address with settings of the wrong shape', function (string $query) {
    /** @var TestCase $this */
    rolesTotal(12);

    $this->actingAs(Directory::owner())->get(Screens::path('admin.roles.index').$query)->assertOk();
})->with(['?page=abc', '?page[]=1', '?search[]=x', '?tier[]=x', '?sort[]=x']);

it('takes the two limits from the configuration, and falls back to the defaults for a value that is not a whole number of at least one', function () {
    rolesTotal(6);
    config()->set('identity-livewire.roles_search_above', 5);
    config()->set('identity-livewire.roles_paginate_above', 6);

    expect(rolesPage()->html())->toContain('data-identity-roles-toolbar')
        ->and(rolesPage()->html())->not->toContain('data-studeo-pagination');

    rolesTotal(7);

    expect(substr_count(rolesPage()->html(), 'data-identity-role="'))->toBe(6)
        ->and(rolesPage()->html())->toContain('data-studeo-pagination');

    config()->set('identity-livewire.roles_search_above', 0);
    config()->set('identity-livewire.roles_paginate_above', 'many');

    expect(rolesPage()->html())->not->toContain('data-identity-roles-toolbar');
});
