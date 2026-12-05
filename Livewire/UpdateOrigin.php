<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Illuminate\Http\Request;
use Livewire\Mechanisms\HandleComponents\Checksum;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * The route of the page that a Livewire update request came from, for the restriction of an account in Identity (`Identity::resolveRestrictedRouteUsing`).
 * An update is a post to one route of Livewire whatever the page, so a restricted account (a password that must change, a second factor that is
 * required) could not use the screen that it is sent to. The answer is read from the snapshots of the components, which carry the path and the method of
 * the page that rendered them. A snapshot counts only when its checksum is genuine (the key of the application signs it; Livewire checks it again when it
 * hydrates the component), and every component of the request must come from the same page: anything else gives null, and the route of the request counts.
 */
final class UpdateOrigin
{
    public function __invoke(Request $request): ?string
    {
        if (! $request->headers->has('X-Livewire')) {
            return null;
        }

        $pages = array_unique(array_map($this->pageOf(...), $this->componentsOf($request)));

        return count($pages) === 1 ? $pages[0] : null;
    }

    /**
     * @return list<mixed>
     */
    private function componentsOf(Request $request): array
    {
        $components = $request->input('components');

        return is_array($components) ? array_values($components) : [];
    }

    private function pageOf(mixed $component): ?string
    {
        $snapshot = $this->genuineSnapshotOf($component);
        $path = $snapshot['memo']['path'] ?? null;
        $method = $snapshot['memo']['method'] ?? null;

        return $this->areText($path, $method) ? $this->routeNameOf((string) $path, (string) $method) : null;
    }

    /**
     * @return array<mixed>|null
     */
    private function genuineSnapshotOf(mixed $component): ?array
    {
        $json = is_array($component) ? ($component['snapshot'] ?? null) : null;
        $snapshot = is_string($json) ? json_decode($json, true) : null;

        return $this->isGenuine($snapshot) ? $snapshot : null;
    }

    private function routeNameOf(string $path, string $method): ?string
    {
        try {
            return app('router')->getRoutes()->match(Request::create('/'.ltrim($path, '/'), $method))->getName();
        } catch (HttpException) {
            return null;
        }
    }

    /**
     * @phpstan-assert-if-true array<mixed> $snapshot
     */
    private function isGenuine(mixed $snapshot): bool
    {
        if (! is_array($snapshot)) {
            return false;
        }

        $checksum = $snapshot['checksum'] ?? null;

        unset($snapshot['checksum']);

        return $this->isSignatureOf($checksum, $snapshot);
    }

    /**
     * @param  array<mixed>  $snapshot
     */
    private function isSignatureOf(mixed $checksum, array $snapshot): bool
    {
        return is_string($checksum) && hash_equals(Checksum::generate($snapshot), $checksum);
    }

    private function areText(mixed $first, mixed $second): bool
    {
        return is_string($first) && is_string($second);
    }
}
