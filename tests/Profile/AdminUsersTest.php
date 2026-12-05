<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Notification;
use Livewire\Attributes\Url;
use Livewire\Livewire;
use Studeo\Identity\Models\UserProfile;
use Studeo\Identity\Notifications\UserInvitationNotification;
use Studeo\Identity\Screens;
use Studeo\Identity\Support\UserListLimits;
use Studeo\IdentityLivewire\Livewire\AdminUsers;
use Studeo\IdentityLivewire\Livewire\RequiresConfirmation;
use Studeo\IdentityLivewire\Livewire\Throttled;
use Studeo\IdentityLivewire\ScreenComponents;
use Studeo\IdentityLivewire\Tests\Fixtures\ProfileUser;
use Studeo\IdentityLivewire\Tests\Support\Directory;
use Studeo\IdentityLivewire\Tests\Support\UpdateRequests;
use Studeo\IdentityLivewire\Tests\TestCase;

/**
 * The screen `admin.users.index`: the list of the users for the administrator, on the Actions of Identity and the table of blade-ui.
 */
beforeEach(function () {
    config()->set('identity.confirmation_timeout', 900);
});

it('provides the list, behind the sign-in and the administrator role', function () {
    expect(ScreenComponents::all())->toHaveKey('admin.users.index');

});

it('sends a guest of the list to the sign-in', function () {
    /** @var TestCase $this */
    $this->get(Screens::path('admin.users.index'))->assertRedirect(route('login'));
});

it('refuses a user who is not an administrator the list', function () {
    /** @var TestCase $this */
    $this->actingAs(Directory::delegate())->get(Screens::path('admin.users.index'))->assertForbidden();
});

it('shows the list to an administrator', function () {
    /** @var TestCase $this */
    $this->actingAs(Directory::administrator())->get(Screens::path('admin.users.index'))->assertOk();
});

it('lists the users in a striped table with the name, the address, the status and a link to create one', function () {
    $admin = Directory::administrator();
    Directory::suspended();
    Directory::invited();

    $html = Livewire::actingAs($admin)->test(AdminUsers::class)->html();

    expect($html)->toContain('data-studeo-data-table')
        ->and($html)->toContain('even:bg-')
        ->and($html)->toContain('Sam Suspended')->and($html)->toContain('gone@example.test')
        ->and($html)->toContain('Ina Invited')
        ->and($html)->toContain('data-identity-user-status="suspended"')
        ->and($html)->toContain('href="'.Screens::path('admin.users.create').'"');
});

it('keeps the page, the order, the filters and the search in the address, and nothing else in a property', function () {
    $properties = [];
    foreach ((new ReflectionClass(AdminUsers::class))->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
        $properties[$property->getName()] = count($property->getAttributes(Url::class)) === 1;
    }

    expect($properties)->toBe(['page' => true, 'perPage' => true, 'sort' => true, 'status' => true, 'invitation' => true, 'role' => true, 'search' => true]);
});

it('filters by status, by invitation and by search, from the address', function () {
    $admin = Directory::administrator();
    Directory::suspended();
    Directory::invited();

    $suspended = Livewire::withQueryParams(['status' => 'suspended'])->actingAs($admin)->test(AdminUsers::class)->html();
    $pending = Livewire::withQueryParams(['invitation' => 'pending'])->actingAs($admin)->test(AdminUsers::class)->html();
    $found = Livewire::withQueryParams(['search' => 'Ina'])->actingAs($admin)->test(AdminUsers::class)->html();

    expect($suspended)->toContain('Sam Suspended');
    expect($suspended)->not->toContain('Ina Invited');
    expect($pending)->toContain('Ina Invited');
    expect($pending)->not->toContain('Sam Suspended');
    expect($found)->toContain('Ina Invited');
    expect($found)->not->toContain('Sam Suspended');
});

it('sorts and pages, from the address', function () {
    $admin = Directory::administrator();
    Directory::suspended();
    Directory::invited();

    $descending = Livewire::withQueryParams(['sort' => '-name', 'per_page' => 1])->actingAs($admin)->test(AdminUsers::class)->html();

    expect($descending)->toContain('Sam Suspended')
        ->and(preg_match_all('~data-identity-user="~', $descending))->toBe(1);
});

