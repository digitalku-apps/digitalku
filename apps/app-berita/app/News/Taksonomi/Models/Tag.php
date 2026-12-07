<?php

declare(strict_types=1);

namespace App\News\Taksonomi\Models;

use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;

/**
 * Free-form article tag (spec 40 §6).
 *
 * @property int $id
 * @property string $nama
 * @property string $slug
 */
class Tag extends Model
{
    use Auditable;

    protected $table = 'news_tags';

    protected $guarded = ['id'];
}
