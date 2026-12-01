<?php

declare(strict_types=1);

namespace Digitalku\Core\Settings\Actions;

use Digitalku\Core\Settings\CardAction;
use Digitalku\Core\System\RemoteStorage;
use RuntimeException;

/** Settings → Storage → Remote disk: write, read and delete a test file. */
final class TestRemoteStorage implements CardAction
{
    public function __invoke(array $values): string
    {
        $error = RemoteStorage::test();
        if ($error !== null) {
            throw new RuntimeException(__('dk::storage.test_failed', ['error' => $error]));
        }

        return __('dk::storage.test_ok');
    }
}
