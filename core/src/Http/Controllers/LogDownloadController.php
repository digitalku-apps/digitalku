<?php

declare(strict_types=1);

namespace Digitalku\Core\Http\Controllers;

use Digitalku\Core\Audit\Audit;
use Digitalku\Core\Logs\LogFiles;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class LogDownloadController
{
    public function __invoke(string $file): BinaryFileResponse
    {
        $path = LogFiles::default()->path($file);
        abort_if($path === null, 404);
        Audit::record('logs.downloaded', properties: ['file' => $file]);

        return response()->download($path, $file, ['Content-Type' => 'text/plain']);
    }
}
