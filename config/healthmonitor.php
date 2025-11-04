<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Health Monitor Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains the configuration for the Health Monitor module.
    | You can customize various aspects of health monitoring and notifications.
    |
    */

    'enabled' => env('HEALTH_MONITOR_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Error Monitoring Configuration
    |--------------------------------------------------------------------------
    |
    | Configure which HTTP errors to monitor and alert on.
    |
    */
    'error_monitoring' => [
        'enabled' => env('HEALTH_MONITOR_ERROR_MONITORING_ENABLED', true),
        'monitor_codes' => [
            404, // Not Found
            500, // Internal Server Error
            419, // CSRF Token Mismatch
            403, // Forbidden
            401, // Unauthorized
            429, // Too Many Requests
        ],
        'exclude_paths' => [
            '/admin/health-monitor', // Don't monitor the health monitor itself
            '/api/health-monitor',   // Don't monitor health monitor API
        ],
        'cooldown_minutes' => 5, // Don't send duplicate alerts for same error within 5 minutes
    ],

    /*
    |--------------------------------------------------------------------------
    | Health Checks Configuration
    |--------------------------------------------------------------------------
    |
    | Configure which health checks to run and their intervals.
    |
    */
    'checks' => [
        'database' => [
            'enabled' => true,
            'interval' => 60, // seconds
            'timeout' => 10, // seconds
        ],
        'cache' => [
            'enabled' => true,
            'interval' => 60,
            'timeout' => 5,
        ],
        'queue' => [
            'enabled' => true,
            'interval' => 120,
            'timeout' => 10,
        ],
        'storage' => [
            'enabled' => true,
            'interval' => 300, // 5 minutes
            'timeout' => 5,
        ],
        'memory' => [
            'enabled' => true,
            'interval' => 60,
            'timeout' => 2,
        ],
        'disk_space' => [
            'enabled' => true,
            'interval' => 300,
            'timeout' => 5,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Notification Channels
    |--------------------------------------------------------------------------
    |
    | Configure notification channels for health alerts.
    |
    */
    'notifications' => [
        'telegram' => [
            'enabled' => env('HEALTH_MONITOR_TELEGRAM_ENABLED', false),
            'bot_token' => env('HEALTH_MONITOR_TELEGRAM_BOT_TOKEN'),
            'chat_id' => env('HEALTH_MONITOR_TELEGRAM_CHAT_ID', '8454710487'),
            'parse_mode' => 'HTML',
        ],
        'discord' => [
            'enabled' => env('HEALTH_MONITOR_DISCORD_ENABLED', false),
            'webhook_url' => env('HEALTH_MONITOR_DISCORD_WEBHOOK_URL'),
            'username' => env('HEALTH_MONITOR_DISCORD_USERNAME', 'Health Monitor'),
            'avatar_url' => env('HEALTH_MONITOR_DISCORD_AVATAR_URL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Alert Thresholds
    |--------------------------------------------------------------------------
    |
    | Configure thresholds for different alert levels.
    |
    */
    'thresholds' => [
        'memory_usage' => [
            'warning' => 80, // percentage
            'critical' => 90,
        ],
        'disk_usage' => [
            'warning' => 85, // percentage
            'critical' => 95,
        ],
        'response_time' => [
            'warning' => 2000, // milliseconds
            'critical' => 5000,
        ],
        'error_rate' => [
            'warning' => 5, // percentage
            'critical' => 10,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Data Retention
    |--------------------------------------------------------------------------
    |
    | Configure how long to keep health data.
    |
    */
    'retention' => [
        'health_checks' => 30, // days
        'health_alerts' => 90, // days
        'health_metrics' => 7, // days
    ],

    /*
    |--------------------------------------------------------------------------
    | Monitoring Intervals
    |--------------------------------------------------------------------------
    |
    | Configure how often to run health checks.
    |
    */
    'intervals' => [
        'basic_checks' => 60, // seconds
        'detailed_checks' => 300, // seconds
        'metrics_collection' => 30, // seconds
    ],

    /*
    |--------------------------------------------------------------------------
    | Alert Cooldown
    |--------------------------------------------------------------------------
    |
    | Prevent spam by setting cooldown periods for alerts.
    |
    */
    'cooldown' => [
        'warning' => 300, // 5 minutes
        'critical' => 60, // 1 minute
        'emergency' => 0, // no cooldown
    ],
];
