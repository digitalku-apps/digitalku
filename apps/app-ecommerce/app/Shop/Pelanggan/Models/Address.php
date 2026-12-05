<?php

declare(strict_types=1);

namespace App\Shop\Pelanggan\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * Saved shipping address; one per customer is the main one.
 *
 * @property int $id
 * @property int $customer_id
 * @property string|null $label
 * @property string $penerima
 * @property string $telepon
 * @property string $alamat
 * @property string $provinsi
 * @property string $kota
 * @property string|null $kecamatan
 * @property string|null $kode_pos
 * @property string|null $kode_wilayah
 * @property bool $utama
 */
class Address extends Model
{
    public const FIELDS = ['label', 'penerima', 'telepon', 'alamat', 'provinsi', 'kota', 'kecamatan', 'kode_pos'];

    protected $table = 'shop_customer_addresses';

    protected $guarded = ['id', 'customer_id'];

    protected function casts(): array
    {
        return ['utama' => 'boolean'];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** Make this the main address (the others lose the mark). */
    public function jadikanUtama(): void
    {
        DB::transaction(function () {
            self::query()->where('customer_id', $this->customer_id)->whereKeyNot($this->id)->update(['utama' => false]);
            $this->forceFill(['utama' => true])->save();
        });
    }

    /** One-line form for lists and order snapshots. */
    public function ringkas(): string
    {
        return implode(', ', array_filter([$this->alamat, $this->kecamatan, $this->kota, $this->provinsi, $this->kode_pos]));
    }
}
