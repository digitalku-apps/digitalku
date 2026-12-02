<?php

declare(strict_types=1);

namespace Digitalku\Modules\Feeder;

use Digitalku\Core\Audit\Audit;
use Digitalku\Modules\Feeder\Contracts\FeederEntity;
use Digitalku\Modules\Feeder\Jobs\SyncEntity;
use Digitalku\Modules\Feeder\Models\Log;
use Digitalku\Modules\Feeder\Models\MapRecord;
use Digitalku\Modules\Feeder\Models\Run;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Staged sync: a run lists entities in dependency order; each stage is one
 * queued job (SyncEntity) that pushes every changed record of one entity and
 * then queues the next stage. Every row gets a log line (ok / error / skip / dry).
 */
class Sync
{
    public function __construct(private FeederClient $client) {}

    /** @return array<string, FeederEntity> registered entities by key, in processing order */
    public function entities(): array
    {
        $list = [];
        /** @var iterable<FeederEntity> $tagged */
        $tagged = app()->tagged(FeederEntity::TAG);
        foreach ($tagged as $entity) {
            $list[$entity->key()] = $entity;
        }
        uasort($list, fn (FeederEntity $a, FeederEntity $b) => $a->order() <=> $b->order());

        return $list;
    }

    /** @param  list<string>  $keys */
    public function start(array $keys, bool $dryRun, ?Model $user): Run
    {
        $known = $this->entities();
        $keys = array_values(array_filter(array_keys($known), fn ($k) => in_array($k, $keys, true)));
        if ($keys === []) {
            throw new MappingException(__('feeder::feeder.err.no_entities'));
        }
        if (! $dryRun && ! $this->client->configured()) {
            throw new FeederException(__('feeder::feeder.err.not_configured'), connection: true);
        }

        $run = Run::query()->create(['entities' => $keys, 'dry_run' => $dryRun, 'user_id' => $user?->getKey()]);
        Audit::record('feeder.run_started', log: 'feeder', subject: $run, properties: ['entities' => $keys, 'dry_run' => $dryRun]);
        SyncEntity::dispatch($run->id, 0);

        return $run;
    }

    /** Process stage $index of a run (called by the queued job). */
    public function stage(Run $run, int $index): void
    {
        $key = $run->entities[$index] ?? null;
        if ($key === null || $run->finished()) {
            return;
        }
        $entity = $this->entities()[$key] ?? null;
        $run->forceFill(['status' => Run::BERJALAN, 'current' => $key, 'started_at' => $run->started_at ?? now()])->save();

        if ($entity !== null) {
            try {
                $this->process($run, $entity);
            } catch (FeederException $e) {
                // Connection / credential problem: no point in going on.
                $run->forceFill(['status' => Run::GAGAL, 'message' => $e->getMessage(), 'finished_at' => now()])->save();

                return;
            }
        }

        if (isset($run->entities[$index + 1])) {
            SyncEntity::dispatch($run->id, $index + 1);
        } else {
            $run->forceFill(['status' => Run::SELESAI, 'current' => null, 'finished_at' => now()])->save();
            Audit::record('feeder.run_finished', log: 'feeder', subject: $run, properties: ['ok' => $run->ok, 'error' => $run->error, 'skipped' => $run->skipped]);
        }
    }

    private function process(Run $run, FeederEntity $entity): void
    {
        $context = new FeederContext($this->client, $run->dry_run);

        foreach ($entity->records() as $record) {
            $map = MapRecord::query()->firstOrNew(['entity' => $entity->key(), 'local_id' => $record->id]);
            if ($map->exists && $map->status === 'ok' && $map->hash === $record->hash) {
                $this->log($run, $entity, $record, 'skip', null);
                $run->increment('skipped');

                continue;
            }

            $context->begin($map->ids ?? []);
            try {
                $entity->push($record, $context);
            } catch (MappingException $e) {
                $this->fail($run, $entity, $record, $map, $e->getMessage());

                continue;
            } catch (FeederException $e) {
                if ($e->connection) {
                    $this->log($run, $entity, $record, 'error', $e->getMessage());
                    $run->increment('error');
                    throw $e;
                }
                $this->fail($run, $entity, $record, $map, $e->getMessage());

                continue;
            } catch (Throwable $e) {
                report($e);
                $this->fail($run, $entity, $record, $map, __('feeder::feeder.err.unexpected'));

                continue;
            }

            if ($run->dry_run) {
                $this->log($run, $entity, $record, 'dry', implode(', ', $context->planned()) ?: null);
            } else {
                $map->fill(['ids' => $context->ids(), 'hash' => $record->hash, 'status' => 'ok', 'message' => null, 'synced_at' => now()])->save();
                $this->log($run, $entity, $record, 'ok', null);
            }
            $run->increment('ok');
        }
    }

    private function fail(Run $run, FeederEntity $entity, FeederRecord $record, MapRecord $map, string $message): void
    {
        if (! $run->dry_run) {
            $map->fill(['status' => 'error', 'message' => $message])->save();
        }
        $this->log($run, $entity, $record, 'error', $message);
        $run->increment('error');
    }

    private function log(Run $run, FeederEntity $entity, FeederRecord $record, string $status, ?string $message): void
    {
        Log::query()->create(['run_id' => $run->id, 'entity' => $entity->key(), 'local_id' => $record->id,
            'label' => mb_substr($record->label, 0, 191), 'status' => $status, 'message' => $message]);
    }
}
