<?php

namespace Digitalku\Modules\Feeder\Tests\Fixtures;

use Digitalku\Modules\Feeder\Contracts\FeederEntity;
use Digitalku\Modules\Feeder\FeederContext;
use Digitalku\Modules\Feeder\FeederRecord;
use Digitalku\Modules\Feeder\MappingException;

/** Test entity: rows with a name; an empty name is a mapping error. */
class FakeEntity implements FeederEntity
{
    /** @var array<string, string> id → name */
    public static array $rows = [];

    public function key(): string
    {
        return 'fake';
    }

    public function label(): string
    {
        return 'Fake';
    }

    public function order(): int
    {
        return 10;
    }

    public function records(): iterable
    {
        foreach (self::$rows as $id => $name) {
            yield new FeederRecord((string) $id, 'Row '.$id, FeederRecord::hash([$name]), $name);
        }
    }

    public function push(FeederRecord $record, FeederContext $context): void
    {
        if ($record->model === '') {
            throw new MappingException('name is required');
        }
        $data = $context->id('id_fake') === null
            ? $context->insert('InsertFake', ['nama' => $record->model])
            : $context->update('UpdateFake', ['id_fake' => $context->id('id_fake')], ['nama' => $record->model]);
        $context->keep('id_fake', (string) ($data['id_fake'] ?? $context->id('id_fake') ?? 'dry'));
    }
}
