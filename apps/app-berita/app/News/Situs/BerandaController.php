<?php

declare(strict_types=1);

namespace App\News\Situs;

use App\News\Artikel\Models\Article;
use App\News\Taksonomi\Models\Category;
use App\News\Taksonomi\Models\Topic;
use Illuminate\Contracts\View\View;

/** Home page: headlines, latest, sections, popular, editor's picks, topics (spec 40 §11). */
class BerandaController
{
    public function index(Portal $portal): View
    {
        $headline = $portal->tayang()->where('headline', true)->latest('diterbitkan_at')->limit(5)->get();
        $terbaru = $portal->tayang()->whereNotIn('id', $headline->pluck('id'))->latest('diterbitkan_at')->limit(12)->get();

        $blok = Category::query()->aktif()->whereNull('parent_id')->where('tampil_menu', true)->orderBy('urutan')->limit(6)->get()
            ->map(fn (Category $c) => [
                'rubrik' => $portal->rubrikData($c),
                'artikel' => $portal->kartuList($portal->tayang()->where(fn ($q) => $q->whereIn('category_id', Portal::rubrikDanAnak($c))
                    ->orWhereHas('categories', fn ($k) => $k->whereIn('news_categories.id', Portal::rubrikDanAnak($c))))
                    ->latest('diterbitkan_at')->limit(4)->get()),
            ])->filter(fn (array $b) => $b['artikel'] !== [])->values()->all();

        return view('theme::pages.home', [
            'headline' => $portal->kartuList($headline),
            'terbaru' => $portal->kartuList($terbaru),
            'populer' => $portal->kartuList($portal->populer()),
            'pilihan' => $portal->kartuList($portal->tayang()->where('pilihan', true)->latest('diterbitkan_at')->limit(4)->get()),
            'blok' => $blok,
            'topik' => Topic::query()->aktif()->orderBy('urutan')->orderByDesc('id')->limit(4)->get()->map(fn (Topic $t) => $portal->topikData($t))->all(),
            'kosong' => ! Article::query()->tayang()->exists(),
        ]);
    }
}
