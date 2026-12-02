<?php

declare(strict_types=1);

namespace Digitalku\Core;

final class Digitalku
{
    public const string NAME = 'Digitalku';

    public const string URL = 'https://www.digitalku.com';

    public const string GITHUB_ORG = 'digitalku-apps';

    public static function version(): string
    {
        static $version;

        if ($version === null) {
            $manifest = json_decode(
                (string) file_get_contents(dirname(__DIR__).'/module.json'),
                true,
                flags: JSON_THROW_ON_ERROR,
            );

            $version = (string) ($manifest['version'] ?? '0.0.0');
        }

        return $version;
    }
}
