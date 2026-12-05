<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Install;

use Illuminate\Support\Facades\Route;
use Studeo\Identity\Screens;

/**
 * One restricted-account redirect of Identity: the key of `identity.redirect_routes`, the screen of the contract that it names and the route name of
 * that screen (from `Screens`, never typed).
 */
final readonly class Redirect
{
    public string $routeName;

    public function __construct(public string $configKey, public string $screenKey)
    {
        $this->routeName = Screens::name($screenKey);
    }

    public function isSet(): bool
    {
        return config("identity.redirect_routes.{$this->configKey}") === $this->routeName;
    }

    public function routeExists(): bool
    {
        return Route::has($this->routeName);
    }

    public function line(): string
    {
        return "'{$this->configKey}' => '{$this->routeName}',";
    }
}
