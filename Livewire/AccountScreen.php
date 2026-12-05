<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Studeo\IdentityLivewire\Livewire\Concerns\RaisesToasts;

/**
 * The base of the screens of the signed-in user about their own account: the user, and the messages after an action. The routes of these screens
 * need a signed-in user (`Screens`), so the user is there.
 */
abstract class AccountScreen extends Screen
{
    use RaisesToasts;

    /**
     * @return Authenticatable&Model
     */
    protected function user(): Authenticatable
    {
        /** @var Authenticatable&Model $user */
        $user = Auth::user();

        return $user;
    }
}
