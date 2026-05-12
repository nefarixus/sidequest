<?php

return [
    'optimizations' => [
        'route_caching' => env('ROUTE_CACHE', true),
        'config_caching' => env('CONFIG_CACHE', true),
        'view_caching' => env('VIEW_CACHE', true),
        'event_caching' => env('EVENT_CACHE', true),
    ],
    
    'caching' => [
        'enabled' => env('CACHE_ENABLED', true),
        'ttl' => env('CACHE_TTL', 3600), // 1 hour
    ],
    
    'database' => [
        'connection_pooling' => env('DB_CONNECTION_POOLING', true),
        'persistent_connections' => env('DB_PERSISTENT', false),
    ],
    
    'logging' => [
        'level' => env('LOG_LEVEL', 'error'),
        'channel' => env('LOG_CHANNEL', 'stderr'),
    ],
];