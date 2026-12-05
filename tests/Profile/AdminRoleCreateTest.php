<?php

declare(strict_types=1);

use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Studeo\Identity\Models\Role;
use Studeo\Identity\Screens;
use Studeo\Identity\Support\AbilityRegistry;
use Studeo\IdentityLivewire\Livewire\AdminRoleCreate;
use Studeo\IdentityLivewire\Livewire\RequiresConfirmation;
use Studeo\IdentityLivewire\Livewire\Throttled;
use Studeo\IdentityLivewire\ScreenComponents;
use Studeo\IdentityLivewire\Tests\Fixtures\ProfileUser;
use Studeo\IdentityLivewire\Tests\Support\Directory;
use Studeo\IdentityLivewire\Tests\TestCase;

/**
 * The screen `admin.roles.create`: a name, a slug that is checked as it is typed, a description, a tier (only the tiers that the actor may define) and
 * a domain (only for the tiers that take one, chosen from the domains of the abilities). Identity makes the role; the screen decides nothing about it.
 */
beforeEach(function () {
    config()->set('identity.confirmation_timeout', 900);
    app(AbilityRegistry::class)->register(['forum.topics.move', 'app.forum.export', 'blog.posts.publish']);
});

/**
 * @return Testable<Component>
 */
function creating(ProfileUser $actor): Testable
{
    return Livewire::actingAs($actor)->test(AdminRoleCreate::class);
}

/**
 * @param  Testable<Component>  $page
 * @return Testable<Component>
 */
function fillForm(Testable $page, string $slug = 'editor', string $tier = 'ordinary', string $domain = ''): Testable
{
    return $page->set('name', ucfirst($slug))->set('slug', $slug)->set('description', 'About '.$slug)->set('tier', $tier)->set('domain', $domain);
}

it('provides the screen', function () {
    expect(ScreenComponents::all())->toHaveKey('admin.roles.create');
});

it('sends a guest to the sign-in', function () {
    /** @var TestCase $this */
    $this->get(Screens::path('admin.roles.create'))->assertRedirect(route('login'));
});

it('refuses a user without role rights and a Domain Admin, and shows the form to the Owner and a Global Admin', function (string $who, int $status) {
    /** @var TestCase $this */
    $this->actingAs(Directory::$who())->get(Screens::path('admin.roles.create'))->assertStatus($status);
})->with([['delegate', 403], ['domainAdmin', 403], ['owner', 200], ['globalAdmin', 200]]);

it('has the confirmation first and the limiter of the administrator second on the method that saves', function () {
    $method = new ReflectionMethod(AdminRoleCreate::class, 'save');
    $attributes = array_map(fn (ReflectionAttribute $attribute): string => $attribute->getName(), $method->getAttributes());

    expect($attributes)->toBe([RequiresConfirmation::class, Throttled::class])
        ->and($method->getAttributes(Throttled::class)[0]->getArguments())->toBe(['admin']);
});

it('offers the Owner the three tiers and a Global Admin only the two below', function () {
    $owner = creating(Directory::owner())->html();
    $global = creating(Directory::globalAdmin())->html();

    expect($owner)->toContain('value="global_admin"')->toContain('value="domain_admin"')->toContain('value="ordinary"')
        ->and($global)->not->toContain('value="global_admin"')
        ->and($global)->toContain('value="domain_admin"')->toContain('value="ordinary"');
});

it('offers the domains of the abilities, the first segment after an optional app, and neither app nor identity', function () {
    $html = creating(Directory::owner())->html();

    expect($html)->toContain('value="forum"')
        ->and($html)->toContain('value="blog"')
        ->and($html)->not->toContain('value="app"')
        ->and($html)->not->toContain('value="identity"')
        ->and(substr_count($html, 'value="forum"'))->toBe(1);
});

it('shows the domain field for the tiers that take a domain and not for global_admin', function () {
    $page = creating(Directory::owner());

    expect($page->set('tier', 'domain_admin')->html())->toContain('data-identity-role-domain-field')
        ->and($page->set('tier', 'ordinary')->html())->toContain('data-identity-role-domain-field')
        ->and($page->set('tier', 'global_admin')->html())->not->toContain('data-identity-role-domain-field');
});

