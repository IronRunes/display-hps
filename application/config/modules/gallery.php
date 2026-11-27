<?php

return [
    'images' => [
        'max_pixels' => 25_000_000,
        'srgb_profile' => env('GALLERY_SRGB_PROFILE', ''),
        'display' => [
            'max_width' => 1080,
            'max_height' => 1760,
            'format' => 'webp',
            'quality' => 92,
            'lossless' => false,
            'allow_upscale' => false,
        ],
    ],
];