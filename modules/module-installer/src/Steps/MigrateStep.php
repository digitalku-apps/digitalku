<?php

declare(strict_types=1);

namespace Digitalku\Modules\Installer\Steps;

use Digitalku\Modules\Installer\Installer;
use Digitalku\Modules\Installer\Migrations;
use Throwable;

/** Step 4: migrations in chunks (web: AJAX, CLI: loop) + base data. */
class MigrateStep extends Step
{
    public function key(): string
    {
        return 'migrate';
    }

    public function view(): string
    {
        return 'installer::steps.migrate';
    }

    public function viewData(Context $context): array
    {
        $migrations = app(Migrations::class);

        try {
            return ['total' => count($migrations->all()), 'pending' => count($migrations->pending()), 'error' => null];
        } catch (Throwable $e) {
            Installer::log('Migration status failed: '.$e->getMessage());

            return ['total' => 0, 'pending' => 0, 'error' => __('installer::installer.errors.db_connect', ['error' => $e->getMessage()])];
        }
    }

    public function fromAnswers(array $answers): ?array
    {
        return [];
    }

    /**
     * One chunk; returns progress. Marks the step done after the last chunk.
     *
     * @return array{done: int, total: int, finished: bool, ran: list<string>}
     */
    public static function chunk(int $size): array
    {
        try {
            $result = app(Migrations::class)->runChunk($size);
            if ($result['finished']) {
                app(Migrations::class)->baseData((string) Installer::data('locale', app()->getLocale()));
                Installer::complete('migrate');
            }

            return $result;
        } catch (Throwable $e) {
            Installer::log("Migration failed: {$e->getMessage()}\n{$e->getTraceAsString()}");
            throw new StepFailed(__('installer::installer.errors.migrate', ['error' => mb_substr($e->getMessage(), 0, 300)]));
        }
    }

    public function handle(array $input, Context $context): void
    {
        do {
            $result = self::chunk(50);
        } while (! $result['finished']);

        $context->say(__('installer::installer.migrate.done', ['count' => $result['total']]));
    }
}
