<?php

declare(strict_types=1);

/**
 * @return array<string, true>
 */
function usedKeys(): array
{
    $root = dirname(__DIR__, 2);
    $keys = [];

    foreach (['/resources/views', '/Livewire', '/Http'] as $folder) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.$folder, FilesystemIterator::SKIP_DOTS)) as $file) {
            if (! preg_match('/\.php$/', (string) $file)) {
                continue;
            }

            preg_match_all("/(?:__\(|ScreenTitle\()'identity-livewire::([a-z0-9_.-]+)'/", (string) file_get_contents((string) $file), $found);

            foreach ($found[1] as $key) {
                $keys[$key] = true;
            }
        }
    }

    return $keys;
}

/**
 * @return array<string, true>
 */
function definedKeys(): array
{
    $keys = [];

    foreach (glob(dirname(__DIR__, 2).'/resources/lang/en/*.php') ?: [] as $file) {
        foreach (array_keys(require $file) as $key) {
            $keys[basename($file, '.php').'.'.$key] = true;
        }
    }

    return $keys;
}

it('has a language line for every text that the views and the screens write', function () {
    expect(array_diff_key(usedKeys(), definedKeys()))->toBe([]);
});

it('has no language line that nothing writes', function () {
    expect(array_diff_key(definedKeys(), usedKeys()))->toBe([]);
});

it('finds the keys that are used', function () {
    expect(usedKeys())->toHaveKey('login.title')->and(usedKeys())->toHaveKey('login.submit');
});

it('translates through the namespace of the package', function () {
    expect(__('identity-livewire::login.title'))->toBe('Sign in');
});
