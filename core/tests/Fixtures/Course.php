<?php

namespace Digitalku\Core\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class Course extends Model
{
    use HasTranslations;

    protected $table = 'enrollments';

    public $timestamps = false;

    protected $guarded = [];

    /** @var list<string> */
    public array $translatable = ['name'];
}
