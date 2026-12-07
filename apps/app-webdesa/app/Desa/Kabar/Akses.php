<?php

declare(strict_types=1);

namespace App\Desa\Kabar;

use App\Desa\Kabar\Models\Kabar;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Who may see, edit and publish which news items (spec 50 §3, §5). */
final class Akses
{
    public static function semua(?User $user): bool
    {
        return $user?->can('desa.kabar.semua') ?? false;
    }

    public static function bolehUbah(?User $user, Kabar $kabar): bool
    {
        return $user !== null && $user->can('desa.kabar.update') && (self::semua($user) || $kabar->penulis_id === $user->getKey());
    }

    public static function bolehHapus(?User $user, Kabar $kabar): bool
    {
        return $user !== null && $user->can('desa.kabar.delete') && (self::semua($user) || $kabar->penulis_id === $user->getKey());
    }

    /** Publishing: editors, or writers when the village allows them to publish on their own. */
    public static function bolehTerbit(?User $user): bool
    {
        return $user !== null && ($user->can('desa.kabar.terbit') || (bool) setting('desa.kabar.terbit_sendiri', false));
    }

    /**
     * Only the user's own items unless they may see all.
     *
     * @param  Builder<Kabar>  $query
     * @return Builder<Kabar>
     */
    public static function batasi(Builder $query, ?User $user): Builder
    {
        return self::semua($user) ? $query : $query->where('penulis_id', $user?->getKey() ?? 0);
    }
}
