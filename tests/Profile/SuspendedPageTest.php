<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studeo\Identity\Models\UserProfile;
use Studeo\Identity\Screens;
use Studeo\IdentityLivewire\Tests\Support\Directory;
use Studeo\IdentityLivewire\Tests\Support\UpdateRequests;
use Studeo\IdentityLivewire\Tests\TestCase;

/**
 * The page of a user who is suspended while signed in (`RenderSuspension`): Identity ends the session and aborts with the 403 and a message.
 */
it('shows the page of a suspended user, with the message of Identity and the status 403, to a request for a page', function () {
    /** @var TestCase $this */
    $this->actingAs(Directory::suspended())->get(Screens::path('account.profile.edit'))
        ->assertForbidden()
        ->assertSee('<title>Account suspended · ', false)
        ->assertSee('data-identity-suspended', false)
        ->assertSee('Your account is suspended.')
        ->assertSee('You have been signed out.')
        ->assertSee('href="'.route('login', absolute: false).'"', false)
        ->assertSee('Back to the sign-in')
        ->assertSee('data-studeo-toast-region', false);
});

it('ends the session of the suspended user, so that the next page is the sign-in', function () {
    /** @var TestCase $this */
    $this->actingAs(Directory::suspended())->get(Screens::path('account.profile.edit'));

    $this->assertGuest();
    $this->get(Screens::path('account.profile.edit'))->assertRedirect(route('login'));
});

it('shows the page in the layout that the key layout names', function () {
    /** @var TestCase $this */
    config(['identity-livewire.layout' => 'fixtures::other-layout']);

    $this->actingAs(Directory::suspended())->get(Screens::path('account.profile.edit'))
        ->assertForbidden()
        ->assertSee('id="other-layout"', false)
        ->assertSee('data-identity-suspended', false)
        ->assertDontSee('data-studeo-toast-region', false);
});

it('writes no link to the sign-in when the application has no such route', function () {
    /** @var TestCase $this */
    $user = Directory::suspended();
    Route::getRoutes()->refreshNameLookups();
    $routes = Route::getRoutes();
    $routes->getByName('login')?->name('login-renamed');
    $routes->refreshNameLookups();

    $this->actingAs($user)->get(Screens::path('account.profile.edit'))
        ->assertForbidden()
        ->assertSee('data-identity-suspended', false)
        ->assertDontSee('Back to the sign-in');
});

it('shows the page for a 403 that comes from a route of the host as well', function () {
    /** @var TestCase $this */
    Route::middleware(['web', 'auth'])->get('/host-page', fn () => 'the page of the host');

    $this->actingAs(Directory::suspended())->get('/host-page')->assertForbidden()->assertSee('data-identity-suspended', false);
});

it('leaves a request that asks for JSON to the handler of the host: the 403 with the message', function () {
    /** @var TestCase $this */
    $this->actingAs(Directory::suspended())->getJson(Screens::path('account.profile.edit'))
        ->assertForbidden()
        ->assertJsonPath('message', 'Your account is suspended.');
});

it('leaves every other 403 to the handler of the host', function () {
    /** @var TestCase $this */
    Route::middleware('web')->get('/forbidden-elsewhere', fn () => abort(403, 'Not for you.'));

    $response = $this->get('/forbidden-elsewhere')->assertForbidden();

    expect((string) $response->getContent())->not->toContain('data-identity-suspended');
});

it('leaves another status with the same message to the handler of the host', function () {
    /** @var TestCase $this */
    Route::middleware('web')->get('/gone-elsewhere', fn () => abort(410, 'Your account is suspended.'));

    $response = $this->get('/gone-elsewhere')->assertStatus(410);

    expect((string) $response->getContent())->not->toContain('data-identity-suspended');
});

it('leaves an update request of Livewire to the handler of the host: the plain 403, not a page in the frame of its client', function () {
    /** @var TestCase $this */
    $user = Directory::person('Open Page', 'open@example.test');
    $page = $this->actingAs($user)->get(Screens::path('account.profile.edit'))->assertOk();

    UserProfile::query()->where('user_id', $user->getKey())->update(['suspended_at' => now()]);

    $response = UpdateRequests::send($this, $page, accept: UpdateRequests::BROWSER);

    $response->assertForbidden();

    expect((string) $response->getContent())->not->toContain('data-identity-suspended');
});
