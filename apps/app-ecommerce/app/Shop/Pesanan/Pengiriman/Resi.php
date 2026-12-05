<?php

declare(strict_types=1);

namespace App\Shop\Pesanan\Pengiriman;

use App\Shop\Pesanan\Models\Order;
use App\Shop\Pesanan\Models\OrderItem;
use Digitalku\Core\Modules\ModuleManager;
use Digitalku\Modules\Shipping\Data\Address;
use Digitalku\Modules\Shipping\Data\Parcel;
use Digitalku\Modules\Shipping\Shipping;
use Digitalku\Modules\Shipping\ShippingException;

/** Waybill booking and tracking for an order, when module-shipping and its driver support it. */
class Resi
{
    public static function modulAktif(): bool
    {
        return class_exists(Shipping::class) && app(ModuleManager::class)->isEnabled('shipping');
    }

    public function bisaDibuat(Order $o): bool
    {
        return self::modulAktif() && $o->resi === null && $o->alamat !== null && $o->pengiriman_kode !== null
            && app(Shipping::class)->canCreateShipment($o->pengiriman_kode);
    }

    /** @throws ShippingException */
    public function buat(Order $o): string
    {
        $o->loadMissing('items');
        $parcel = new Parcel($o->berat, $o->subtotal, $o->items->where('digital', false)
            ->map(fn (OrderItem $i) => ['nama' => $i->namaLengkap(), 'qty' => $i->qty, 'berat' => $i->berat, 'nilai' => $i->harga])->values()->all());
        $shipment = app(Shipping::class)->createShipment((string) $o->pengiriman_kode, Address::fromArray($o->alamat ?? []), $parcel, $o->nomor);
        $o->forceFill(['resi' => $shipment->resi])->save();

        return $shipment->resi;
    }

    /** @return array{status: string, riwayat: list<array{waktu: string, keterangan: string}>}|null */
    public function lacak(Order $o): ?array
    {
        if (! self::modulAktif() || $o->resi === null || $o->pengiriman_kode === null) {
            return null;
        }
        $t = app(Shipping::class)->track($o->pengiriman_kode, $o->resi);

        return $t === null ? null : ['status' => $t->status, 'riwayat' => $t->riwayat];
    }
}
