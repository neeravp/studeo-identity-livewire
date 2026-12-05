<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests\Support;

use Illuminate\Http\Response;
use Illuminate\Testing\TestResponse;
use Studeo\IdentityLivewire\Tests\TestCase;

use function Livewire\trigger;

/**
 * A real update request, as the browser sends it: the snapshot of a page is read from its HTML and posted, with one call, to the update route of
 * Livewire. `Livewire::test` is not used: it skips the persistent middleware. One PHP process serves every request of a test and Livewire forgets
 * the route whose middleware it applied last only when it flushes its state, so the flush is triggered before each request.
 */
final class UpdateRequests
{
    public const string BROWSER = 'text/html, application/xhtml+xml';

    public const string JSON = 'application/json';

    /**
     * @param  TestResponse<Response>  $page
     * @param  list<mixed>  $params
     * @return TestResponse<Response>
     */
    public static function send(TestCase $test, TestResponse $page, string $method = 'increment', string $accept = self::BROWSER, array $params = []): TestResponse
    {
        preg_match('/wire:snapshot="([^"]*)"/', $page->getContent() ?: '', $found);

        trigger('flush-state');

        return $test->postJson(route('default-livewire.update', absolute: false), [
            'components' => [[
                'snapshot' => html_entity_decode($found[1] ?? '', ENT_QUOTES),
                'updates' => (object) [],
                'calls' => [['path' => '', 'method' => $method, 'params' => $params]],
            ]],
        ], ['X-Livewire' => 'true', 'Accept' => $accept]);
    }
}
