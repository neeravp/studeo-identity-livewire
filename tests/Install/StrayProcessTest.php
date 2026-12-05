<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Process;

it('refuses a process that the test did not fake', function () {
    Process::run(['npm', '--version']);
})->throws(RuntimeException::class, 'without a matching fake');

it('lets a test fake the processes that it runs', function () {
    Process::fake();

    expect(Process::run(['npm', '--version'])->successful())->toBeTrue();
});
