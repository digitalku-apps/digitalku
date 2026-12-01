<?php

declare(strict_types=1);

namespace Digitalku\Core\Auth\TwoFactor;

use Digitalku\Core\Auth\Notifications\EmailOtpCode;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Database\Eloquent\Model;

/**
 * Six-digit codes sent by email. Stored hashed in the cache:
 * valid 10 minutes, 5 wrong attempts, resend after 60 s, max 5 sends per 15 minutes.
 */
class EmailOtp
{
    public const TTL = 600;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_DELAY = 60;

    public const MAX_SENDS = 5;

    public const SEND_WINDOW = 900;

    public function __construct(
        private readonly Cache $cache,
        private readonly Hasher $hasher,
    ) {}

    /** Seconds to wait before another code may be sent (0 = allowed). */
    public function availableIn(Model $user): int
    {
        $sends = $this->sends($user);
        $now = time();

        $last = $sends === [] ? null : max($sends);
        if ($last !== null && $now - $last < self::RESEND_DELAY) {
            return self::RESEND_DELAY - ($now - $last);
        }

        if (count($sends) >= self::MAX_SENDS) {
            return self::SEND_WINDOW - ($now - min($sends));
        }

        return 0;
    }

    /** Send a fresh code; false when throttled or the user has no email. */
    public function send(Model $user, ?string $email = null): bool
    {
        $email ??= $user->getAttribute('email');
        if (! is_string($email) || $email === '' || $this->availableIn($user) > 0) {
            return false;
        }

        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);

        $this->cache->put($this->key($user, 'code'), [
            'hash' => $this->hasher->make($code),
            'attempts' => 0,
            'expires' => time() + self::TTL,
        ], self::TTL);

        $sends = $this->sends($user);
        $sends[] = time();
        $this->cache->put($this->key($user, 'sends'), $sends, self::SEND_WINDOW);

        (new EmailOtpCode($code, (int) (self::TTL / 60)))->sendTo($email);

        return true;
    }

    public function verify(Model $user, string $code): bool
    {
        /** @var array{hash: string, attempts: int, expires: int}|null $entry */
        $entry = $this->cache->get($this->key($user, 'code'));
        $code = preg_replace('/\D/', '', $code) ?? '';

        if ($entry === null || $entry['expires'] < time()) {
            return false;
        }

        if ($code !== '' && $this->hasher->check($code, $entry['hash'])) {
            $this->cache->forget($this->key($user, 'code'));

            return true;
        }

        $entry['attempts']++;
        if ($entry['attempts'] >= self::MAX_ATTEMPTS) {
            $this->cache->forget($this->key($user, 'code'));
        } else {
            $this->cache->put($this->key($user, 'code'), $entry, $entry['expires'] - time());
        }

        return false;
    }

    public function hasPendingCode(Model $user): bool
    {
        return $this->cache->has($this->key($user, 'code'));
    }

    /** @return list<int> */
    private function sends(Model $user): array
    {
        $window = time() - self::SEND_WINDOW;

        return array_values(array_filter(
            (array) $this->cache->get($this->key($user, 'sends'), []),
            fn ($t) => is_int($t) && $t > $window,
        ));
    }

    private function key(Model $user, string $suffix): string
    {
        return 'dk.2fa.email.'.$user->getKey().'.'.$suffix;
    }
}
