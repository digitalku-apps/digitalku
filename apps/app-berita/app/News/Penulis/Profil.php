<?php

declare(strict_types=1);

namespace App\News\Penulis;

use App\News\Penulis\Models\Author;
use App\News\Support\Media;
use App\News\Support\Slug;
use Digitalku\Core\UI\Form\Field;

/** Shared fields and saving of author profiles (admin drawer and own profile page). */
final class Profil
{
    /**
     * Public profile fields (without account and newsroom-only fields).
     *
     * @return list<Field>
     */
    public static function fields(): array
    {
        $t = fn (string $k) => __('news::news.penulis.'.$k);
        $fields = [
            Field::text('nama')->label($t('nama'))->help($t('nama_help'))->required()->rules(['max:100']),
            Field::image('foto')->label($t('foto'))->disk(Author::DISK, 'berita/penulis')->maxSize(1024)->mediaPicker(),
            Field::textarea('bio')->label($t('bio'))->rows(4)->rules(['max:1000']),
        ];
        foreach (Author::SOSIAL as $s) {
            $fields[] = Field::url('sosial_'.$s)->label($t('sosial.'.$s))->rules(['nullable', 'url:http,https', 'max:255']);
        }

        return $fields;
    }

    /**
     * Form values of a profile, social links flattened to sosial_* fields.
     *
     * @return array<string, mixed>
     */
    public static function values(Author $author): array
    {
        $values = $author->attributesToArray();
        unset($values['sosial']);
        foreach (Author::SOSIAL as $s) {
            $values['sosial_'.$s] = $author->sosial[$s] ?? null;
        }

        return $values;
    }

    /** @param  array<string, mixed>  $data */
    public static function fill(Author $author, array $data): void
    {
        $sosial = [];
        foreach (Author::SOSIAL as $s) {
            $url = trim((string) ($data['sosial_'.$s] ?? ''));
            if ($url !== '') {
                $sosial[$s] = $url;
            }
            unset($data['sosial_'.$s]);
        }
        $data['sosial'] = $sosial ?: null;
        if (trim((string) ($data['slug'] ?? $author->slug ?? '')) === '') {
            $data['slug'] = Slug::unique(Author::class, (string) ($data['nama'] ?? ''), $author->getKey(), 'penulis');
        }
        if (array_key_exists('foto', $data) && $author->getOriginal('foto') !== $data['foto']) {
            Media::delete($author->getOriginal('foto'), Author::DISK);
        }
        $author->fill($data);
    }
}
