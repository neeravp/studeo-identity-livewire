<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Studeo\Identity\Models\UserProfile;
use Studeo\Identity\Notifications\AdministratorRoleReceivedNotification;
use Studeo\Identity\Screens;
use Studeo\IdentityLivewire\Livewire\OwnerHandover;
use Studeo\IdentityLivewire\Livewire\RequiresConfirmation;
use Studeo\IdentityLivewire\Livewire\Throttled;
use Studeo\IdentityLivewire\ScreenComponents;
use Studeo\IdentityLivewire\Tests\Fixtures\ProfileUser;
use Studeo\IdentityLivewire\Tests\Support\Directory;
use Studeo\IdentityLivewire\Tests\Support\UpdateRequests;
use Studeo\IdentityLivewire\Tests\TestCase;

/**
 * The screen `owner.handover.show`: the administrator gives the role to another user and stops being an administrator.
 */
beforeEach(function () {
    config()->set('identity.confirmation_timeout', 900);
});

function holdsAdministratorRole(ProfileUser $user): bool
{
    return Directory::role((string) config('identity.owner_role'), 'Administrator')->users()->whereKey($user->getKey())->exists();
}

it('provides the screen', function () {
    expect(ScreenComponents::all())->toHaveKey('owner.handover.show');
});

it('sends a guest to the sign-in and refuses a user who is not an administrator', function () {
    /** @var TestCase $this */
    $this->get(Screens::path('owner.handover.show'))->assertRedirect(route('login'));
    $this->actingAs(Directory::delegate())->get(Screens::path('owner.handover.show'))->assertForbidden();
});

it('refuses a Global Admin the screen, which only the Owner may use', function () {
    /** @var TestCase $this */
    $this->actingAs(Directory::globalAdmin())->get(Screens::path('owner.handover.show'))->assertForbidden();
});

it('shows the screen to the Owner', function () {
    /** @var TestCase $this */
    $this->actingAs(Directory::administrator())->get(Screens::path('owner.handover.show'))->assertOk();
});

it('offers only the users who can receive the role: active, verified and not administrators', function () {
    $admin = Directory::administrator();
    Directory::administrator('second@example.test');
    $candidate = Directory::delegate();
    Directory::suspended();
    $unverified = Directory::person('Una Unverified', 'una@example.test');
    $unverified->forceFill(['email_verified_at' => null])->save();

    $html = Livewire::actingAs($admin)->test(OwnerHandover::class)->html();

    expect($html)->toContain('value="'.$candidate->getKey().'"')
        ->and($html)->not->toContain('value="'.$admin->getKey().'"')
        ->and($html)->not->toContain('Sam Suspended')
        ->and($html)->not->toContain('Una Unverified')
        ->and($html)->not->toContain('second@example.test');
});

it('narrows the candidates by the search', function () {
    $admin = Directory::administrator();
    Directory::delegate();
    Directory::person('Zed Zebra', 'zed@example.test');

    $html = Livewire::actingAs($admin)->test(OwnerHandover::class)->set('search', 'Zebra')->html();

    expect($html)->toContain('Zed Zebra')->and($html)->not->toContain('Dee Delegate');
});

it('preselects the user that the address names, and offers that user even when the search does not find them', function () {
    $admin = Directory::administrator();
    $heir = Directory::person('Zed Zebra', 'zed@example.test');

    $page = Livewire::withQueryParams(['user' => (string) $heir->getKey()])->actingAs($admin)->test(OwnerHandover::class)->set('search', 'nobody-like-this');

    $page->assertSet('target', (string) $heir->getKey());
    expect($page->html())->toMatch('~<option[^>]*value="'.$heir->getKey().'"[^>]*selected~');
});

it('does not offer a user of the address who cannot receive the role', function (callable $make) {
    $admin = Directory::administrator();
    $target = $make();

    $html = Livewire::withQueryParams(['user' => (string) $target->getKey()])->actingAs($admin)->test(OwnerHandover::class)->html();

    expect($html)->not->toMatch('~<option[^>]*value="'.$target->getKey().'"~');
})->with([
    'an administrator' => fn () => Directory::administrator('second@example.test'),
    'a suspended user' => fn () => Directory::suspended(),
]);

it('ignores an address that names a user who is not there', function () {
    $html = Livewire::withQueryParams(['user' => '999999'])->actingAs(Directory::administrator())->test(OwnerHandover::class)->html();

    expect($html)->toContain('data-identity-handover-none');
});

it('has the confirmation first and the limiter of the administrator second on the method that hands over', function () {
    $method = new ReflectionMethod(OwnerHandover::class, 'handOver');
    $attributes = array_map(fn (ReflectionAttribute $attribute): string => $attribute->getName(), $method->getAttributes());

    expect($attributes)->toBe([RequiresConfirmation::class, Throttled::class])
        ->and($method->getAttributes(Throttled::class)[0]->getArguments())->toBe(['admin']);
});

