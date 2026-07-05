<?php

return [
    'cache_ttl' => env('MONITORING_CACHE_TTL', 60),

    'velocity_window_minutes' => env('MONITORING_VELOCITY_WINDOW', 5),

    'anomaly' => [
        'count' => env('MONITORING_ANOMALY_COUNT', 5),
        'window_seconds' => env('MONITORING_ANOMALY_WINDOW', 60),
        'lookback_minutes' => env('MONITORING_ANOMALY_LOOKBACK', 60),
    ],

    'top_ips_limit' => env('MONITORING_TOP_IPS_LIMIT', 5),

    'critical_events' => [
        'ElectionPeriod' => ['CREATE', 'UPDATE', 'DELETE'],
        'User' => ['CREATE', 'DELETE'],
        'ElectionCategory' => ['DELETE'],
    ],
];
