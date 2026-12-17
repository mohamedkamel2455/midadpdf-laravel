<?php

return [

    'node_binary' => env('MIDADPDF_NODE_BINARY', 'node'),

    'chrome_path' => env('MIDADPDF_CHROME_PATH'),

    'engine_path' => env(
        'MIDADPDF_ENGINE_PATH',
        base_path('node_modules/@midadpdf/core/dist/cli.js')
    ),

    'timeout' => 180,

    'defaults' => [

        'format' => 'A4',

        'landscape' => false,

        'printBackground' => true,

        'preferCSSPageSize' => true,

        'timeout' => 30000,

    ],

];
