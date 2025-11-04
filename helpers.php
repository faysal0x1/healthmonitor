<?php

if (! function_exists('health_monitor')) {
    /**
     * Get the HealthMonitor service instance.
     */
    function health_monitor(): \App\Modules\HealthMonitor\Services\HealthMonitorService
    {
        return app(\App\Modules\HealthMonitor\Services\HealthMonitorService::class);
    }
}

if (! function_exists('health_check')) {
    /**
     * Perform a quick health check.
     */
    function health_check(string $check = 'basic'): array
    {
        return health_monitor()->performCheck($check);
    }
}

if (! function_exists('send_health_alert')) {
    /**
     * Send a health alert to configured channels.
     */
    function send_health_alert(string $message, string $level = 'info', array $data = []): void
    {
        health_monitor()->sendAlert($message, $level, $data);
    }
}
