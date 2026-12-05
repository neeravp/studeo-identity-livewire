<?php

declare(strict_types=1);

use Studeo\IdentityLivewire\Tests\TestCase;

it('has no gallery in production', function () {
    /** @var TestCase $this */
    $this->get('/identity-livewire-gallery')->assertNotFound();
});
