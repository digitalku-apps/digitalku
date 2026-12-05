<?php

declare(strict_types=1);

namespace App\Shop\Pelanggan\Http;

use App\Shop\Pelanggan\Models\Customer;
use App\Shop\Support\Url;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Store account access (alias "shop.pelanggan"):
 *   shop.pelanggan:tamu          only when not signed in as customer
 *   shop.pelanggan:masuk         signed in, active account
 *   shop.pelanggan:terverifikasi signed in, active, email verified
 */
final class Pelanggan
{
    public const INTENDED = 'shop.akun.intended';

    public static function current(): ?Customer
    {
        $c = Auth::guard('customer')->user();

        return $c instanceof Customer ? $c : null;
    }

    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next, string $mode = 'masuk'): Response
    {
        $customer = self::current();

        if ($mode === 'tamu') {
            return $customer !== null ? redirect()->to(Url::to('akun')) : $next($request);
        }

        if ($customer === null || ! $customer->aktif) {
            if ($customer !== null) {
                Auth::guard('customer')->logout();
            }
            if ($request->isMethod('GET') && ! $request->expectsJson()) {
                $request->session()->put(self::INTENDED, $request->fullUrl());
            }

            return redirect()->to(Url::to('akun.masuk'));
        }

        if ($mode === 'terverifikasi' && ! $customer->hasVerifiedEmail()) {
            return redirect()->to(Url::to('akun.verifikasi'));
        }

        return $next($request);
    }
}
