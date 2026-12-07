<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\News\Penulis\Models\Author;
use Database\Factories\UserFactory;
use Digitalku\Core\Access\HasAccess;
use Digitalku\Core\Audit\Auditable;
use Digitalku\Core\Auth\HasTwoFactor;
use Digitalku\Core\Localization\PrefersLocale;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasAccess, HasFactory, HasTwoFactor, Notifiable, PrefersLocale;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** @return HasOne<Author, $this> */
    public function newsAuthor(): HasOne
    {
        return $this->hasOne(Author::class);
    }
}
