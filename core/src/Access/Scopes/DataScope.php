<?php

declare(strict_types=1);

namespace Digitalku\Core\Access\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Global scope added by HasDataScope: filters rows for the signed-in user.
 *
 * @template TModel of Model
 *
 * @implements Scope<TModel>
 */
class DataScope implements Scope
{
    /**
     * @param  Builder<covariant TModel>  $builder
     * @param  TModel  $model
     */
    public function apply(Builder $builder, Model $model): void
    {
        $guard = auth()->guard();

        // hasUser() never triggers a query, so scoping the User model cannot recurse.
        if (! $guard->hasUser()) {
            return;
        }

        $user = $guard->user();
        if (! $user instanceof Model || ! method_exists($model, 'dataScopeColumns') || ! method_exists($model, 'dataScopePermission')) {
            return;
        }

        app(DataScopes::class)->apply($builder, $user, $model->dataScopeColumns(), $model->dataScopePermission());
    }
}
