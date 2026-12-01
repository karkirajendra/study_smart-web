<?php

declare(strict_types=1);

return [
    'paths' => [
        resource_path('views'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Compiled View Path
    |--------------------------------------------------------------------------
    |
    | Releases share storage, so storage/framework/views must not be cleared
    | while the previous release is still serving traffic. Keep compiled Blade
    | files inside each release instead.
    |
    */
    'compiled' => base_path('bootstrap/cache/views'),
];
