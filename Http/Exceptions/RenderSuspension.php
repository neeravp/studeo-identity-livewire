<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Http\Exceptions;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\HtmlString;
use Studeo\Identity\Screens;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * The 403 that Identity answers to a user who was suspended while the session was alive (`EnsureUserIsNotSuspended` ends the session and aborts with the
 * message "Your account is suspended."): for a request for a page, a page of the package takes the place of the stock error page, in the layout that the
 * key `layout` names, as a screen would be. The 403 can come from any route of the host, so this is a renderer of the handler and not a screen.
 * Any other exception, a request that asks for JSON and an update request of Livewire (its client shows an answer that is not a redirect in a frame of
 * its own) are left to the handler of the host (null).
 */
final class RenderSuspension
{
    public function __invoke(HttpException $exception, Request $request): ?Response
    {
        if ($exception->getStatusCode() !== 403 || $exception->getMessage() !== __('Your account is suspended.') || $request->expectsJson() || $request->hasHeader('X-Livewire')) {
            return null;
        }

        $page = view('identity-livewire::suspended', [
            'message' => $exception->getMessage(),
            'loginUrl' => Route::has(Screens::name('login')) ? route(Screens::name('login'), absolute: false) : null,
        ])->render();

        return response(view((string) config('identity-livewire.layout'), [
            'slot' => new HtmlString($page),
            'title' => __('identity-livewire::suspended.title'),
        ])->render(), 403);
    }
}
