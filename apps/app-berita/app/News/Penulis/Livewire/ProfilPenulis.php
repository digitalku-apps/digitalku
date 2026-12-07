<?php

declare(strict_types=1);

namespace App\News\Penulis\Livewire;

use App\Models\User;
use App\News\Penulis\Models\Author;
use App\News\Penulis\Profil;
use Digitalku\Core\UI\Form\Form;

/** The signed-in writer's own public author profile, on the core profile page (spec 40 §6). */
class ProfilPenulis extends Form
{
    public function mount(string|int|null $id = null): void
    {
        abort_unless($this->user()->can('news.profil.update'), 403);
        parent::mount($this->user()->newsAuthor?->getKey());
        if ($this->recordId === null) {
            $this->data['nama'] = $this->user()->name;
        }
    }

    protected function title(): ?string
    {
        return __('news::news.penulis.profil_saya');
    }

    protected function schema(): array
    {
        return Profil::fields();
    }

    protected function load(string|int $id): array
    {
        return Profil::values($this->author());
    }

    protected function save(array $data): mixed
    {
        abort_unless($this->user()->can('news.profil.update'), 403);
        $author = $this->author();
        Profil::fill($author, $data);
        $author->save();
        $this->recordId = $author->getKey();

        return $author;
    }

    private function author(): Author
    {
        return $this->user()->newsAuthor ?? new Author(['user_id' => $this->user()->getKey(), 'nama' => $this->user()->name]);
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
