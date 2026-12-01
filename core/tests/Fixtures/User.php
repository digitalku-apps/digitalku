<?php

namespace Digitalku\Core\Tests\Fixtures;

use Digitalku\Core\Access\HasAccess;
use Digitalku\Core\Audit\Auditable;
use Digitalku\Core\Auth\HasTwoFactor;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Auditable, HasAccess, HasTwoFactor, Notifiable;

    protected $table = 'users';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }
}
