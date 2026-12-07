<?php

declare(strict_types=1);

namespace App\News\Artikel\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A slug an article used before; requests for it redirect (301) to the current URL.
 *
 * @property int $id
 * @property int $article_id
 * @property string $slug
 */
class OldSlug extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'news_article_slugs';

    protected $guarded = ['id'];
}
