<?php

namespace App\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Studeo\Identity\Events\DeletingAccount;
use Studeo\Identity\Support\AbilityRegistry;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Harness only: the tests run side by side against one SQLite file, which keeps the sessions: a writer waits for the lock instead of failing
        // ("database is locked" ended some sign-ins and deletions), a transaction takes the write lock when it begins (where the wait applies, not when a read
        // turns into a write, where SQLite refuses at once), and the write-ahead log lets readers go on while one writes.
        config(['database.connections.sqlite.busy_timeout' => 10000, 'database.connections.sqlite.journal_mode' => 'WAL', 'database.connections.sqlite.transaction_mode' => 'IMMEDIATE']);

        // Harness only: the browser tests sign in, confirm and use passkeys many times a minute from one address; the limits of Identity would answer 429.
        // Harness only: the screens of the package are shown in the layout of the harness (the default layout loads the Vite entries of a real application).
        config(['identity-livewire.layout' => 'components.layouts.harness']);

        // A test of the session keeper that needs the real lifetime sends the header `X-Harness-Session-Lifetime` (minutes): the sessions of its requests last that long.
        if ((int) request()->header('X-Harness-Session-Lifetime') > 0) {
            config(['session.lifetime' => (int) request()->header('X-Harness-Session-Lifetime')]);
        }

        // A test of a restricted user (who cannot reach the harness route that expires the confirmation) sends the header `X-Harness-Confirmation-Timeout` (seconds).
        if ((int) request()->header('X-Harness-Confirmation-Timeout') > 0) {
            config(['identity.confirmation_timeout' => (int) request()->header('X-Harness-Confirmation-Timeout')]);
        }

        // A test of the sessions screen on a site that does not keep its sessions in the database sends the header `X-Harness-Session-Driver`.
        if (request()->header('X-Harness-Session-Driver') === 'file') {
            config(['session.driver' => 'file']);
        }

        // A test of a user who must set up a second factor sends the header `X-Harness-Require-Second-Factor`: everybody must have one.
        if (request()->header('X-Harness-Require-Second-Factor') === '1') {
            config(['identity.require_second_factor' => true]);
        }

        // A test of the administrator screens sends the header with `0`: an administrator holds a protected role, so the application would send them to set up a second
        // factor first (a restricted account); these tests are about the screens, and the restriction has its own tests.
        if (request()->header('X-Harness-Require-Second-Factor') === '0') {
            config(['identity.require_second_factor' => false]);
        }

        // A test that shows what a throttled request looks like sends the header `X-Harness-Attempts`: every limit is that low for its requests.
        $attempts = (int) (request()->header('X-Harness-Attempts') ?: 100000);

        config(['identity.rate_limits' => array_map(fn (array $limit): array => ['attempts' => $attempts] + $limit, (array) config('identity.rate_limits'))]);

        // A test of the limit of one action sends the header `X-Harness-Rates` (`password_change=1,sensitive=2`): only those limits are that low (attempts in 60 seconds).
        foreach (array_filter(explode(',', (string) request()->header('X-Harness-Rates'))) as $rate) {
            [$name, $count] = explode('=', $rate) + [1 => '1'];

            config(["identity.rate_limits.{$name}" => ['attempts' => (int) $count, 'decay_seconds' => 60]]);
        }
    }

    public function boot(): void
    {
        // Harness only: two abilities of the domain `forum` and one of `billing`, so that the tests of the roles can use the select of domains and the checkboxes of abilities.
        app(AbilityRegistry::class)->register(['forum.channel.create', 'forum.channel.delete', 'billing.invoice.view']);

        // Harness only: a listener that vetoes the deletion of the account of the users whose address starts with `deletionveto`.
        Event::listen(DeletingAccount::class, function (DeletingAccount $event): void {
            if (str_starts_with((string) $event->user->getAttribute('email'), 'deletionveto')) {
                $event->veto('Your account has an open invoice, so it cannot be deleted.');
            }
        });
    }
}
