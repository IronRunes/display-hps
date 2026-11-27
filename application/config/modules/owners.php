<?php

use Loom73\Weave\Models\Clocks;
use Loom73\Weave\Models\Notice;
use Loom73\Weave\Models\Rooms;

return [

    'room' => [
        'label' => 'Sala',
        'model' => Rooms::class,
        'primary_key' => 'idroom',
    ],
    'notice' => [
        'label' => 'Avviso generale',
        'model' => Notice::class,
        'primary_key' => 'idnotice',
    ],
    'clock' => [
        'label' => 'Orologio',
        'model' => Clocks::class,
        'primary_key' => 'idclock',
    ],

    'gallery' => [
        'label' => 'Gallery',
        'model' => \Loom73\Weave\Models\Gallery::class,
        'primary_key' => 'idgallery',

        'assets' => [
            'originals' => [
                'label' => 'Originali',
                'multiple' => true,
                'replace_existing' => false,
                'allowed_asset_types' => ['gallery_original'],
                'default_asset_type' => 'gallery_original',
                'default_visibility' => 'private',
                'allowed_visibility' => ['private'],
            ],

            'display' => [
                'label' => 'Immagini per il pannello',
                'multiple' => true,
                'replace_existing' => false,
                'allowed_asset_types' => ['gallery_display'],
                'default_asset_type' => 'gallery_display',
                'default_visibility' => 'public',
                'allowed_visibility' => ['public'],
            ],
        ],
    ],

];