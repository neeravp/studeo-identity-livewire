<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Livewire\Mechanisms\HandleComponents\Checksum;
use Studeo\Identity\Screens;
use Studeo\Identity\Support\RequestRoute;
use Studeo\IdentityLivewire\Livewire\UpdateOrigin;

/**
 * A snapshot as Livewire makes it: the memo carries the path and the method of the page, and the checksum signs the whole.
 */
function originSnapshot(string $path = 'identity/account/password', string $method = 'GET', bool $genuine = true): string
{
    $snapshot = ['data' => [], 'memo' => ['id' => 'abc', 'name' => 'x', 'path' => $path, 'method' => $method]];
    $snapshot['checksum'] = $genuine ? Checksum::generate($snapshot) : str_repeat('0', 64);

    return (string) json_encode($snapshot);
}

/**
 * @param  list<mixed>  $components
 */
function originRequest(array $components, bool $header = true): Request
{
    $server = ['CONTENT_TYPE' => 'application/json'] + ($header ? ['HTTP_X_LIVEWIRE' => '1'] : []);

    return Request::create('/livewire/update', 'POST', [], [], [], $server, (string) json_encode(['components' => $components]));
}

it('names the route of the page that the component came from', function () {
    $request = originRequest([['snapshot' => originSnapshot()]]);

    expect((new UpdateOrigin)($request))->toBe(Screens::name('account.password.edit'));
});

it('names the page when several components come from it', function () {
    $request = originRequest([['snapshot' => originSnapshot()], ['snapshot' => originSnapshot()]]);

    expect((new UpdateOrigin)($request))->toBe(Screens::name('account.password.edit'));
});

it('gives nothing when the components come from different pages', function () {
    $request = originRequest([['snapshot' => originSnapshot()], ['snapshot' => originSnapshot('identity/account/profile')]]);

    expect((new UpdateOrigin)($request))->toBeNull();
});

it('gives nothing when one component cannot be read, even if the others are genuine', function () {
    $request = originRequest([['snapshot' => originSnapshot()], ['snapshot' => 'not json']]);

    expect((new UpdateOrigin)($request))->toBeNull();
});

it('gives nothing for a snapshot whose checksum is not genuine', function () {
    $request = originRequest([['snapshot' => originSnapshot(genuine: false)]]);

    expect((new UpdateOrigin)($request))->toBeNull();
});

it('gives nothing for a snapshot that was changed after it was signed', function () {
    $snapshot = json_decode(originSnapshot(), true);
    $snapshot['memo']['path'] = 'identity/account/profile';

    expect((new UpdateOrigin)(originRequest([['snapshot' => json_encode($snapshot)]])))->toBeNull();
});

it('gives nothing for a request that is not a Livewire update', function () {
    $request = originRequest([['snapshot' => originSnapshot()]], header: false);

    expect((new UpdateOrigin)($request))->toBeNull();
});

it('gives nothing for a page that does not exist or a method that the page does not take', function (string $path, string $method) {
    $request = originRequest([['snapshot' => originSnapshot($path, $method)]]);

    expect((new UpdateOrigin)($request))->toBeNull();
})->with([
    'unknown path' => ['no/such/page', 'GET'],
    'wrong method' => ['identity/account/password', 'DELETE'],
]);

it('gives nothing without components or with something that is not a component', function (mixed $components) {
    $request = Request::create('/livewire/update', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_LIVEWIRE' => '1'], (string) json_encode(['components' => $components]));

    expect((new UpdateOrigin)($request))->toBeNull();
})->with([
    'none' => [[]],
    'a string' => ['x'],
    'no snapshot' => [[['updates' => []]]],
    'a snapshot that is not a string' => [[['snapshot' => ['memo' => []]]]],
]);

it('is registered with Identity by the provider', function () {
    $request = originRequest([['snapshot' => originSnapshot()]]);

    expect((new RequestRoute)->nameOf($request))->toBe(Screens::name('account.password.edit'));
});
