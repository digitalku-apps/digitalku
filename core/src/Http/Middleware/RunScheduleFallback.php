<?php

declare(strict_types=1);

namespace Digitalku\Core\Http\Middleware;

use Closure;
use Digitalku\Core\System\Scheduler;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Runs the scheduler after the response when there is no cron (see Scheduler). */
final class RunScheduleFallback
{
    public function __construct(private readonly Scheduler $scheduler) {}

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (app()->runningUnitTests() || app()->runningInConsole()) {
            return;
        }

        try {
            if ($this->scheduler->shouldRunFallback()) {
                $this->scheduler->runFallback();
            }
        } catch (Throwable) {
            // never break a request because of the fallback
        }
    }
}
