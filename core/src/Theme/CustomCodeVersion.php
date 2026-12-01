<?php

declare(strict_types=1);

namespace Digitalku\Core\Theme;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string|null $css
 * @property string|null $js_head
 * @property string|null $js_body
 * @property int|null $user_id
 * @property Carbon|null $created_at
 */
class CustomCodeVersion extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'dk_custom_code_versions';

    protected $fillable = ['css', 'js_head', 'js_body', 'user_id'];
}
