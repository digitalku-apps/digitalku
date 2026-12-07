<?php

declare(strict_types=1);

namespace App\News\Statistik;

use App\News\Artikel\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Light beacon sent by the article page after load (spec 40 §9); never blocks page caching. */
class BacaController
{
    public function __invoke(Request $request, int $artikel, Pembaca $pembaca): Response
    {
        $a = Article::query()->find($artikel);
        if ($a !== null) {
            $pembaca->catat($a, $request->ip(), $request->userAgent());
        }

        return response()->noContent();
    }
}
