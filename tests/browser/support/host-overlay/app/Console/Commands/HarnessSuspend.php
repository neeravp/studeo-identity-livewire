<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class HarnessSuspend extends Command
{
    protected $signature = 'harness:suspend {email}';

    protected $description = 'Harness only: suspends the user with this address (a test of a suspended user with a live session).';

    public function handle(): int
    {
        $user = User::query()->where('email', (string) $this->argument('email'))->firstOrFail();

        $user->profile()->update(['suspended_at' => now()]);

        return self::SUCCESS;
    }
}
