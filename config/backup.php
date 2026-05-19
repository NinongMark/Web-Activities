<?php

return [
    'backup' => [
        'name' => env('APP_NAME', 'pageturner').'-backup',
        'source' => [
            'files' => [
                'include' => [
                    storage_path('app/public/covers'),
                    config_path(),
                ],
                'exclude' => [
                    storage_path('framework/cache'),
                ],
            ],
            'databases' => [
                env('DB_CONNECTION', 'mysql'),
            ],
        ],
        'destination' => [
            'disks' => [
                env('BACKUP_DISK', 'local'),
            ],
            'filename_prefix' => 'backup_',
        ],
        'monitoring' => [
            'enabled' => true,
        ],
        'cleanup' => [
            'retain' => [
                'daily' => env('BACKUP_RETAIN_DAILY', 7),
                'weekly' => env('BACKUP_RETAIN_WEEKLY', 4),
                'monthly' => env('BACKUP_RETAIN_MONTHLY', 12),
            ],
        ],
    ],
];
