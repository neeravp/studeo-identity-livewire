<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests\Support;

/**
 * The files of the host that the install command reads or writes. The test application's own folders stand for the host; a test starts and ends
 * without any of them.
 */
final class HostFiles
{
    private const array PATHS = [
        'config/identity.php',
        'config/identity-livewire.php',
        'resources/css/app.css',
        'resources/js/app.js',
        'package.json',
        'vite.config.js',
    ];

    public static function put(string $path, string $contents): void
    {
        $absolute = base_path($path);

        if (! is_dir(dirname($absolute))) {
            mkdir(dirname($absolute), 0777, true);
        }

        file_put_contents($absolute, $contents);
    }

    public static function read(string $path): string
    {
        return (string) file_get_contents(base_path($path));
    }

    public static function exists(string $path): bool
    {
        return is_file(base_path($path));
    }

    public static function clean(): void
    {
        foreach (self::PATHS as $path) {
            if (is_file(base_path($path))) {
                unlink(base_path($path));
            }
        }
    }
}
