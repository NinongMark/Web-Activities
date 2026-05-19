<?php

return [
    'exclude' => [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'payment_card_number',
        'payment_expiration',
    ],
    'retention' => [
        'online_years' => 1,
        'archive_years' => 5,
    ],
    'archive_table' => 'audit_log_archives',
];
