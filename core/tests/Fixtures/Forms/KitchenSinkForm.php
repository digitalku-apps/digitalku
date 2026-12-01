<?php

namespace Digitalku\Core\Tests\Fixtures\Forms;

use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Form;
use Digitalku\Core\UI\Form\Section;
use Digitalku\Core\UI\Form\Tab;
use Digitalku\Core\UI\Form\Tabs;

class KitchenSinkForm extends Form
{
    /** @var array<string, mixed>|null */
    public static ?array $saved = null;

    protected function schema(): array
    {
        return [
            Tabs::make([
                Tab::make('Umum', [
                    Field::text('title')->translatable()->required(),
                    Field::select('type')->options(['news' => 'Berita', 'event' => 'Agenda'])->required(),
                    Field::datetime('starts_at')->visibleWhen('type', 'event')->required(),
                ]),
                Tab::make('Lain', [
                    Section::make('Tampilan', [
                        Field::color('color')->default('#1677ff'),
                        Field::multiselect('tags')->options(['a' => 'Alpha', 'b' => 'Beta'])->searchable(),
                        Field::code('css')->language('css'),
                        Field::image('cover'),
                    ]),
                ]),
            ]),
        ];
    }

    protected function save(array $data): mixed
    {
        return static::$saved = $data;
    }
}
