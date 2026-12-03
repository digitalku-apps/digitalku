<?php

declare(strict_types=1);

namespace App\Siakad\Orang\Import;

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Orang\Akun;
use App\Siakad\Orang\Models\Dosen;
use Closure;
use Digitalku\Core\Auth\Users;
use Digitalku\Modules\ImportExport\Import\Importer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Shared parts of the lecturer and student importers (spec 20 §3): programs
 * are matched by code or name within the importing user's scope, choices are
 * case-insensitive, and every record gets a sign-in account (username =
 * NIM/NIDN) whose first password must be changed at first sign-in.
 */
abstract class OrangImporter extends Importer
{
    /** @var array<string, int>|null lower-case code / label → program id, within scope */
    private ?array $prodiLookup = null;

    protected function prodiId(mixed $value): ?int
    {
        if (! is_scalar($value) || trim((string) $value) === '') {
            return null;
        }
        if ($this->prodiLookup === null) {
            $this->prodiLookup = [];
            foreach (Prodi::query()->get() as $prodi) {
                $this->prodiLookup[mb_strtolower($prodi->kode)] = $prodi->id;
                $this->prodiLookup[mb_strtolower($prodi->label())] = $prodi->id;
            }
        }

        return $this->prodiLookup[mb_strtolower(trim((string) $value))] ?? null;
    }

    /** Code of the first program in scope, as the template example. */
    protected function exampleProdi(): string
    {
        return (string) (Prodi::query()->orderBy('kode')->value('kode') ?? '55201');
    }

    /** Template instruction line listing the program codes the importing user may use. */
    protected function prodiList(): string
    {
        $codes = Prodi::query()->orderBy('kode')->get()->map(fn (Prodi $p) => $p->kode.' = '.$p->label())->implode('; ');

        return __('siakad::siakad.import.prodi_list', ['list' => $codes !== '' ? $codes : '—']);
    }

    /** Lecturer by NIDN, NIDK, NUPTK or NIP. */
    protected function dosenId(mixed $value): ?int
    {
        if (! is_scalar($value) || trim((string) $value) === '') {
            return null;
        }
        $value = trim((string) $value);
        $id = Dosen::withoutDataScope()->where(fn ($q) => $q->where('nidn', $value)->orWhere('nidk', $value)->orWhere('nuptk', $value)->orWhere('nip', $value))->value('id');

        return $id === null ? null : (int) $id;
    }

    /** @return Closure(string, mixed, Closure): void */
    protected function prodiRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($value !== null && $value !== '' && $this->prodiId($value) === null) {
                $fail(__('siakad::siakad.import.unknown_prodi', ['value' => (string) $value]));
            }
        };
    }

    /**
     * Case-insensitive choice from a fixed list.
     *
     * @param  list<string>  $values
     * @return Closure(string, mixed, Closure): void
     */
    protected function choiceRule(array $values): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($values): void {
            if ($value !== null && $value !== '' && $this->choice($value, $values) === null) {
                $fail(__('siakad::siakad.import.invalid_choice', ['values' => implode(', ', $values)]));
            }
        };
    }

    /** @param  list<string>  $values */
    protected function choice(mixed $value, array $values): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }
        $normalize = fn (string $text) => Str::of($text)->trim()->lower()->replace([' ', '-'], '_')->toString();
        $wanted = $normalize((string) $value);
        foreach ($values as $option) {
            if ($normalize($option) === $wanted) {
                return $option;
            }
        }

        return null;
    }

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

    public function authorizeRow(array $row, ?Model $existing): ?string
    {
        $user = auth()->user();
        $resource = Str::after($this->key(), 'siakad.');
        if ($existing !== null && ! ($user !== null && $user->can("siakad.{$resource}.update"))) {
            return __('siakad::siakad.import.cannot_update');
        }

        return null;
    }

    /**
     * Only the filled values, so updating from a partial file keeps what is there.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    protected static function filled(array $values): array
    {
        return array_filter($values, fn ($v) => $v !== null && $v !== '');
    }
}
