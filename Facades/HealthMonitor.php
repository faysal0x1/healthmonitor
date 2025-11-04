<?php

namespace App\Modules\HealthMonitor\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static array performCheck(string $checkType = 'basic')
 * @method static void sendAlert(string $message, string $level = 'info', array $data = [])
 * @method static array getHealthOverview()
 * @method static array getRecentMetrics(int $minutes = 60)
 * @method static array getHealthHistory(string $checkName = null, int $hours = 24)
 * @method static array getAlertHistory(int $days = 7)
 * @method static array testNotifications()
 * @method static void cleanup()
 * @method static array getStatus()
 */
class HealthMonitor extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return 'healthmonitor';
    }
}
