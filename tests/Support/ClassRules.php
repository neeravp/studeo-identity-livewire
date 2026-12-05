<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests\Support;

/**
 * The class rules of the views of this package (decision 9, the styling flow of the charter). A block list: a view may not choose a colour of its own (a
 * colour of the Tailwind palette, a literal colour), may not name a radius or a typeface that is not a token, and may not read a `--studeo-*` variable that
 * does not exist; a variable of a token is read in the typed form that Tailwind 4 needs (`bg-(color:--studeo-color-surface)`). Every other utility is free: a
 * length, a text size, a weight, a leading and a shadow are Tailwind utilities, never tokens. A variant is on a closed list.
 */
final class ClassRules
{
    /** Variants that a view may use. */
    private const array VARIANTS = ['hover', 'focus', 'focus-visible', 'focus-within', 'disabled', 'motion-safe', 'motion-reduce', 'sm', 'md', 'lg', 'xl'];

    private const array VARIANT_PREFIXES = ['aria-', 'data-', 'peer-', 'group-'];

    private const string PALETTE = 'white|black|slate|gray|zinc|neutral|stone|red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose';

    private const string COLOUR_UTILITIES = 'bg|text|border|outline|ring|fill|stroke|accent|decoration|from|via|to|shadow|divide|caret|placeholder';

    /** The sides of a radius that name no size. */
    private const string RADIUS_SIZES = 'xs|sm|md|lg|xl|2xl|3xl|4xl|full|\d+';

    /** @var list<string>|null */
    private static ?array $tokens = null;

    /**
     * The problems of a class attribute, as texts.
     *
     * @return list<string>
     */
    public static function violations(string $classes): array
    {
        $problems = [];

        foreach (preg_split('/\s+/', trim($classes)) ?: [] as $class) {
            if ($class === '' || str_contains($class, '{') || str_contains($class, '@')) {
                continue;
            }

            $problem = self::problem($class);

            if ($problem !== null) {
                $problems[] = "{$class}: {$problem}";
            }
        }

        return $problems;
    }

    /**
     * The class attributes of a Blade view: the plain `class="..."` attributes (one that holds a Blade expression is left out).
     *
     * @return list<string>
     */
    public static function classAttributes(string $view): array
    {
        preg_match_all('/\sclass="([^"]*)"/', $view, $found);

        // A class attribute with a Blade expression in it is dynamic: Tailwind cannot find a class that is built at run time, so the views do not have one.
        return array_values(array_filter($found[1], fn (string $classes): bool => ! str_contains($classes, '{{') && ! str_contains($classes, '@')));
    }

    private static function problem(string $class): ?string
    {
        $parts = self::split($class);
        $utility = ltrim(array_pop($parts) ?? '', '!-');

        foreach ($parts as $variant) {
            if (! self::allowedVariant($variant)) {
                return "the variant [{$variant}] is not on the list";
            }
        }

        return self::literalProblem($utility) ?? self::variableProblem($utility);
    }

    private static function literalProblem(string $utility): ?string
    {
        if (preg_match('/^('.self::COLOUR_UTILITIES.')-('.self::PALETTE.')(-\d{2,3})?(\/\d+)?$/', $utility) === 1) {
            return 'a colour of the palette: a view reads the colours of the tokens';
        }

        if (preg_match('/\[[^\]]*(#[0-9a-fA-F]{3,8}|\b(rgb|rgba|hsl|hsla|lab|lch|oklab|oklch)\()/', $utility) === 1) {
            return 'a literal colour in brackets: a view reads the colours of the tokens';
        }

        if (preg_match('/^rounded(-[trblse]{1,2})?-('.self::RADIUS_SIZES.')$/', $utility) === 1) {
            return 'a radius is read from a token, for example [rounded-(--studeo-radius-control)]';
        }

        return preg_match('/^font-(sans|serif|mono)$/', $utility) === 1 ? 'a typeface is read from a token, for example [font-(family-name:--studeo-font-family-mono)]' : null;
    }

    private static function variableProblem(string $utility): ?string
    {
        if (preg_match('/^(bg|text|border|outline|font|accent)-\(--/', $utility) === 1) {
            return 'a variable needs its type hint (color:, length:, weight:, family-name:)';
        }

        preg_match_all('/--studeo-[a-z0-9-]+/', $utility, $found);

        foreach ($found[0] as $name) {
            if (! in_array($name, self::tokens(), true)) {
                return "{$name} is not a token";
            }
        }

        return null;
    }

    /**
     * The variables that the stylesheet of blade-ui defines: the tokens of the specification.
     *
     * @return list<string>
     */
    private static function tokens(): array
    {
        if (self::$tokens === null) {
            preg_match_all('/(--studeo-[a-z0-9-]+)\s*:/', (string) file_get_contents(dirname(__DIR__, 2).'/vendor/studeo/blade-ui/resources/css/studeo.css'), $found);

            self::$tokens = array_values(array_unique($found[1]));
        }

        return self::$tokens;
    }

    /**
     * @return list<string>
     */
    private static function split(string $class): array
    {
        $parts = [];
        $depth = 0;
        $current = '';

        foreach (str_split($class) as $character) {
            $depth += $character === '(' || $character === '[' ? 1 : ($character === ')' || $character === ']' ? -1 : 0);

            if ($character === ':' && $depth === 0) {
                $parts[] = $current;
                $current = '';

                continue;
            }

            $current .= $character;
        }

        $parts[] = $current;

        return $parts;
    }

    private static function allowedVariant(string $variant): bool
    {
        if (in_array($variant, self::VARIANTS, true)) {
            return true;
        }

        foreach (self::VARIANT_PREFIXES as $prefix) {
            if (str_starts_with($variant, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
