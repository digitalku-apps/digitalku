<?php

namespace Digitalku\Core\Tests\Fixtures;

use Digitalku\Core\Access\HasAccess;
use Digitalku\Core\Auth\HasTwoFactor;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasAccess, HasTwoFactor;

    protected $table = 'users';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }
}
