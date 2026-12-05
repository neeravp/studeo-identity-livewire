<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Studeo\Identity\Notifications\UserInvitationNotification;
use Studeo\Identity\Screens;
use Studeo\IdentityLivewire\Livewire\AdminUserCreate;
use Studeo\IdentityLivewire\Livewire\RequiresConfirmation;
use Studeo\IdentityLivewire\Livewire\Throttled;
use Studeo\IdentityLivewire\ScreenComponents;
use Studeo\IdentityLivewire\Tests\Fixtures\ProfileUser;
use Studeo\IdentityLivewire\Tests\Support\Directory;
use Studeo\IdentityLivewire\Tests\TestCase;

/**
 * The screen `admin.users.create`: a name, an address and the roles that the administrator may give; Identity makes the account and mails the invitation.
 */
beforeEach(function () {
    config()->set('identity.confirmation_timeout', 900);
    config()->set('identity.owner_role', 'owner');
    Directory::role('editor', 'Editor');
    Directory::role('owner', 'Owner');
});

it('provides the form, behind the sign-in and the administrator role', function () {
    expect(ScreenComponents::all())->toHaveKey('admin.users.create');

});

it('sends a guest of the form to the sign-in', function () {
    /** @var TestCase $this */
    $this->get(Screens::path('admin.users.create'))->assertRedirect(route('login'));
});

it('refuses a user who is not an administrator the form', function () {
    /** @var TestCase $this */
    $this->actingAs(Directory::delegate())->get(Screens::path('admin.users.create'))->assertForbidden();
});

it('shows the form to an administrator', function () {
    /** @var TestCase $this */
    $this->actingAs(Directory::administrator())->get(Screens::path('admin.users.create'))->assertOk();
});

it('offers the roles that Identity says may be given, and nor the owner role', function () {
    $html = Livewire::actingAs(Directory::administrator())->test(AdminUserCreate::class)->html();

    expect($html)->toContain('value="editor"')
        ->and($html)->not->toContain('value="owner"')
        ->and($html)->not->toContain('value="'.config('identity.owner_role').'"');
});

it('has the confirmation first and the limiter of the administrator second on the method that saves', function () {
    $method = new ReflectionMethod(AdminUserCreate::class, 'save');
    $attributes = array_map(fn (ReflectionAttribute $attribute): string => $attribute->getName(), $method->getAttributes());

    expect($attributes)->toBe([RequiresConfirmation::class, Throttled::class])
        ->and($method->getAttributes(Throttled::class)[0]->getArguments())->toBe(['admin']);
});

it('creates the account with the chosen roles, mails the invitation and leaves for the list of users', function () {
    Notification::fake();
    $admin = Directory::administrator();
    Directory::confirmed();

    $page = Livewire::actingAs($admin)->test(AdminUserCreate::class)
        ->set('name', 'New Person')
        ->set('email', 'New.Person@Example.test')
        ->set('roles', ['editor'])
        ->call('save')
        ->assertHasNoErrors();

    $created = ProfileUser::query()->where('email', 'new.person@example.test')->first();

    $page->assertRedirect(Screens::path('admin.users.index'));

    expect($created)->not->toBeNull()
        ->and($created?->hasRole('editor'))->toBeTrue();

    Notification::assertSentTo($created, UserInvitationNotification::class);
});

it('refuses the owner role when it was typed in, shows an alert and creates nothing', function () {
    Notification::fake();
    $admin = Directory::administrator();
    Directory::confirmed();

    $component = Livewire::actingAs($admin)->test(AdminUserCreate::class)
        ->set('name', 'Sneaky Person')
        ->set('email', 'sneaky@example.test')
        ->set('roles', ['owner'])
        ->call('save')
        ->assertNoRedirect();

    expect($component->html())->toContain('data-identity-form-alert')
        ->and(ProfileUser::query()->where('email', 'sneaky@example.test')->exists())->toBeFalse();

    Notification::assertNothingSent();
});

it('shows the errors of the rules of Identity at the fields and creates nothing', function () {
    Notification::fake();
    Directory::confirmed();

    Livewire::actingAs(Directory::administrator())->test(AdminUserCreate::class)
        ->set('name', '')
        ->set('email', 'not-an-address')
        ->call('save')
        ->assertHasErrors(['name', 'email'])
        ->assertNoRedirect();

    Notification::assertNothingSent();
});

it('does not create an account for an address that is taken', function () {
    Notification::fake();
    $admin = Directory::administrator();
    Directory::confirmed();

    Livewire::actingAs($admin)->test(AdminUserCreate::class)
        ->set('name', 'Twin Person')
        ->set('email', (string) $admin->getAttribute('email'))
        ->call('save')
        ->assertHasErrors(['email']);

    Notification::assertNothingSent();
});

it('is stopped with 423 when the confirmation has run out, and creates nothing', function () {
    Notification::fake();

    Livewire::actingAs(Directory::administrator())->test(AdminUserCreate::class)
        ->set('name', 'Late Person')
        ->set('email', 'late@example.test')
        ->call('save')
        ->assertStatus(423);

    expect(ProfileUser::query()->where('email', 'late@example.test')->exists())->toBeFalse();
});

it('checks the address live with the Action of Identity, which needs no confirmation', function () {
    $admin = Directory::administrator();
    $component = Livewire::actingAs($admin)->test(AdminUserCreate::class);

    $component->call('checkEmail', 'free@example.test')->assertReturned(['state' => 'available']);
    $component->call('checkEmail', (string) $admin->getAttribute('email'))->assertReturned(['state' => 'taken']);
    $component->call('checkEmail', 'nonsense')->assertReturned(['state' => 'invalid_format']);
});
