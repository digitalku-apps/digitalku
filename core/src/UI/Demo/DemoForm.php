<?php

declare(strict_types=1);

namespace Digitalku\Core\UI\Demo;

use Digitalku\Core\UI\Form\DrawerForm;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Digitalku\Core\UI\Form\Section;
use Digitalku\Core\UI\Form\Tab;
use Digitalku\Core\UI\Form\Tabs;

/** Showcase on /admin/dev/ui (local only). Saves nothing. */
class DemoForm extends DrawerForm
{
    protected function drawerName(): string
    {
        return 'demo-form';
    }

    protected function drawerSize(): string
    {
        return 'lg';
    }

    protected function schema(): array
    {
        return [
            Tabs::make([
                Tab::make('Umum', [
                    Grid::make(2, [
                        Field::text('name')->label('Nama')->required(),
                        Field::email('email')->label('Email'),
                        Field::password('password')->label('Password')->requiredOnCreate(),
                        Field::select('type')->label('Jenis')->options(['student' => 'Mahasiswa', 'lecturer' => 'Dosen'])->required(),
                        Field::text('nidn')->label('NIDN')->visibleWhen('type', 'lecturer')->required(),
                        Field::multiselect('roles')->label('Peran')->options(['admin' => 'Admin', 'baak' => 'BAAK', 'kaprodi' => 'Kaprodi', 'keuangan' => 'Keuangan']),
                    ]),
                    Field::textarea('bio')->label('Bio')->translatable(),
                ]),
                Tab::make('Lainnya', [
                    Section::make('Tampilan', [
                        Grid::make(2, [
                            Field::color('color')->label('Warna')->default('#1677ff'),
                            Field::datetime('starts_at')->label('Mulai'),
                            Field::date('birthday')->label('Tanggal lahir'),
                            Field::time('time')->label('Jam'),
                        ]),
                        Field::toggle('active')->label('Aktif')->default(true),
                        Field::radio('size')->label('Ukuran')->options(['s' => 'Kecil', 'm' => 'Sedang', 'l' => 'Besar'])->default('m'),
                        Field::code('css')->label('CSS kustom')->language('css'),
                        Field::image('photo')->label('Foto')->disk('local', 'demo'),
                    ]),
                ]),
            ]),
        ];
    }

    protected function save(array $data): mixed
    {
        return null;
    }
}
