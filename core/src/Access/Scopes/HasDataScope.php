<?php

declare(strict_types=1);

namespace Digitalku\Core\Access\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Restrict queries to the signed-in user's data scope.
 *
 *   public function dataScopeColumns(): array
 *   {
 *       return ['prodi' => 'prodi_id', 'self' => 'user_id'];   // scope type → column
 *   }
 *
 *   public function dataScopePermission(): ?string             // optional
 *   {
 *       return 'siakad.mahasiswa.view';
 *   }
 *
 * Skip for system work: Model::withoutDataScope()->...
 */
trait HasDataScope
{
    public static function bootHasDataScope(): void
    {
        static::addGlobalScope(new DataScope);
    }

    /** @return Builder<static> */
    public static function withoutDataScope(): Builder
    {
        return static::query()->withoutGlobalScope(DataScope::class);
    }

    /** @return array<string, string> scope type → column */
    abstract public function dataScopeColumns(): array;

    /** Only roles holding this permission are considered (null = all roles except "user"). */
    public function dataScopePermission(): ?string
    {
        return null;
    }

    /** For policies: is this record inside the user's scope? */
    public function isWithinDataScope(Model $user): bool
    {
        $query = static::withoutDataScope()->whereKey($this->getKey());
        app(DataScopes::class)->apply($query, $user, $this->dataScopeColumns(), $this->dataScopePermission());

        return $query->exists();
    }
}
