<?php

declare(strict_types=1);

use Studeo\IdentityLivewire\Tests\Support\ClassRules;

/**
 * @return list<string>
 */
function viewFiles(): array
{
    $files = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2).'/resources/views', FilesystemIterator::SKIP_DOTS));

    foreach ($iterator as $file) {
        if (str_ends_with((string) $file, '.blade.php')) {
            $files[] = (string) $file;
        }
    }

    sort($files);

    return $files;
}

it('keeps every view of the package to the class rules', function () {
    $problems = [];

    foreach (viewFiles() as $file) {
        foreach (ClassRules::classAttributes((string) file_get_contents($file)) as $classes) {
            foreach (ClassRules::violations($classes) as $problem) {
                $problems[] = basename($file).': '.$problem;
            }
        }
    }

    expect($problems)->toBe([]);
});

it('has views to judge', function () {
    expect(count(viewFiles()))->toBeGreaterThan(3);
});

it('accepts the forms that read a token and every utility that is no colour, radius or font family', function (string $classes) {
    expect(ClassRules::violations($classes))->toBe([]);
})->with([
    'colour' => ['bg-(color:--studeo-color-surface) text-(color:--studeo-color-text-muted) border-(color:--studeo-color-border)'],
    'a colour with an opacity' => ['bg-(color:--studeo-color-accent)/50'],
    'a named maximum width' => ['max-w-7xl max-w-2xl max-w-xs'],
    'spacing' => ['p-4 gap-2 mx-auto px-0 pr-7.5'],
    'size' => ['w-full min-h-dvh max-w-md h-11 w-64 size-3.5 w-1/2'],
    'a length in brackets' => ['w-[13px] p-[3px] w-[calc(100%-1rem)]'],
    'font' => ['text-sm font-medium leading-tight leading-6 font-bold text-base'],
    'a typeface of a token' => ['font-(family-name:--studeo-font-family-mono)'],
    'radius and shadow' => ['rounded-(--studeo-radius-container) rounded-none rounded-t shadow-xs shadow-lg'],
    'free utilities' => ['flex flex-col items-center justify-between flex-wrap grow hidden text-center border border-t'],
    'variants' => ['hover:bg-(color:--studeo-color-accent-subtle) focus-visible:outline-2 data-studeo-loading:opacity-70 sm:p-6'],
    'blade expressions are skipped' => ['{{ $classes }} @class'],
]);

it('refuses a colour that a view chooses itself, and a radius or a typeface that is not a token', function (string $class) {
    expect(ClassRules::violations($class))->not->toBe([]);
})->with([
    'a palette colour' => ['bg-red-500'],
    'a palette colour of the text' => ['text-slate-500'],
    'a palette colour of a border' => ['border-gray-300'],
    'white' => ['bg-white'],
    'a palette colour with an opacity' => ['bg-red-500/50'],
    'a hex colour in a bracket' => ['text-[#ff0000]'],
    'a function colour in a bracket' => ['bg-[rgb(1,2,3)]'],
    'a named radius' => ['rounded-lg'],
    'a full radius' => ['rounded-full'],
    'a radius of one side' => ['rounded-t-lg'],
    'a typeface of the framework' => ['font-mono'],
    'an untyped variable' => ['bg-(--studeo-color-surface)'],
]);

it('refuses a variable that is no token', function (string $class) {
    expect(ClassRules::violations($class))->not->toBe([]);
})->with([
    'a space' => ['p-(--studeo-space-3)'],
    'a font size that never was one' => ['text-(length:--studeo-font-size-md)'],
    'a colour that does not exist' => ['bg-(color:--studeo-color-nope)'],
]);

it('refuses a variant that is not on the list', function (string $class) {
    expect(ClassRules::violations($class))->not->toBe([]);
})->with([
    'a dark variant' => ['dark:bg-(color:--studeo-color-surface)'],
    'a first-child variant' => ['first:p-2'],
]);

it('names the class and the reason', function () {
    expect(ClassRules::violations('flex bg-red-500'))->toHaveCount(1)
        ->and(ClassRules::violations('flex bg-red-500')[0])->toStartWith('bg-red-500: ');
});
