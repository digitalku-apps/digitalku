<?php

declare(strict_types=1);

namespace Digitalku\Core\Auth;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/** Access to the application's User model. */
final class Users
{
    /** @return class-string<Model> */
    public static function model(): string
    {
        $model = config('auth.providers.users.model');

        if (! is_string($model) || ! is_subclass_of($model, Model::class)) {
            throw new InvalidArgumentException('auth.providers.users.model must be an Eloquent model.');
        }

        return $model;
    }

    public static function findByUsername(string $username): ?Model
    {
        return self::model()::query()->where('username', mb_strtolower(trim($username)))->first();
    }

    public static function find(mixed $id): ?Model
    {
        return $id === null ? null : self::model()::query()->find($id);
    }
}
