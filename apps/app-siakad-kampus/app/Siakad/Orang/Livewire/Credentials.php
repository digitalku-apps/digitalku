<?php

declare(strict_types=1);

namespace App\Siakad\Orang\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

/** Shows a generated username + first password once, in a drawer. */
class Credentials extends Component
{
    public ?string $name = null;

    public ?string $username = null;

    public ?string $password = null;

    #[On('siakad-credentials')]
    public function show(string $name, string $username, string $password): void
    {
        $this->name = $name;
        $this->username = $username;
        $this->password = $password;
        $this->dispatch('dk-drawer-open', name: 'siakad-credentials');
    }

    public function clear(): void
    {
        $this->reset();
    }

    public function render(): View
    {
        return view('siakad::livewire.credentials');
    }
}
