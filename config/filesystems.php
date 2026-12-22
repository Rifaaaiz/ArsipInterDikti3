<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application. Just store away!
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Here you may configure as many filesystem "disks" as you wish, and you
    | may even configure multiple disks of the same driver. Defaults have
    | been set up for each driver as an example of the required values.
    |
    | Supported Drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app'),
            'throw' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw' => false,
        ],

        /*
        | Disk dokumen arsip (file arsip, file pengajuan peminjaman, lampiran balasan).
        | ARSIP_STORAGE=local      -> folder storage/app/public (lokal / pengujian).
        | ARSIP_STORAGE=cloudinary -> Cloudinary privat (raw + authenticated), file lama
        |                             yang belum dimigrasi tetap dibaca dari disk "public".
        */
        'arsip' => env('ARSIP_STORAGE', 'local') === 'cloudinary'
            ? [
                'driver' => 'cloudinary_private',
                'prefix' => env('CLOUDINARY_PREFIX', 'simarsip'),
                'fallback_disk' => 'public',
                'timeout' => (int) env('CLOUDINARY_HTTP_TIMEOUT', 60),
                // true: upload gagal -> exception -> transaksi DB di-rollback (tidak ada record tanpa file).
                'throw' => true,
            ]
            : [
                'driver' => 'local',
                'root' => storage_path('app/public'),
                'visibility' => 'private',
                'throw' => false,
            ],

        // Disk bawaan paket cloudinary-labs (delivery type "upload" = URL publik).
        // JANGAN dipakai untuk dokumen arsip internal; gunakan disk "arsip".
        'cloudinary' => [
            'driver' => 'cloudinary',
            'key' => env('CLOUDINARY_KEY'),
            'secret' => env('CLOUDINARY_SECRET'),
            'cloud' => env('CLOUDINARY_CLOUD_NAME'),
            'url' => env('CLOUDINARY_URL'),
            'secure' => true,
            'prefix' => env('CLOUDINARY_PREFIX', 'simarsip'),
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
