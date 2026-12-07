<?php

return [
    'permissions' => [
        'group' => 'News',
        'settings' => 'News settings',
    ],
    'roles' => [
        'pemimpin-redaksi' => 'Editor in chief',
        'editor' => 'Editor',
        'penulis' => 'Writer',
        'kontributor' => 'Contributor',
        'iklan' => 'Ad manager',
    ],
    'menu' => [
        'group_berita' => 'News',
        'group_situs' => 'Site',
        'group_laporan' => 'News reports',
    ],
    'settings' => [
        'label' => 'News',
        'media' => [
            'label' => 'Publication',
            'description' => 'Publication identity shown on the site and read by search engines. The name, address and newsroom contacts are set in General → Identity.',
            'tagline' => 'Tagline',
            'nama_google_news' => 'Name in Google News',
            'nama_google_news_help' => 'Publication name in the Google News sitemap. Leave empty to use the site name.',
        ],
        'redaksi' => [
            'label' => 'Newsroom',
            'description' => 'Editorial workflow rules and article list display.',
            'terbit_sendiri' => 'Writers may publish on their own',
            'terbit_sendiri_help' => 'When off, writers\' articles must be approved by an editor before they go live.',
            'format_url' => 'Article URL format',
            'format_url_help' => 'Changing the format does not break old links: old addresses redirect to the new ones.',
            'per_halaman' => 'Articles per page',
            'batas_revisi' => 'Revision limit per article',
            'batas_revisi_help' => 'The oldest revisions are deleted once the count exceeds this limit.',
        ],
    ],
    'situs' => [
        'welcome' => 'The news portal is being prepared.',
        'masuk_redaksi' => 'Newsroom sign in',
    ],
];
