<?php

declare(strict_types=1);

use Livewire\Livewire;
use Studeo\Identity\Screens;
use Studeo\IdentityLivewire\Livewire\Profile;
use Studeo\IdentityLivewire\Tests\Support\Directory;
use Studeo\IdentityLivewire\Tests\TestCase;

/**
 * The link to the administration in the shell: an administrator sees it, nobody else does.
 */
it('shows the Owner the links to the users and to the roles, in the sidebar and in the menu', function () {
    $html = Livewire::actingAs(Directory::owner())->test(Profile::class)->html();

    expect(preg_match_all('~<(?:a|button)\\b[^>]*data-identity-admin-link~', $html))->toBe(4)
        ->and($html)->toContain('href="'.Screens::path('admin.users.index').'"')
        ->and($html)->toContain('href="'.Screens::path('admin.roles.index').'"')
        ->and($html)->not->toContain('href="'.Screens::path('owner.handover.show').'"');
});

it('shows a Global Admin the same two links, and never a link to the screen of the Owner', function () {
    $html = Livewire::actingAs(Directory::globalAdmin())->test(Profile::class)->html();

    expect(preg_match_all('~<(?:a|button)\\b[^>]*data-identity-admin-link~', $html))->toBe(4)
        ->and($html)->toContain('href="'.Screens::path('admin.roles.index').'"')
        ->and($html)->not->toContain(Screens::path('owner.handover.show'));
});

it('shows a Domain Admin no link to the administration', function () {
    $html = Livewire::actingAs(Directory::domainAdmin())->test(Profile::class)->html();

    expect($html)->not->toContain('data-identity-admin-link');
});

it('shows a user who is not an administrator no link to the administration', function () {
    $html = Livewire::actingAs(Directory::delegate())->test(Profile::class)->html();

    expect($html)->not->toContain('data-identity-admin-link')
        ->and($html)->not->toContain(Screens::path('admin.users.index'))
        ->and($html)->not->toContain(Screens::path('admin.roles.index'));
});

it('marks the roles link on the pages of a role', function (string $screen, array $parameters) {
    /** @var TestCase $this */
    Directory::role('editor', 'Editor');
    $html = (string) $this->actingAs(Directory::owner())->get(route(Screens::name($screen), $parameters))->getContent();

    expect(preg_match('~<a data-identity-admin-link href="'.preg_quote(Screens::path('admin.roles.index'), '~').'"[^>]*aria-current="page"~', $html))->toBe(1);
})->with([
    'the list' => ['admin.roles.index', []],
    'the page of a role' => ['admin.roles.show', ['role' => 'editor']],
    'the form' => ['admin.roles.create', []],
]);

it('marks the link of the screen that is open, in the sidebar and in the menu', function () {
    /** @var TestCase $this */
    $html = $this->actingAs(Directory::administrator())->get(Screens::path('admin.users.index'))->getContent();

    expect(preg_match('~<a data-identity-admin-link[^>]*aria-current="page"~', (string) $html))->toBe(1)
        ->and(preg_match('~data-identity-admin-link="data-identity-admin-link"[^>]*aria-current="page"|aria-current="page"[^>]*data-identity-admin-link="data-identity-admin-link"~', (string) $html))->toBe(1);
});

it('keeps the users link marked on the hand-over screen, which has no link of its own in the navigation', function () {
    /** @var TestCase $this */
    $html = (string) $this->actingAs(Directory::administrator())->get(Screens::path('owner.handover.show'))->getContent();

    expect(preg_match('~<a data-identity-admin-link href="'.preg_quote(Screens::path('admin.users.index'), '~').'"[^>]*aria-current="page"~', $html))->toBe(1);
});
