<?php

namespace Digitalku\Core\Tests\Fixtures;

use Digitalku\Core\Access\Scopes\HasDataScope;
use Illuminate\Database\Eloquent\Model;

class Enrollment extends Model
{
    use HasDataScope;

    public $timestamps = false;

    protected $guarded = [];

    public function dataScopeColumns(): array
    {
        return ['prodi' => 'prodi_id', 'self' => 'user_id'];
    }
}
