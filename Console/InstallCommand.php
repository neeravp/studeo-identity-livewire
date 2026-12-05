<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Console;

use Illuminate\Console\Command;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\Process;
use Studeo\IdentityLivewire\Install\HostAssets;
use Studeo\IdentityLivewire\Install\RedirectRoutes;

use function Laravel\Prompts\confirm;

final class InstallCommand extends Command
{
    private const NPM_TIMEOUT_SECONDS = 600;

    protected $signature = 'identity-livewire:install';

    protected $description = 'Set the application up for the Livewire frontend of Identity.';

    public function handle(RedirectRoutes $redirects, HostAssets $assets): int
    {
        if ($this->laravel->environment('production')) {
            $this->error('identity-livewire:install does not run in the production environment.');

            return Command::FAILURE;
        }

        $this->setUpRedirectRoutes($redirects);
        $this->offerToPublishConfiguration();
        $this->guideAssets($assets);
        $this->explainContentSecurityPolicy();

        $status = $this->offerNpmInstall($assets);

        $this->printNextSteps();

        return $status;
    }

    /**
     * The three restricted-account redirects of Identity name screens of this package. A name is set only when the route exists, so that a restricted
     * user is never sent to a route that is not there; a file of the host that exists is never rewritten, the lines to set are printed instead.
     */
    private function setUpRedirectRoutes(RedirectRoutes $redirects): void
    {
        $pending = [];

        foreach ($redirects->all() as $redirect) {
            if ($redirect->isSet()) {
                $this->line("identity.redirect_routes.{$redirect->configKey} is set to {$redirect->routeName}.");
            } elseif (! $redirect->routeExists()) {
                $this->line("identity.redirect_routes.{$redirect->configKey} stays null: the screen [{$redirect->screenKey}] is not available in this application (its Fortify feature may be off in config/fortify.php; run this command again when it is on).");
            } else {
                $pending[] = $redirect;
            }
        }

        if ($pending === []) {
            return;
        }

        if (is_file(config_path('identity.php'))) {
            $this->warn('config/identity.php exists; it is not changed. In `redirect_routes` set:');
            $this->printLines($redirects->lines($pending));

            return;
        }

        $this->callSilently('vendor:publish', ['--tag' => 'identity-config']);
        $redirects->write(config_path('identity.php'), $pending);
        $this->line('Published config/identity.php with the redirect routes of the screens.');

        foreach ($pending as $redirect) {
            $this->line("identity.redirect_routes.{$redirect->configKey} is set to {$redirect->routeName}.");
        }
    }

    private function offerToPublishConfiguration(): void
    {
        if (! $this->answersYes('Publish the configuration of this package? (config/identity-livewire.php, the key layout; the default layout works without it)')) {
            return;
        }

        if (is_file(config_path('identity-livewire.php'))) {
            $this->line('config/identity-livewire.php exists; it is not changed.');

            return;
        }

        $this->callSilently('vendor:publish', ['--tag' => 'identity-livewire-config']);
        $this->line('Published config/identity-livewire.php.');
    }

    private function guideAssets(HostAssets $assets): void
    {
        foreach ([$assets->tailwind(), $assets->entriesWarning()] as $warning) {
            if ($warning !== null) {
                $this->warn($warning);
            }
        }

        foreach ($assets->files() as $file) {
            if ($file->complete()) {
                $this->line("{$file->path} has the lines of this package.");

                continue;
            }

            $this->warn($file->exists() ? "Add to {$file->path}:" : "{$file->path} was not found; put these lines in your {$file->entry} entry:");

            $this->printLines($file->missing());
        }

        if ($assets->startsAlpine()) {
            $this->warn('resources/js/app.js starts Alpine: remove that, Livewire 4 starts the Alpine that it bundles.');
        }
    }

    private function explainContentSecurityPolicy(): void
    {
        $this->line('If the application sends a Content Security Policy:');
        $this->line('    call Vite::useCspNonce() in the middleware that sets it;');
        $this->line('    set `csp_safe` to true in config/livewire.php;');
        $this->line('    give every inline style or script of your own the nonce, or make it an external file.');
    }

    private function offerNpmInstall(HostAssets $assets): int
    {
        if (! $assets->hasPackageFile() || ! $this->answersYes('Run `npm install` now? (installs the packages of package.json)')) {
            return Command::SUCCESS;
        }

        try {
            $result = Process::timeout(self::NPM_TIMEOUT_SECONDS)
                ->start(['npm', 'install'], fn (string $type, string $output) => $this->output->write($output))
                ->wait();
        } catch (ProcessTimedOutException) {
            $this->error('npm install timed out; run it yourself.');

            return Command::FAILURE;
        }

        if ($result->failed()) {
            $this->error('npm install failed; run it yourself.');

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }

    /**
     * Asks a yes or no question, default no; without interaction the answer is no and nothing is asked.
     */
    private function answersYes(string $label): bool
    {
        return $this->input->isInteractive() && confirm(label: $label, default: false);
    }

    /**
     * @param  list<string>  $lines
     */
    private function printLines(array $lines): void
    {
        foreach ($lines as $line) {
            $this->line("    {$line}");
        }
    }

    private function printNextSteps(): void
    {
        $this->line('Next: build the assets (`npm run build`, or `npm run dev` while you work).');

        if ($this->laravel->environment(['local', 'testing'])) {
            $this->line('The screens of the contract and the ones this package provides: '.url('/identity-livewire-gallery'));
        }
    }
}
