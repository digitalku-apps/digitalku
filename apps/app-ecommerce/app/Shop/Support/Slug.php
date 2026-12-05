<?php

declare(strict_types=1);

namespace App\Shop\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Unique URL slugs: "kaos", "kaos-2", … */
final class Slug
{
    /**
     * @param  class-string<Model>  $model
     * @param  string|array<string, string|null>|null  $source  text or translations (first filled one is used)
     */
    public static function unique(string $model, string|array|null $source, ?int $ignoreId = null, string $fallback = 'item', int $max = 110): string
    {
        $text = is_array($source) ? (string) (array_values(array_filter($source, fn ($v) => is_string($v) && trim($v) !== ''))[0] ?? '') : (string) $source;
        $base = mb_substr(Str::slug($text) ?: $fallback, 0, $max);
        $slug = $base;
        // Without global scopes so soft-deleted records keep their slug reserved.
        $taken = fn (string $s): bool => $model::query()->withoutGlobalScopes()->where('slug', $s)
            ->whereKeyNot($ignoreId ?? 0)->exists();
        for ($n = 2; $taken($slug); $n++) {
            $slug = $base.'-'.$n;
        }

        return $slug;
    }
}
