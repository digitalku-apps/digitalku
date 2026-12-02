<?php

declare(strict_types=1);

namespace App\Siakad\Orang;

use Digitalku\Core\Access\Scopes\DataScopes;
use Digitalku\Core\Access\Scopes\ScopeRegistry;
use Digitalku\Core\Auth\Users;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Sign-in accounts for lecturers and students (spec 20 §3): username =
 * NIDN/NIM, random first password, must be changed at first sign-in,
 * scope "self" for the role.
 */
class Akun
{
    /** @return array{user: Model, password: string|null} password only when the account was created */
    public function sync(?Model $user, string $username, string $name, ?string $email, string $role, bool $active, string $errorField): array
    {
        $username = mb_strtolower(trim($username));
        $email = $email !== null && trim($email) !== '' ? mb_strtolower(trim($email)) : null;
        $model = Users::model();

        if ($model::query()->where('username', $username)->when($user, fn ($q) => $q->whereKeyNot($user->getKey()))->exists()) {
            throw ValidationException::withMessages([$errorField => __('siakad::siakad.akun.username_taken', ['username' => $username])]);
        }
        if ($email !== null && $model::query()->where('email', $email)->when($user, fn ($q) => $q->whereKeyNot($user->getKey()))->exists()) {
            throw ValidationException::withMessages(['data.email' => __('siakad::siakad.akun.email_taken')]);
        }

        $password = null;
        if ($user === null) {
            $password = self::generatePassword();
            $user = new $model;
            $user->forceFill(['password' => $password, 'password_change_required' => true]);
        }

        $user->forceFill(['username' => $username, 'name' => $name, 'email' => $email, 'is_active' => $active])->save();

        if (method_exists($user, 'hasRole') && method_exists($user, 'assignRole') && ! $user->hasRole($role)) {
            $user->assignRole($role);
            app(DataScopes::class)->set($user, $role, [ScopeRegistry::SELF => []]);
        }

        return ['user' => $user, 'password' => $password];
    }

    /** New random password; the user must change it at next sign-in. */
    public function resetPassword(Model $user): string
    {
        $password = self::generatePassword();
        $user->forceFill(['password' => $password, 'password_change_required' => true, 'remember_token' => Str::random(60)])->save();

        return $password;
    }

    /** Remove the Siakad role; delete the account when nothing else uses it. */
    public function release(?Model $user, string $role): void
    {
        if ($user === null || ! method_exists($user, 'removeRole') || ! method_exists($user, 'getRoleNames')) {
            return;
        }

        $user->removeRole($role);
        app(DataScopes::class)->prune($user);
        if ($user->getRoleNames()->isEmpty()) {
            $user->delete();
        }
    }

    /** 10 characters, letters and digits, no look-alikes (0/O, 1/l/I). */
    public static function generatePassword(): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
        do {
            $password = '';
            for ($i = 0; $i < 10; $i++) {
                $password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (! preg_match('/[a-z]/', $password) || ! preg_match('/[A-Z]/', $password) || ! preg_match('/\d/', $password));

        return $password;
    }
}
