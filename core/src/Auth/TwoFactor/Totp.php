<?php

declare(strict_types=1);

namespace Digitalku\Core\Auth\TwoFactor;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Contracts\Cache\Repository as Cache;
use PragmaRX\Google2FA\Google2FA;

/** Time-based one-time passwords (authenticator apps). */
class Totp
{
    public function __construct(
        private readonly Google2FA $engine,
        private readonly Cache $cache,
    ) {}

    public function generateSecret(): string
    {
        return $this->engine->generateSecretKey(32);
    }

    /** Verify a code; each code is accepted only once per secret (replay protection). */
    public function verify(string $secret, string $code): bool
    {
        $code = preg_replace('/\D/', '', $code) ?? '';
        if (strlen($code) !== 6) {
            return false;
        }

        $key = 'dk.2fa.totp-used.'.hash('sha256', $secret.'|'.$code);
        if ($this->cache->has($key)) {
            return false;
        }

        if ($this->engine->verifyKey($secret, $code, 1) === false) {
            return false;
        }

        $this->cache->put($key, true, 120);

        return true;
    }

    public function otpauthUrl(string $issuer, string $account, string $secret): string
    {
        return $this->engine->getQRCodeUrl($issuer, $account, $secret);
    }

    public function qrSvg(string $issuer, string $account, string $secret, int $size = 192): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($size, 1), new SvgImageBackEnd));
        $svg = $writer->writeString($this->otpauthUrl($issuer, $account, $secret));

        return trim(substr($svg, (int) strpos($svg, "\n") + 1)); // drop the XML declaration
    }
}