it('shows the last page when the address names a page beyond it', function () {
    $admin = Directory::administrator();
    Directory::suspended();
    Directory::invited();

    $html = Livewire::withQueryParams(['page' => 99, 'per_page' => 1])->actingAs($admin)->test(AdminUsers::class)->html();

    expect(preg_match_all('~data-identity-user="~', $html))->toBe(1)
        ->and($html)->toContain('3 results, page 3 of 3');
});

it('shows the last page, with the filters kept, when the address names a page above the largest that Identity accepts', function (int $page) {
    $admin = Directory::administrator();
    Directory::suspended();
    Directory::invited();

    $html = Livewire::withQueryParams(['page' => $page, 'per_page' => 1, 'search' => 'example'])->actingAs($admin)->test(AdminUsers::class)->html();

    expect(preg_match_all('~data-identity-user="~', $html))->toBe(1)
        ->and($html)->toContain('3 results, page 3 of 3')
        ->and($html)->toContain('value="example"');
})->with([
    'one above the largest' => UserListLimits::MAXIMUM_PAGE + 1,
    'the largest integer' => PHP_INT_MAX,
]);

it('writes the links of the table so that they keep the view: the page, the order, the filter and the size, and nothing that is a default', function () {
    $admin = Directory::administrator();
    Directory::suspended();
    Directory::invited();

    $html = Livewire::withQueryParams(['per_page' => 1, 'search' => 'example', 'page' => 2])->actingAs($admin)->test(AdminUsers::class)->html();

    expect($html)->toContain('data-studeo-pagination-previous')
        ->and($html)->toContain('href="/identity/admin/users?search=example&amp;per_page=1"')
        ->and($html)->toContain('href="/identity/admin/users?search=example&amp;per_page=1&amp;page=3"')
        ->and($html)->toContain('href="/identity/admin/users?search=example&amp;sort=-name&amp;per_page=1"');
});

it('does not break on values that the address should never carry: it shows the list as it is without them', function () {
    $admin = Directory::administrator();

    $html = Livewire::withQueryParams(['status' => 'bogus', 'sort' => 'password', 'page' => 99, 'role' => 'nope', 'search' => 'x'])
        ->actingAs($admin)->test(AdminUsers::class)->assertOk()->html();

    expect($html)->toContain('data-studeo-data-table');
});

it('offers the resend button only to a user whose invitation is pending and who is not suspended', function () {
    $admin = Directory::administrator();
    $invited = Directory::invited();
    $suspendedInvited = Directory::invited('late@example.test');
    UserProfile::query()->where('user_id', $suspendedInvited->getKey())->update(['suspended_at' => now()]);
    Directory::suspended();

    $html = Livewire::actingAs($admin)->test(AdminUsers::class)->html();

    expect(substr_count($html, 'data-identity-user-resend'))->toBe(1)
        ->and($html)->toContain('data-identity-user-resend="'.$invited->getKey().'"')
        ->and($html)->toContain('wire:click="resend(&quot;'.$invited->getKey().'&quot;)"');
});

it('has the confirmation first and the limiter of the administrator second on every method that changes something', function () {
    foreach (['resend'] as $method) {
        $attributes = array_map(fn (ReflectionAttribute $attribute): string => $attribute->getName(), (new ReflectionMethod(AdminUsers::class, $method))->getAttributes());

        expect($attributes)->toBe([RequiresConfirmation::class, Throttled::class], $method);
        expect((new ReflectionMethod(AdminUsers::class, $method))->getAttributes(Throttled::class)[0]->getArguments())->toBe(['admin']);
    }
});

it('sends the invitation again and says so', function () {
    Notification::fake();
    $admin = Directory::administrator();
    $invited = Directory::invited();
    Directory::confirmed();

    Livewire::actingAs($admin)->test(AdminUsers::class)
        ->call('resend', (string) $invited->getKey())
        ->assertDispatched('studeo:toast', fn (string $event, array $params): bool => $params['variant'] === 'success');

    Notification::assertSentTo($invited, UserInvitationNotification::class);
});

it('does not send an invitation to a user who has none pending, and says so', function () {
    Notification::fake();
    $admin = Directory::administrator();
    $plain = Directory::person('Plain Person', 'plain@example.test');
    Directory::confirmed();

    Livewire::actingAs($admin)->test(AdminUsers::class)
        ->call('resend', (string) $plain->getKey())
        ->assertDispatched('studeo:toast', fn (string $event, array $params): bool => $params['variant'] === 'danger');

    Notification::assertNothingSent();
});

