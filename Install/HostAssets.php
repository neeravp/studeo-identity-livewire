<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Install;

/**
 * What the host's own asset files must hold for the screens (the styles and the script of blade-ui, the classes of this package's views) and the
 * state of Tailwind CSS, read from the host's files. Nothing is written.
 */
final class HostAssets
{
    private const string CSS = 'resources/css/app.css';

    private const string JS = 'resources/js/app.js';

    private const int TAILWIND_MAJOR = 4;

    private const array VITE_CONFIGS = ['vite.config.js', 'vite.config.ts', 'vite.config.mjs', 'vite.config.mts'];

    /**
     * @return list<HostFile>
     */
    public function files(): array
    {
        return [
            new HostFile(self::CSS, 'stylesheet', base_path(self::CSS), [
                '@import "../../vendor/studeo/blade-ui/resources/css/studeo.css";',
                '@source "../../vendor/studeo/blade-ui/resources/views/components";',
                '@source "../../vendor/studeo/identity-livewire/resources/views";',
            ]),
            new HostFile(self::JS, 'script', base_path(self::JS), [
                "import '../../vendor/studeo/blade-ui/dist/studeo.js';",
                "import '../../vendor/studeo/identity-livewire/dist/identity.js';",
            ]),
        ];
    }

    /**
     * A sentence when the Vite configuration of the host does not list the two entries that the default layout loads, or null. A host with other
     * entries names them in its own layout and sets the key `layout`.
     */
    public function entriesWarning(): ?string
    {
        foreach (self::VITE_CONFIGS as $name) {
            if (! is_file(base_path($name))) {
                continue;
            }

            $config = (string) file_get_contents(base_path($name));

            if (str_contains($config, self::CSS) && str_contains($config, self::JS)) {
                return null;
            }

            return "{$name} does not list ".self::CSS.' and '.self::JS.': the default layout loads them with @vite. Name your entries in a layout of your own and set the key `layout` to it.';
        }

        return 'No vite.config file was found: the default layout loads '.self::CSS.' and '.self::JS.' with @vite. If you bundle differently, set the key `layout` to a layout of your own.';
    }

    public function hasPackageFile(): bool
    {
        return is_file(base_path('package.json'));
    }

    /**
     * A sentence about Tailwind CSS when the host does not have version 4 (this package never refuses and never installs it), or null.
     */
    public function tailwind(): ?string
    {
        $version = $this->declaredTailwindVersion();

        if ($version === null) {
            return 'Tailwind CSS 4 is not in package.json: the components of blade-ui need it (install it as the Laravel documentation describes).';
        }

        if ((int) preg_replace('/^\D*(\d+).*$/', '$1', $version) < self::TAILWIND_MAJOR) {
            return "package.json asks for Tailwind CSS [{$version}]: the components of blade-ui need version 4.";
        }

        return null;
    }

    public function startsAlpine(): bool
    {
        $path = base_path(self::JS);

        return is_file($path) && str_contains((string) file_get_contents($path), 'Alpine.start(');
    }

    private function declaredTailwindVersion(): ?string
    {
        if (! $this->hasPackageFile()) {
            return null;
        }

        $package = json_decode((string) file_get_contents(base_path('package.json')), true);

        if (! is_array($package)) {
            return null;
        }

        $version = $package['devDependencies']['tailwindcss'] ?? $package['dependencies']['tailwindcss'] ?? null;

        return is_string($version) ? $version : null;
    }
}