it('hands the role over, says so and leaves for the profile, because the administrator is none any more', function () {
    Notification::fake();
    $admin = Directory::administrator();
    $heir = Directory::delegate();
    Directory::confirmed();

    Livewire::actingAs($admin)->test(OwnerHandover::class)
        ->set('target', (string) $heir->getKey())
        ->set('understood', true)
        ->call('handOver')
        ->assertRedirect(Screens::path((string) Screens::then('owner.handover.show', 'store')));

    expect(holdsAdministratorRole($heir))->toBeTrue()
        ->and(holdsAdministratorRole($admin))->toBeFalse();
    Notification::assertSentTo($heir, AdministratorRoleReceivedNotification::class);
});

it('needs a chosen user and the tick that the administrator understands, and hands nothing over without them', function () {
    $admin = Directory::administrator();
    $heir = Directory::delegate();
    Directory::confirmed();

    Livewire::actingAs($admin)->test(OwnerHandover::class)->set('understood', true)->call('handOver')->assertHasErrors('target');
    Livewire::actingAs($admin)->test(OwnerHandover::class)->set('target', (string) $heir->getKey())->call('handOver')->assertHasErrors('understood');

    expect(holdsAdministratorRole($admin))->toBeTrue()->and(holdsAdministratorRole($heir))->toBeFalse();
});

it('refuses a target that Identity refuses, and the administrator keeps the role', function (callable $make) {
    Notification::fake();
    $admin = Directory::administrator();
    $target = $make($admin);
    Directory::confirmed();

    Livewire::actingAs($admin)->test(OwnerHandover::class)
        ->set('target', (string) $target)->set('understood', true)->call('handOver')
        ->assertNoRedirect()
        ->assertHasErrors('user');

    expect(holdsAdministratorRole($admin))->toBeTrue();
    Notification::assertNothingSent();
})->with([
    'the administrator themself' => fn (ProfileUser $admin) => $admin->getKey(),
    'another administrator' => fn () => Directory::administrator('second@example.test')->getKey(),
    'a suspended user' => fn () => Directory::suspended()->getKey(),
    'an unverified user' => function () {
        $user = Directory::person('Una Unverified', 'una@example.test');
        $user->forceFill(['email_verified_at' => null])->save();

        return $user->getKey();
    },
]);

it('says that a user who is not there is not there', function () {
    $admin = Directory::administrator();
    Directory::confirmed();

    Livewire::actingAs($admin)->test(OwnerHandover::class)->set('target', '999999')->set('understood', true)->call('handOver')->assertHasErrors('target');

    expect(holdsAdministratorRole($admin))->toBeTrue();
});

it('asks for the confirmation before it hands over, and hands nothing over without it', function () {
    /** @var TestCase $this */
    $admin = Directory::administrator();
    $heir = Directory::delegate();

    $this->actingAs($admin);
    $page = $this->get(Screens::path('owner.handover.show'));

    UpdateRequests::send($this, $page, 'handOver', UpdateRequests::JSON)->assertStatus(423);

    expect(holdsAdministratorRole($heir))->toBeFalse()->and(holdsAdministratorRole($admin))->toBeTrue();
});

it('refuses the next update of the page after the hand-over, because the actor lost the role', function () {
    /** @var TestCase $this */
    Notification::fake();
    $admin = Directory::administrator();
    $heir = Directory::delegate();
    Directory::confirmed();

    $this->actingAs($admin);
    $page = $this->get(Screens::path('owner.handover.show'));

    $first = Livewire::actingAs($admin)->test(OwnerHandover::class)->set('target', (string) $heir->getKey())->set('understood', true)->call('handOver');
    $first->assertRedirect();

    // A request of its own reads the user again: the object of the first request has the roles of that moment in its memory.
    $this->actingAs(ProfileUser::query()->where('id', $admin->getKey())->firstOrFail());

    UpdateRequests::send($this, $page, 'handOver', UpdateRequests::JSON)->assertForbidden();
});

it('refuses the next update of an administrator who is suspended while the page is open, and the role is not handed over', function () {
    /** @var TestCase $this */
    $admin = Directory::administrator();
    $heir = Directory::delegate();
    Directory::confirmed();

    $this->actingAs($admin);
    $page = $this->get(Screens::path('owner.handover.show'));
    UserProfile::query()->where('user_id', $admin->getKey())->update(['suspended_at' => now()]);

    UpdateRequests::send($this, $page, 'handOver', UpdateRequests::JSON)->assertForbidden();

    expect(holdsAdministratorRole($heir))->toBeFalse();
});

it('does not let a restricted administrator use the page', function () {
    /** @var TestCase $this */
    $admin = Directory::administrator();
    Directory::confirmed();

    $this->actingAs($admin);
    $page = $this->get(Screens::path('owner.handover.show'));
    UserProfile::query()->where('user_id', $admin->getKey())->update(['password_change_required_at' => now()]);

    expect(UpdateRequests::send($this, $page, 'handOver', UpdateRequests::JSON)->getStatusCode())->toBe(428);
});

it('reads the selected user from the form by the call and renders the call as an attribute', function () {
    $admin = Directory::administrator();
    Directory::delegate();

    $html = Livewire::actingAs($admin)->test(OwnerHandover::class)->html();

    expect($html)->toContain('wire:submit="handOver"')
        ->and($html)->toContain('wire:model="target"')
        ->and($html)->toContain('wire:model="understood"');
});
