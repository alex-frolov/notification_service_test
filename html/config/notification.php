<?php

return [
    // Default priorities
    'default_priority' => env('NOTIFICATION_DEFAULT_PRIORITY', 2), // 0-10, 2 is default for marketing
    'transactional_priority' => env('NOTIFICATION_TRANSACTIONAL_PRIORITY', 10),

    // Deduplication TTL in seconds (default 24 hours)
    'deduplication_ttl' => env('NOTIFICATION_DEDUP_TTL', 86400),

    // Rate limiting: max API requests per minute
    'rate_limit_max_attempts' => env('NOTIFICATION_RATE_LIMIT_MAX', 100),
    'rate_limit_decay_minutes' => env('NOTIFICATION_RATE_LIMIT_DECAY', 1),

    // Batch limits (could be used for future validation)
    'batch_limit' => env('NOTIFICATION_BATCH_LIMIT', 1000),
];
