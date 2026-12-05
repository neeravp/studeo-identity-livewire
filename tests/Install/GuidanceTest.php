<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Process;
use Studeo\IdentityLivewire\Tests\Support\HostFiles;
use Studeo\IdentityLivewire\Tests\Support\InstallRun;
use Studeo\IdentityLivewire\Tests\Support\Questions;
use Studeo\IdentityLivewire\Tests\TestCase;

const CSS_LINES = <<<'CSS'
@import "tailwindcss";
@import "../../vendor/studeo/blade-ui/resources/css/studeo.css";
@source "../../vendor/studeo/blade-ui/resources/views/components";
@source "../../vendor/studeo/identity-livewire/resources/views";
CSS;

const JS_LINES = "import '../../vendor/studeo/blade-ui/dist/studeo.js';\nimport '../../vendor/studeo/identity-livewire/dist/identity.js';\n";

it('asks for the asset files that the host lacks, with the lines that they need', function () {
    /** @var TestCase $this */
    InstallRun::start($this)
        ->expectsConfirmation(Questions::PUBLISH, 'no')
        ->expectsOutputToContain('resources/css/app.css was not found; put these lines in your stylesheet entry:')
        ->expectsOutputToContain('@import "../../vendor/studeo/blade-ui/resources/css/studeo.css";')
        ->expectsOutputToContain('@source "../../vendor/studeo/blade-ui/resources/views/components";')
        ->expectsOutputToContain('@source "../../vendor/studeo/identity-livewire/resources/views";')
        ->expectsOutputToContain('resources/js/app.js was not found; put these lines in your script entry:')
        ->expectsOutputToContain("import '../../vendor/studeo/blade-ui/dist/studeo.js';")
        ->expectsOutputToContain("import '../../vendor/studeo/identity-livewire/dist/identity.js';")
        ->assertSuccessful();
});

it('says that the asset files of the host have the lines', function () {
    /** @var TestCase $this */
    HostFiles::put('resources/css/app.css', CSS_LINES);
    HostFiles::put('resources/js/app.js', JS_LINES);

    InstallRun::start($this)
        ->expectsConfirmation(Questions::PUBLISH, 'no')
        ->expectsOutputToContain('resources/css/app.css has the lines of this package.')
        ->expectsOutputToContain('resources/js/app.js has the lines of this package.')
        ->doesntExpectOutputToContain('was not found')
        ->doesntExpectOutputToContain('Add to resources')
        ->assertSuccessful();
});

it('does not mind the quote that the host uses in its asset files', function () {
    /** @var TestCase $this */
    HostFiles::put('resources/css/app.css', "@import 'tailwindcss';\n@import '../../vendor/studeo/blade-ui/resources/css/studeo.css';\n@source '../../vendor/studeo/blade-ui/resources/views/components';\n@source '../../vendor/studeo/identity-livewire/resources/views';\n");
    HostFiles::put('resources/js/app.js', "import \"../../vendor/studeo/blade-ui/dist/studeo.js\";\nimport \"../../vendor/studeo/identity-livewire/dist/identity.js\";\n");

    InstallRun::start($this)
        ->expectsConfirmation(Questions::PUBLISH, 'no')
        ->expectsOutputToContain('resources/css/app.css has the lines of this package.')
        ->expectsOutputToContain('resources/js/app.js has the lines of this package.')
        ->assertSuccessful();
});

it('prints only the lines that an existing asset file lacks and writes nothing', function () {
    /** @var TestCase $this */
    $css = "@import \"tailwindcss\";\n@import \"../../vendor/studeo/blade-ui/resources/css/studeo.css\";\n";
    HostFiles::put('resources/css/app.css', $css);
    HostFiles::put('resources/js/app.js', JS_LINES);

    InstallRun::start($this)
        ->expectsConfirmation(Questions::PUBLISH, 'no')
        ->expectsOutputToContain('Add to resources/css/app.css:')
        ->expectsOutputToContain('@source "../../vendor/studeo/identity-livewire/resources/views";')
        ->doesntExpectOutputToContain('@import "../../vendor/studeo/blade-ui/resources/css/studeo.css";')
        ->assertSuccessful();

    expect(HostFiles::read('resources/css/app.css'))->toBe($css);
});

it('warns when Tailwind CSS is not in package.json or is older than version 4, and does not refuse', function (?string $declared, string $warning) {
    /** @var TestCase $this */
    HostFiles::put('package.json', json_encode(['devDependencies' => $declared === null ? [] : ['tailwindcss' => $declared]], JSON_THROW_ON_ERROR));

    InstallRun::start($this)
        ->expectsConfirmation(Questions::PUBLISH, 'no')
        ->expectsConfirmation(Questions::NPM, 'no')
        ->expectsOutputToContain($warning)
        ->assertSuccessful();
})->with([
    'missing' => [null, 'Tailwind CSS 4 is not in package.json'],
    'version 3' => ['^3.4.1', 'package.json asks for Tailwind CSS [^3.4.1]'],
]);

