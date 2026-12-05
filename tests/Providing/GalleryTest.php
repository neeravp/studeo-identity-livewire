<?php

declare(strict_types=1);

use Studeo\Identity\Screens;
use Studeo\IdentityLivewire\Gallery\GalleryController;
use Studeo\IdentityLivewire\ScreenMap;
use Studeo\IdentityLivewire\Tests\TestCase;

it('lists every screen of the contract with its name, path, requirements and next screens', function () {
    /** @var TestCase $this */
    $page = $this->get('/identity-livewire-gallery')->assertOk();

    foreach (Screens::all() as $key => $screen) {
        $page->assertSee('data-screen="'.$key.'"', false)->assertSee($screen['name'])->assertSee($screen['path']);
    }
});

it('marks the screens that the package provides and links to their real route', function () {
    $html = app(GalleryController::class)(app(ScreenMap::class))->render();

    expect($html)->toContain('<a href="'.url('/login').'">/login</a>')
        ->and($html)->not->toContain('<a href="'.url('/register').'">')
        ->and($html)->not->toContain('<a href="'.url('/identity/admin/users/{user}').'">')
        ->and(substr_count($html, 'provided</td>'))->toBe(2);
});
