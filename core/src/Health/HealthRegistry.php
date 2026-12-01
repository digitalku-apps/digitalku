<?php

declare(strict_types=1);

namespace Digitalku\Core\Health;

use Closure;
use Digitalku\Core\Support\Label;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Health checks (Tools → Health). Core registers server, folders, security,
 * schedule and email checks; modules add their own (backup, update, Feeder, ...).
 *
 * The last run is cached so the page and the dashboard widget are instant.
 */
class HealthRegistry
{
    public const CACHE_KEY = 'dk.health.last';

    /** @var array<string, array{label: Label, order: int}> */
    private array $groups = [];

    /** @var array<string, array{group: string, label: Label, run: Closure(): Result, order: int}> */
    private array $checks = [];

    public function __construct(private readonly Cache $cache) {}

    /** @param string|array<string, string> $label */
    public function group(string $key, string|array $label, int $order = 100): self
    {
        $this->groups[$key] = ['label' => Label::from($label), 'order' => $order];

        return $this;
    }

    /**
     * @param  string|array<string, string>  $label
     * @param  Closure(): Result  $run
     */
    public function check(string $key, string $group, string|array $label, Closure $run, int $order = 100): self
    {
        $this->checks[$key] = ['group' => $group, 'label' => Label::from($label), 'run' => $run, 'order' => $order];

        return $this;
    }

    public function remove(string $key): self
    {
        unset($this->checks[$key]);

        return $this;
    }

    /** @return array<string, array{label: Label, order: int}> */
    public function groups(): array
    {
        $groups = $this->groups;
        uasort($groups, fn ($a, $b) => $a['order'] <=> $b['order']);

        return $groups;
    }

    /** @return array<string, array{group: string, label: Label, run: Closure(): Result, order: int}> */
    public function checks(): array
    {
        $checks = $this->checks;
        uasort($checks, fn ($a, $b) => $a['order'] <=> $b['order']);

        return $checks;
    }

    /**
     * Run every check and remember the results.
     *
     * @return array<string, Result>
     */
    public function run(): array
    {
        $results = [];
        foreach ($this->checks() as $key => $check) {
            try {
                $results[$key] = ($check['run'])();
            } catch (Throwable $e) {
                $results[$key] = Result::failed(__('dk::health.check_error', ['error' => $e->getMessage()]));
            }
        }

        $this->cache->forever(self::CACHE_KEY, [
            'at' => now()->toIso8601String(),
            'results' => array_map(fn (Result $r) => $r->toArray(), $results),
        ]);

        return $results;
    }

    /** @return array<string, Result>|null results of the last run */
    public function last(): ?array
    {
        $data = $this->cache->get(self::CACHE_KEY);
        if (! is_array($data) || ! is_array($data['results'] ?? null)) {
            return null;
        }

        return array_map(fn ($r) => Result::fromArray((array) $r), $data['results']);
    }

    public function lastRunAt(): ?Carbon
    {
        $data = $this->cache->get(self::CACHE_KEY);

        return is_array($data) && is_string($data['at'] ?? null) ? Carbon::parse($data['at']) : null;
    }

    /** @param array<string, Result> $results */
    public static function overall(array $results): Status
    {
        $worst = Status::Ok;
        foreach ($results as $result) {
            if ($result->status->weight() > $worst->weight()) {
                $worst = $result->status;
            }
        }

        return $worst;
    }

    /**
     * @param  array<string, Result>  $results
     * @return array<string, int> status value → count
     */
    public static function counts(array $results): array
    {
        $counts = ['ok' => 0, 'warning' => 0, 'failed' => 0, 'skipped' => 0];
        foreach ($results as $result) {
            $counts[$result->status->value]++;
        }

        return $counts;
    }
}