it('does not warn about Tailwind CSS 4', function () {
    /** @var TestCase $this */
    HostFiles::put('package.json', json_encode(['devDependencies' => ['tailwindcss' => '^4.0.0']], JSON_THROW_ON_ERROR));

    InstallRun::start($this)
        ->expectsConfirmation(Questions::PUBLISH, 'no')
        ->expectsConfirmation(Questions::NPM, 'no')
        ->doesntExpectOutputToContain('Tailwind CSS')
        ->assertSuccessful();
});

it('warns when the host has no Vite configuration, and when it does not list the entries of the default layout', function (?string $config, string $warning) {
    /** @var TestCase $this */
    if ($config !== null) {
        HostFiles::put('vite.config.js', $config);
    }

    InstallRun::start($this)
        ->expectsConfirmation(Questions::PUBLISH, 'no')
        ->expectsOutputToContain($warning)
        ->assertSuccessful();
})->with([
    'no configuration' => [null, 'No vite.config file was found'],
    'other entries' => ["export default { input: ['src/site.css', 'src/site.js'] };", 'vite.config.js does not list resources/css/app.css and resources/js/app.js'],
]);

it('does not warn about the entries when the Vite configuration lists them', function () {
    /** @var TestCase $this */
    HostFiles::put('vite.config.js', "export default { input: ['resources/css/app.css', 'resources/js/app.js'] };");

    InstallRun::start($this)
        ->expectsConfirmation(Questions::PUBLISH, 'no')
        ->doesntExpectOutputToContain('does not list')
        ->doesntExpectOutputToContain('No vite.config')
        ->assertSuccessful();
});

it('warns when the script of the host starts Alpine', function () {
    /** @var TestCase $this */
    HostFiles::put('resources/js/app.js', "import Alpine from 'alpinejs';\nAlpine.start();\n");

    InstallRun::start($this)
        ->expectsConfirmation(Questions::PUBLISH, 'no')
        ->expectsOutputToContain('resources/js/app.js starts Alpine')
        ->assertSuccessful();
});

it('explains the Content Security Policy and the next steps', function () {
    /** @var TestCase $this */
    InstallRun::start($this)
        ->expectsConfirmation(Questions::PUBLISH, 'no')
        ->expectsOutputToContain('Vite::useCspNonce()')
        ->expectsOutputToContain('set `csp_safe` to true in config/livewire.php;')
        ->expectsOutputToContain('Next: build the assets')
        ->expectsOutputToContain('/identity-livewire-gallery')
        ->assertSuccessful();
});

it('publishes the configuration of the package only after a yes, and never over an existing file', function () {
    /** @var TestCase $this */
    InstallRun::start($this)->expectsConfirmation(Questions::PUBLISH, 'yes')->expectsOutputToContain('Published config/identity-livewire.php.')->assertSuccessful();

    expect(HostFiles::exists('config/identity-livewire.php'))->toBeTrue();

    HostFiles::put('config/identity-livewire.php', '<?php return [];');

    InstallRun::start($this)->expectsConfirmation(Questions::PUBLISH, 'yes')->expectsOutputToContain('config/identity-livewire.php exists; it is not changed.')->assertSuccessful();

    expect(HostFiles::read('config/identity-livewire.php'))->toBe('<?php return [];');
});

it('does not publish the configuration after a no', function () {
    /** @var TestCase $this */
    InstallRun::start($this)->expectsConfirmation(Questions::PUBLISH, 'no')->assertSuccessful();

    expect(HostFiles::exists('config/identity-livewire.php'))->toBeFalse();
});

it('runs npm install only after a yes and only when the host has a package.json', function () {
    /** @var TestCase $this */
    Process::fake();
    HostFiles::put('package.json', '{}');

    InstallRun::start($this)->expectsConfirmation(Questions::PUBLISH, 'no')->expectsConfirmation(Questions::NPM, 'yes')->assertSuccessful();

    Process::assertRan(fn ($process): bool => $process->command === ['npm', 'install']);
});

it('does not run npm install after a no', function () {
    /** @var TestCase $this */
    Process::fake();
    HostFiles::put('package.json', '{}');

    InstallRun::start($this)->expectsConfirmation(Questions::PUBLISH, 'no')->expectsConfirmation(Questions::NPM, 'no')->assertSuccessful();

    Process::assertNothingRan();
});

it('does not ask about npm install when the host has no package.json', function () {
    /** @var TestCase $this */
    Process::fake();

    InstallRun::start($this)->expectsConfirmation(Questions::PUBLISH, 'no')->assertSuccessful();

    Process::assertNothingRan();
});

it('fails when npm install fails, after everything else was done', function () {
    /** @var TestCase $this */
    Process::fake(['*' => Process::result(output: '', errorOutput: 'no network', exitCode: 1)]);
    HostFiles::put('package.json', '{}');

    InstallRun::start($this)
        ->expectsConfirmation(Questions::PUBLISH, 'no')
        ->expectsConfirmation(Questions::NPM, 'yes')
        ->expectsOutputToContain('npm install failed; run it yourself.')
        ->expectsOutputToContain('Next: build the assets')
        ->assertFailed();
});

it('asks nothing when it runs without interaction', function () {
    /** @var TestCase $this */
    Process::fake();
    HostFiles::put('package.json', '{}');

    InstallRun::start($this, ['--no-interaction' => true])->assertSuccessful();

    Process::assertNothingRan();
    expect(HostFiles::exists('config/identity-livewire.php'))->toBeFalse();
});