it('says that a user who is gone is gone, and sends nothing', function () {
    Notification::fake();
    $admin = Directory::administrator();
    Directory::confirmed();

    Livewire::actingAs($admin)->test(AdminUsers::class)
        ->call('resend', '999999')
        ->assertDispatched('studeo:toast', fn (string $event, array $params): bool => $params['variant'] === 'danger');

    Notification::assertNothingSent();
});

it('asks for the confirmation before it resends, and sends nothing without it', function () {
    /** @var TestCase $this */
    Notification::fake();
    $admin = Directory::administrator();
    $invited = Directory::invited();

    $this->actingAs($admin);
    $page = $this->get(Screens::path('admin.users.index'));

    UpdateRequests::send($this, $page, 'resend', UpdateRequests::JSON, [(string) $invited->getKey()])->assertStatus(423);

    Notification::assertNothingSent();
});

it('refuses the next update of an administrator who is suspended while the page is open, and the action does not run', function () {
    /** @var TestCase $this */
    Notification::fake();
    $admin = Directory::administrator();
    $invited = Directory::invited();
    Directory::confirmed();

    $this->actingAs($admin);
    $page = $this->get(Screens::path('admin.users.index'));
    UserProfile::query()->where('user_id', $admin->getKey())->update(['suspended_at' => now()]);

    UpdateRequests::send($this, $page, 'resend', UpdateRequests::JSON, [(string) $invited->getKey()])->assertForbidden();

    Notification::assertNothingSent();
});

it('refuses the next update of an administrator who lost the role while the page is open, and the action does not run', function () {
    /** @var TestCase $this */
    Notification::fake();
    $admin = Directory::administrator();
    $invited = Directory::invited();
    Directory::confirmed();

    $this->actingAs($admin);
    $page = $this->get(Screens::path('admin.users.index'));
    Directory::role((string) config('identity.owner_role'), 'Administrator')->users()->detach($admin->getKey());

    // A request of its own reads the user again: the object of the first request has the roles of that moment in its memory.
    $this->actingAs(ProfileUser::query()->where('id', $admin->getKey())->firstOrFail());

    UpdateRequests::send($this, $page, 'resend', UpdateRequests::JSON, [(string) $invited->getKey()])->assertForbidden();

    Notification::assertNothingSent();
});

it('does not let a restricted administrator use the list: the page that the update came from is the list, not the screen that the restriction allows', function () {
    /** @var TestCase $this */
    Notification::fake();
    $admin = Directory::administrator();
    $invited = Directory::invited();
    Directory::confirmed();

    $this->actingAs($admin);
    $page = $this->get(Screens::path('admin.users.index'));
    UserProfile::query()->where('user_id', $admin->getKey())->update(['password_change_required_at' => now()]);

    $answer = UpdateRequests::send($this, $page, 'resend', UpdateRequests::JSON, [(string) $invited->getKey()]);

    expect($answer->getStatusCode())->toBe(428);
    Notification::assertNothingSent();
});

it('shows a sensible list, never an error, for any value of the address that a person or a script could write', function (string $query) {
    /** @var TestCase $this */
    $this->actingAs(Directory::administrator());

    $page = $this->get(Screens::path('admin.users.index').'?'.$query)->assertOk();
    $html = (string) $page->getContent();

    expect(preg_match_all('~data-identity-user="~', $html))->toBeGreaterThanOrEqual(1)
        ->and(preg_match_all('~data-identity-user="~', $html))->toBeLessThanOrEqual(100)
        ->and($html)->toMatch('~<option[^>]*value="(10|25|50|100)"[^>]*selected~');
})->with([
    'a size that is no number' => 'per_page=abc',
    'a size that is too large' => 'per_page=1000',
    'a size of zero' => 'per_page=0',
    'a negative size' => 'per_page=-5',
    'an empty size' => 'per_page=',
    'a size as a list' => 'per_page[]=3',
    'a page that is no number' => 'page=abc',
    'a page of zero' => 'page=0',
    'a negative page' => 'page=-3',
    'a page that is no whole number' => 'page=1.5',
    'a page too large for an integer' => 'page=99999999999999999999',
    'an order as a list' => 'sort[]=x',
    'a search as a list' => 'search[]=x',
    'a filter as a map' => 'status[a]=b',
]);
