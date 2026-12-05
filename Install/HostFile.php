<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Install;

/**
 * A file of the host's assets and the lines that this package needs in it.
 */
final readonly class HostFile
{
    /**
     * @param  list<string>  $lines
     */
    public function __construct(public string $path, public string $entry, private string $absolute, private array $lines) {}

    public function exists(): bool
    {
        return is_file($this->absolute);
    }

    /**
     * @return list<string>
     */
    public function missing(): array
    {
        $contents = $this->exists() ? $this->withDoubleQuotes((string) file_get_contents($this->absolute)) : '';

        return array_values(array_filter($this->lines, fn (string $line): bool => ! str_contains($contents, $this->withDoubleQuotes($line))));
    }

    /**
     * The quote of a line does not matter: Laravel's own `app.css` writes single quotes.
     */
    private function withDoubleQuotes(string $text): string
    {
        return str_replace("'", '"', $text);
    }

    public function complete(): bool
    {
        return $this->missing() === [];
    }
}
