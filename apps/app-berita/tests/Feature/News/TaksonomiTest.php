<?php

use App\News\Penulis\Livewire\PenulisForm;
use App\News\Penulis\Livewire\ProfilPenulis;
use App\News\Penulis\Models\Author;
use App\News\Taksonomi\Livewire\RubrikForm;
use App\News\Taksonomi\Livewire\RubrikTable;
use App\News\Taksonomi\Livewire\TagForm;
use App\News\Taksonomi\Livewire\TopikForm;
use App\News\Taksonomi\Models\Category;
use App\News\Taksonomi\Models\Tag;
use App\News\Taksonomi\Models\Topic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('shows the taxonomy pages to the right roles', function () {
    $this->actingAs(newsUser('pemimpin-redaksi'));
    foreach (['rubrik', 'tag', 'topik', 'penulis'] as $page) {
        $this->get('/admin/news/'.$page)->assertOk()->assertSee('data-news-create', false)->assertSee(helpMark($page.'.help.table'), false);
    }

    $this->actingAs(newsUser('penulis'));
    $this->get('/admin/news/rubrik')->assertOk()->assertDontSee('data-news-create', false);
    $this->get('/admin/news/penulis')->assertForbidden();

    $this->actingAs(newsUser('iklan'));
    $this->get('/admin/news/rubrik')->assertForbidden();
});

it('creates sections two levels deep with automatic slugs', function () {
    $this->actingAs(newsUser('pemimpin-redaksi'));

    Livewire::test(RubrikForm::class)->set('data.nama', 'Ekonomi Bisnis')->set('data.warna', '#0055aa')->call('submit')->assertHasNoErrors();
    $ekonomi = Category::query()->sole();
    expect($ekonomi->slug)->toBe('ekonomi-bisnis')->and($ekonomi->tampil_menu)->toBeTrue();

    Livewire::test(RubrikForm::class)->set('data.nama', 'Pasar Modal')->set('data.parent_id', $ekonomi->id)->call('submit')->assertHasNoErrors();
    $pasar = Category::query()->where('slug', 'pasar-modal')->sole();
    expect($pasar->path())->toBe('Ekonomi Bisnis › Pasar Modal');

    // A third level, or making a parent with children a child, is refused.
    Livewire::test(RubrikForm::class)->set('data.nama', 'Saham')->set('data.parent_id', $pasar->id)->call('submit')->assertHasErrors('data.parent_id');
    $olahraga = Category::query()->create(['nama' => 'Olahraga', 'slug' => 'olahraga']);
    Livewire::test(RubrikForm::class)->call('open', ['id' => $ekonomi->id])->set('data.parent_id', $olahraga->id)->call('submit')->assertHasErrors('data.parent_id');
    expect(Category::parentOptions($ekonomi->id))->not->toHaveKey($pasar->id);

    // A section with sub-sections cannot be deleted.
    Livewire::test(RubrikTable::class)->call('runAction', 'delete', $ekonomi->id);
    expect(Category::query()->whereKey($ekonomi->id)->exists())->toBeTrue();
});

it('lets editors manage tags and topics but not sections', function () {
    $this->actingAs(newsUser('editor'));

    Livewire::test(TagForm::class)->set('data.nama', 'Pemilu 2029')->call('submit')->assertHasNoErrors();
    expect(Tag::query()->sole()->slug)->toBe('pemilu-2029');
    Livewire::test(TagForm::class)->set('data.nama', 'Pemilu 2029')->call('submit')->assertHasErrors('data.nama');

    Livewire::test(TopikForm::class)->set('data.judul', 'Banjir Jakarta')->call('submit')->assertHasNoErrors();
    expect(Topic::query()->sole()->slug)->toBe('banjir-jakarta');

    Livewire::test(RubrikForm::class)->set('data.nama', 'Nasional')->call('submit')->assertForbidden();
});

it('links author profiles to admin accounts and lets writers edit their own', function () {
    $penulis = newsUser('penulis', ['name' => 'Rina Kartika']);

    $this->actingAs(newsUser('pemimpin-redaksi'));
    Livewire::test(PenulisForm::class)->set('data.user_id', $penulis->id)->set('data.nama', 'Rina K.')->set('data.jabatan', 'Reporter')
        ->set('data.sosial_x', 'https://x.com/rina')->call('submit')->assertHasNoErrors();
    $author = Author::query()->sole();
    expect($author->slug)->toBe('rina-k')->and($author->sosial)->toBe(['x' => 'https://x.com/rina']);
    Livewire::test(PenulisForm::class)->set('data.user_id', $penulis->id)->set('data.nama', 'Lagi')->call('submit')->assertHasErrors('data.user_id');

    $this->actingAs($penulis);
    $this->get('/admin/profile')->assertOk()->assertSee(helpMark('penulis.help.profil'), false);
    Livewire::test(ProfilPenulis::class)->assertSet('data.nama', 'Rina K.')->set('data.bio', 'Meliput politik.')
        ->set('data.sosial_x', '')->call('submit')->assertHasNoErrors();
    expect($author->fresh())->bio->toBe('Meliput politik.')->sosial->toBeNull()->jabatan->toBe('Reporter');

    // A new writer gets a profile on first save, named after the account.
    $baru = newsUser('kontributor', ['name' => 'Budi']);
    $this->actingAs($baru);
    Livewire::test(ProfilPenulis::class)->assertSet('data.nama', 'Budi')->call('submit')->assertHasNoErrors();
    expect($baru->fresh()->newsAuthor?->slug)->toBe('budi');

    $this->actingAs(newsUser('iklan'));
    $this->get('/admin/profile')->assertOk()->assertDontSee(helpMark('penulis.help.profil'), false);
});
