<?php

declare(strict_types=1);

namespace App\Shop\Katalog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $attribute_id
 * @property string $nilai
 * @property int $urutan
 */
class AttributeValue extends Model
{
    public $timestamps = false;

    protected $table = 'shop_attribute_values';

    protected $guarded = ['id'];

    /** @return BelongsTo<Attribute, $this> */
    public function attribute(): BelongsTo
    {
        return $this->belongsTo(Attribute::class);
    }
}
