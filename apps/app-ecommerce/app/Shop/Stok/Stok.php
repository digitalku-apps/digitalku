<?php

declare(strict_types=1);

namespace App\Shop\Stok;

use App\Models\User;
use App\Shop\Katalog\Models\Variant;
use App\Shop\Stok\Models\StockMovement;
use App\Shop\Stok\Notifications\StokMenipis;
use App\Shop\Support\Kabar;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * The only way stock changes (spec 30 §5): each change locks the variant
 * row, writes a movement and stores the new stock on the variant.
 */
class Stok
{
    /**
     * Add (+) or remove (−) units.
     *
     * @throws StokException when the stock would go below zero (and backorders are off)
     */
    public function ubah(Variant $variant, int $jumlah, string $jenis, ?string $catatan = null, ?Model $referensi = null, ?Authenticatable $user = null): StockMovement
    {
        if (! in_array($jenis, StockMovement::JENIS, true)) {
            throw new StokException(__('shop::shop.stok.err.jenis'));
        }
        if ($jumlah === 0) {
            throw new StokException(__('shop::shop.stok.err.nol'));
        }

        return DB::transaction(function () use ($variant, $jumlah, $jenis, $catatan, $referensi, $user) {
            /** @var Variant $locked */
            $locked = Variant::query()->lockForUpdate()->findOrFail($variant->id);
            $baru = $locked->stok + $jumlah;
            if ($jumlah < 0 && $baru < 0 && $locked->kelola_stok && ! $locked->izinkan_habis) {
                throw new StokException(__('shop::shop.stok.err.kurang', ['sku' => $locked->sku, 'stok' => $locked->stok]));
            }

            $lama = $locked->stok;
            $locked->forceFill(['stok' => $baru])->save();
            $variant->setRawAttributes($locked->getAttributes(), true);
            $batas = (int) setting('toko.stok.menipis', 5);
            if ($locked->kelola_stok && $lama > $batas && $baru <= $batas) {
                DB::afterCommit(fn () => $this->kabari($locked));
            }

            return StockMovement::query()->create([
                'variant_id' => $locked->id,
                'jumlah' => $jumlah,
                'stok_setelah' => $baru,
                'jenis' => $jenis,
                'referensi_type' => $referensi?->getMorphClass(),
                'referensi_id' => $referensi?->getKey(),
                'catatan' => $catatan !== null ? mb_substr($catatan, 0, 255) : null,
                'user_id' => $user?->getAuthIdentifier() ?? auth('web')->id(), // staff only, never a customer
            ]);
        });
    }

    /**
     * Stock count: set the physical quantity; the difference becomes an adjustment (null when equal).
     *
     * @throws StokException
     */
    public function setFisik(Variant $variant, int $fisik, ?string $catatan = null, ?Authenticatable $user = null): ?StockMovement
    {
        if ($fisik < 0) {
            throw new StokException(__('shop::shop.stok.err.negatif'));
        }

        return DB::transaction(function () use ($variant, $fisik, $catatan, $user) {
            $stok = (int) Variant::query()->lockForUpdate()->whereKey($variant->id)->value('stok');
            $selisih = $fisik - $stok;

            return $selisih === 0 ? null : $this->ubah($variant, $selisih, StockMovement::PENYESUAIAN, $catatan, null, $user);
        });
    }

    /** Tell stock staff once, when a variant crosses the low-stock level. */
    private function kabari(Variant $v): void
    {
        if (! Kabar::aktif()) {
            return;
        }
        $users = User::query()->whereHas('roles')->get()->filter(fn (User $u) => $u->can('shop.stok.update'));
        if ($users->isNotEmpty()) {
            $v->loadMissing(['product', 'values']);
            rescue(fn () => Notification::send($users, new StokMenipis($v->fullName(), $v->sku, $v->stok)));
        }
    }
}
