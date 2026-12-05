<?php

declare(strict_types=1);

namespace App\Shop\Pelanggan\Models;

use App\Shop\Pelanggan\Notifications\ResetPasswordPelanggan;
use App\Shop\Pelanggan\Notifications\VerifikasiEmailPelanggan;
use App\Shop\Pesanan\Pesanan;
use App\Shop\Wishlist\Models\Wishlist;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Store customer (guard "customer"), never an admin user (spec 30 §6).
 *
 * @property int $id
 * @property string $nama
 * @property string $email
 * @property string|null $telepon
 * @property string $password
 * @property Carbon|null $email_verified_at
 * @property bool $aktif
 * @property Carbon|null $login_terakhir_at
 * @property Carbon $created_at
 */
class Customer extends Authenticatable implements MustVerifyEmail
{
    use Auditable, MustVerifyEmailTrait, Notifiable, SoftDeletes;

    protected $table = 'shop_customers';

    protected $fillable = ['nama', 'email', 'telepon', 'password', 'aktif'];

    protected $hidden = ['password', 'remember_token'];

    /** @var array<string, mixed> */
    protected $attributes = ['aktif' => true];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'login_terakhir_at' => 'datetime',
            'aktif' => 'boolean',
            'password' => 'hashed',
        ];
    }

    protected function auditOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()
            ->logExcept(['password', 'remember_token', 'created_at', 'updated_at', 'login_terakhir_at'])
            ->logOnlyDirty()->dontLogEmptyChanges();
    }

    /** @return HasMany<Address, $this> */
    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class)->orderByDesc('utama')->orderBy('id');
    }

    public function alamatUtama(): ?Address
    {
        return $this->addresses()->first();
    }

    /** A verified address proves ownership: guest orders with it become this customer's. */
    public function markEmailAsVerified(): bool
    {
        $saved = $this->forceFill(['email_verified_at' => $this->freshTimestamp()])->save();
        Pesanan::tautkan($this);

        return $saved;
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifikasiEmailPelanggan);
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordPelanggan($token));
    }

    /**
     * Delete the account on the customer's request: personal data is erased,
     * the row stays (soft-deleted) so orders keep a valid reference.
     */
    public function anonimkan(): void
    {
        DB::transaction(function () {
            $this->addresses()->delete();
            Wishlist::query()->where('customer_id', $this->id)->delete();
            $this->forceFill([
                'nama' => __('shop::shop.pelanggan.terhapus'),
                'email' => 'dihapus-'.$this->id.'-'.Str::lower(Str::random(8)).'@invalid.local',
                'telepon' => null,
                'password' => Str::random(40),
                'remember_token' => null,
                'aktif' => false,
            ])->save();
            $this->delete();
        });
    }
}
