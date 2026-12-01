<?php

namespace Digitalku\Core\Tests\Fixtures\Forms;

use Digitalku\Core\Tests\Fixtures\User;
use Digitalku\Core\UI\Form\DrawerForm;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;

class UserForm extends DrawerForm
{
    protected function schema(): array
    {
        return [
            Grid::make(2, [
                Field::text('name')->required(),
                Field::text('username')->required()->unique('users'),
                Field::email('email'),
                Field::password('password')->requiredOnCreate(),
            ]),
            Field::toggle('is_active')->default(true),
        ];
    }

    protected function load(string|int $id): array
    {
        return User::findOrFail($id)->only(['name', 'username', 'email', 'is_active']);
    }

    protected function save(array $data): mixed
    {
        return $this->isCreating()
            ? User::create($data)
            : tap(User::findOrFail($this->recordId))->update($data);
    }
}
