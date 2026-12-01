<?php

return [
    'banner' => 'The "Powered by Digitalku" credit is missing on :page. Restore it before :time; after that the page stops being served (license requirement).',
    'banner_blocked' => 'The "Powered by Digitalku" credit is missing on :page and the deadline passed: the page shows 503 until the credit is back.',
    'learn_more' => 'License & attribution',
    'health' => [
        'ok' => 'The credit is shown on every checked page.',
        'missing' => 'Credit missing on :page. Deadline: :time.',
        'blocked' => 'Credit missing on :page; the page shows 503.',
        'hint' => 'Put <x-dk::credit /> back in the layout or theme. It recovers automatically once the credit is shown again.',
    ],
    'notification' => [
        'title' => 'Attribution credit missing',
        'body' => 'The "Powered by Digitalku" credit was not found on :page.',
        'deadline' => 'Restore it before :time to keep the site running.',
    ],
    'blocked' => [
        'title' => 'Site temporarily stopped',
        'body' => 'The "Powered by Digitalku" credit required by this application\'s license has been removed or altered.',
        'fix' => 'The site administrator needs to restore the credit; the site will work normally again right away.',
    ],
    'notice' => [
        'title' => 'License & attribution',
        'license' => 'This application is free software under the GNU AGPL-3.0 with an additional attribution term (Section 7(b)).',
        'credit' => 'The "Powered by Digitalku" credit and its link must stay visible in the footer of every web page.',
        'consequence' => 'If the credit is removed, hidden or altered, the application shows a warning and, after :days days, stops serving that page until the credit is restored.',
        'accept' => 'I understand and agree to these license terms.',
    ],
];
