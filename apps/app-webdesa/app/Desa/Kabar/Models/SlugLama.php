<?php

declare(strict_types=1);

namespace App\Desa\Kabar\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A previous slug of a news item (redirected with 301).
 *
 * @property int $id
 * @property int $kabar_id
 * @property string $slug
 */
class SlugLama extends Model
{
    protected $table = 'desa_kabar_slug_lama';

    protected $guarded = ['id'];
}
