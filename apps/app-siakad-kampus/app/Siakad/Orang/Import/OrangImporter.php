<?php

declare(strict_types=1);

namespace App\Siakad\Orang\Import;

use App\Siakad\Orang\Akun;
use App\Siakad\Support\ImportHelpers;
use Closure;
use Digitalku\Core\Auth\Users;
use Digitalku\Modules\ImportExport\Import\Importer;
use Illuminate\Database\Eloquent\Model;

/**
 * Shared parts of the lecturer and student importers (spec 20 §3): programs
 * are matched by code or name within the importing user's scope, choices are
 * case-insensitive, and every record gets a sign-in account (username =
 * NIM/NIDN) whose first password must be changed at first sign-in.
 */
abstract class OrangImporter extends Importer
{
    use ImportHelpers;

    /**
     * The username and email must not belong to another account.
     *
     * @return array<string, list<mixed>>
     */
    protected function accountRules(string $usernameColumn, ?string $username, ?Model $existing): array
    {
        $model = Users::model();
        $ownUser = $existing?->getAttribute('user_id');
        $taken = fn (string $column, string $value) => $model::query()->where($column, mb_strtolower(trim($value)))
            ->when($ownUser !== null, fn ($q) => $q->whereKeyNot($ownUser))->exists();

        return [
            $usernameColumn => [function (string $attribute, mixed $value, Closure $fail) use ($username, $taken) {
                if ($username !== null && $username !== '' && $taken('username', $username)) {
                    $fail(__('siakad::siakad.akun.username_taken', ['username' => mb_strtolower($username)]));
                }
            }],
            'email' => [function (string $attribute, mixed $value, Closure $fail) use ($taken) {
                if (is_string($value) && $value !== '' && $taken('email', $value)) {
                    $fail(__('siakad::siakad.akun.email_taken'));
                }
            }],
        ];
    }

    /**
     * Create or update the sign-in account; a password from the file replaces the random one of a new account.
     *
     * @return Model the account
     */
    protected function syncAccount(?Model $user, string $username, string $name, ?string $email, string $role, bool $active, mixed $password): Model
    {
        $result = app(Akun::class)->sync($user, $username, $name, $email, $role, $active, $role);
        if ($result['password'] !== null && is_string($password) && $password !== '') {
            $result['user']->forceFill(['password' => $password, 'password_change_required' => true])->save();
        }

        return $result['user'];
    }
}
