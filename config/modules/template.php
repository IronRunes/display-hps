<?php

return [
    'view_only' => [
        'controllers' => ['ajax', 'api'],
        'methods' => ['export', 'download', 'access', 'save'],
        'routes' => [],
    ],

    'standalone' => [
        'controllers' => [],
        'routes' => [],
    ],
];