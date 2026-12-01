<?php

namespace Digitalku\Core\Tests\Fixtures;

use Digitalku\Core\Access\HasAccess;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasAccess;

    protected $table = 'users';

    protected $guarded = [];
}
