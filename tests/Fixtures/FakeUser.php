<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;

/**
 * A user model with the one column that the availability check of an email address reads.
 */
final class FakeUser extends Model
{
    protected $table = 'users';

    public $timestamps = false;

    protected $guarded = [];
}
