<?php

declare(strict_types=1);

namespace Digitalku\Core\Http\Controllers;

use Digitalku\Core\UI\Commands\Command;
use Digitalku\Core\UI\Commands\CommandRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommandPaletteController
{
    public function __invoke(Request $request, CommandRegistry $commands): JsonResponse
    {
        $query = mb_substr((string) $request->query('q', ''), 0, 100);

        return response()->json([
            'results' => array_map(fn (Command $c) => $c->toArray(), $commands->search($query, $request->user())),
        ]);
    }
}
