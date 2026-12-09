<?php

return [

    'connections' => [

        // Same as the framework's sqlite connection, with settings for concurrent
        // writes: WAL lets reads run during a write, the busy timeout makes a
        // writer wait for the lock instead of failing, and IMMEDIATE takes the
        // write lock when the transaction starts, so two games ending at the
        // same time queue up instead of failing with "database is locked".
        'sqlite' => [
            'driver' => 'sqlite',
            'url' => env('DB_URL'),
            'database' => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix' => '',
            'prefix_indexes' => null,
            'mask_bindings_in_exception_messages' => env('DB_MASK_BINDINGS', false),
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
            'busy_timeout' => (int) env('DB_BUSY_TIMEOUT', 5000),
            'journal_mode' => env('DB_JOURNAL_MODE', 'wal'),
            'synchronous' => env('DB_SYNCHRONOUS', 'normal'),
            'transaction_mode' => env('DB_TRANSACTION_MODE', 'IMMEDIATE'),
            'pragmas' => [],
        ],

    ],

];
