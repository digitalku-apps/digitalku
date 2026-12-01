<?php

declare(strict_types=1);

namespace Digitalku\Core\Auth;

use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * Failed-login limiter per username + IP. Each lockout doubles the next lockout
 * (1, 2, 4 … max 64 minutes) until a successful login or `dk:user:unlock`.
 */
class LoginThrottle
{
    public function __construct(
        private readonly RateLimiter $limiter,
        private readonly Cache $cache,
    ) {}

    public function tooManyAttempts(string $username, string $ip): bool
    {
        return $this->limiter->tooManyAttempts($this->key($username, $ip), $this->maxAttempts());
    }

    public function availableIn(string $username, string $ip): int
    {
        return $this->limiter->availableIn($this->key($username, $ip));
    }

    public function hit(string $username, string $ip): void
    {
        $key = $this->key($username, $ip);
        $level = (int) $this->cache->get($key.':level', 0);

        $this->limiter->hit($key, 60 * (2 ** min($level, 6)));

        if ($this->limiter->attempts($key) >= $this->maxAttempts()) {
            $this->cache->put($key.':level', $level + 1, 86400);
        }

        $ips = (array) $this->cache->get($this->indexKey($username), []);
        $ips[$ip] = true;
        $this->cache->put($this->indexKey($username), $ips, 86400);
    }

    public function clear(string $username, string $ip): void
    {
        $key = $this->key($username, $ip);
        $this->limiter->clear($key);
        $this->cache->forget($key.':level');
    }

    /** Clear the lockout for a username on every IP. */
    public function unlock(string $username): void
    {
        foreach (array_keys((array) $this->cache->get($this->indexKey($username), [])) as $ip) {
            $this->clear($username, (string) $ip);
        }
        $this->cache->forget($this->indexKey($username));
    }

    private function maxAttempts(): int
    {
        return max(1, (int) setting('security.login.max_attempts', 5));
    }

    private function key(string $username, string $ip): string
    {
        return 'dk-login:'.sha1(mb_strtolower($username).'|'.$ip);
    }

    private function indexKey(string $username): string
    {
        return 'dk-login-ips:'.sha1(mb_strtolower($username));
    }
}
