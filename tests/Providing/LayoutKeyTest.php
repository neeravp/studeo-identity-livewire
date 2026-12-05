<?php

declare(strict_types=1);

use Studeo\IdentityLivewire\Tests\TestCase;

it('shows a screen in the layout that the key layout names', function () {
    /** @var TestCase $this */
    config(['identity-livewire.layout' => 'fixtures::other-layout']);

    $this->get('/login')->assertOk()->assertSee('id="other-layout"', false)->assertSee('fake login')->assertDontSee('data-studeo-toast-region', false);
});

it('shows a screen in the default layout of the package when the key is not changed', function () {
    /** @var TestCase $this */
    expect(config('identity-livewire.layout'))->toBe('identity-livewire::layouts.app');

    $this->get('/login')->assertOk()->assertSee('data-studeo-toast-region', false);
});
