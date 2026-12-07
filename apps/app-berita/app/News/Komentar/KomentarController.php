<?php

declare(strict_types=1);

namespace App\News\Komentar;

use App\Models\User;
use App\News\Artikel\Models\Article;
use App\News\Komentar\Models\Comment;
use App\News\Situs\Portal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Public comment form (spec 40 §7): honeypot, rate limit (route), plain text, one reply level. */
class KomentarController
{
    public function kirim(Request $request, int $artikel, Moderasi $moderasi): RedirectResponse
    {
        $a = Article::query()->find($artikel);
        abort_if($a === null || ! $a->tayang(), 404);
        $kembali = redirect()->to(Portal::artikelUrl($a).'#komentar');
        if (! $moderasi->terbuka($a)) {
            return $kembali->withErrors(['isi' => __('news::news.komentar.situs.ditutup')], 'komentar');
        }
        // Honeypot: people never fill the hidden "situs_web" field.
        if (trim((string) $request->input('situs_web', '')) !== '') {
            return $kembali->with('komentar_status', __('news::news.komentar.situs.ditahan'));
        }

        $t = fn (string $k) => __('news::news.komentar.situs.'.$k);
        $data = $request->validateWithBag('komentar', [
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'isi' => ['required', 'string', 'min:3', 'max:3000'],
            'parent_id' => ['nullable', 'integer', Rule::exists('news_comments', 'id')
                ->where('article_id', $a->id)->whereNull('parent_id')->where('status', Comment::TERBIT)],
        ], [], ['nama' => $t('nama'), 'email' => $t('email'), 'isi' => $t('isi'), 'parent_id' => $t('balas')]);

        $u = $request->user();
        $c = $moderasi->kirim($a, $data, $request->ip(), $request->userAgent(), $u instanceof User ? $u : null);

        return $kembali->with('komentar_status', $c->status === Comment::TERBIT ? $t('terbit') : $t('ditahan'));
    }
}