it('creates an ordinary role and leaves for its page', function () {
    $owner = Directory::owner();
    Directory::confirmed();

    fillForm(creating($owner))->call('save')->assertHasNoErrors()->assertRedirect(route(Screens::name((string) Screens::then('admin.roles.create', 'store')), ['role' => 'editor']));

    $role = Role::query()->where('slug', 'editor')->firstOrFail();

    expect($role->name)->toBe('Editor')
        ->and($role->description)->toBe('About editor')
        ->and($role->tier->value)->toBe('ordinary')
        ->and($role->domain)->toBeNull();
});

it('creates a role of tier domain_admin with its domain', function () {
    $owner = Directory::owner();
    Directory::confirmed();

    fillForm(creating($owner), 'moderator', 'domain_admin', 'forum')->call('save')->assertHasNoErrors();

    $role = Role::query()->where('slug', 'moderator')->firstOrFail();

    expect($role->tier->value)->toBe('domain_admin')->and($role->domain)->toBe('forum');
});

it('lets the Owner create a global_admin role and drops a domain that was sent with it', function () {
    $owner = Directory::owner();
    Directory::confirmed();

    fillForm(creating($owner), 'super', 'global_admin', 'forum')->call('save')->assertHasNoErrors();

    $role = Role::query()->where('slug', 'super')->firstOrFail();

    expect($role->tier->value)->toBe('global_admin')->and($role->domain)->toBeNull();
});

it('shows the rule of a field as an error at that field and creates nothing', function () {
    $owner = Directory::owner();
    Directory::role('taken', 'Taken');
    Directory::confirmed();

    creating($owner)->set('name', '')->set('slug', 'Not A Slug!')->call('save')->assertHasErrors(['name', 'slug']);
    fillForm(creating($owner), 'taken')->call('save')->assertHasErrors(['slug']);
    fillForm(creating($owner), 'moderator', 'domain_admin', '')->call('save')->assertHasErrors(['domain']);

    expect(Role::query()->whereIn('slug', ['moderator', 'not-a-slug'])->exists())->toBeFalse();
});

it('shows any other refusal of Identity as a danger toast and creates nothing: the owner slug, an unknown domain', function () {
    $owner = Directory::owner();
    Directory::confirmed();

    fillForm(creating($owner), 'admin')->call('save')->assertDispatched('studeo:toast', variant: 'danger')->assertNoRedirect();
    fillForm(creating($owner), 'moderator', 'domain_admin', 'nowhere')->call('save')->assertDispatched('studeo:toast', variant: 'danger')->assertNoRedirect();

    expect(Role::query()->count())->toBe(1);
});

it('refuses a Global Admin who forges the tier global_admin, with a danger toast, and creates nothing', function () {
    $global = Directory::globalAdmin();
    Directory::confirmed();

    fillForm(creating($global), 'super', 'global_admin')->call('save')->assertDispatched('studeo:toast', variant: 'danger')->assertNoRedirect();

    expect(Role::query()->where('slug', 'super')->exists())->toBeFalse();
});

it('is stopped with 423 when the confirmation has run out, and creates nothing', function () {
    fillForm(creating(Directory::owner()))->call('save')->assertStatus(423);

    expect(Role::query()->where('slug', 'editor')->exists())->toBeFalse();
});

it('checks the slug live with the Action of Identity', function () {
    Directory::role('taken', 'Taken');
    $page = creating(Directory::owner());

    $page->call('checkSlug', 'free-slug')->assertReturned(['state' => 'available']);
    $page->call('checkSlug', 'taken')->assertReturned(['state' => 'taken']);
    $page->call('checkSlug', 'Not A Slug!')->assertReturned(['state' => 'invalid_format']);
    $page->call('checkSlug', 'admin')->assertReturned(['state' => 'reserved']);
});
