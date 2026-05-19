<?php

return [
    'imports' => [
        'heading_row' => 1,
        'chunk_size' => 1000,
        'batch_size' => 1000,
        'temp_path' => storage_path('framework/cache/excel'),
    ],
    'exports' => [
        'chunk_size' => 1000,
        'batch_size' => 1000,
    ],
    'extension_detector' => [
        'xlsx' => 'Xlsx',
        'csv' => 'Csv',
        'pdf' => 'Pdf',
    ],
];
