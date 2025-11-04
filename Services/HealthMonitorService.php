<?php

namespace App\Modules\HealthMonitor\Services;

use App\Modules\HealthMonitor\Models\HealthAlert;
use App\Modules\HealthMonitor\Models\HealthCheck;
use App\Modules\HealthMonitor\Models\HealthMetric;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class HealthMonitorService
{
    private HealthCheckService $healthCheckService;
    private TelegramNotificationService $telegramService;
    private DiscordNotificationService $discordService;

    public function __construct(
        HealthCheckService $healthCheckService,
        TelegramNotificationService $telegramService,
        DiscordNotificationService $discordService
    ) {
        $this->healthCheckService = $healthCheckService;
        $this->telegramService = $telegramService;
        $this->discordService = $discordService;
    }

    /**
     * Perform a health check
     */
    public function performCheck(string $checkType = 'basic'): array
    {
        if ($checkType === 'detailed') {
            return $this->healthCheckService->performDetailedCheck();
        }

        return $this->healthCheckService->performBasicCheck();
    }

    /**
     * Send a health alert
     */
    public function sendAlert(string $message, string $level = 'info', array $data = []): void
    {
        $title = $this->getAlertTitle($level);

        // Check cooldown
        if ($this->isInCooldown($level)) {
            Log::info('Alert skipped due to cooldown', ['level' => $level]);
            return;
        }

        // Create alert record
        $alert = HealthAlert::create([
            'alert_type' => 'health_monitor',
            'level' => $level,
            'title' => $title,
            'message' => $message,
            'data' => $data,
            'status' => 'pending',
        ]);

        // Send to Telegram
        if ($this->telegramService->isConfigured()) {
            $this->telegramService->sendAlert($alert);
        }

        // Send to Discord
        if ($this->discordService->isConfigured()) {
            $this->discordService->sendAlert($alert);
        }

        // Set cooldown
        $this->setCooldown($level);
    }

    /**
     * Get system health overview
     */
    public function getHealthOverview(): array
    {
        $checks = $this->performCheck('basic');

        $overview = [
            'overall_status' => 'healthy',
            'checks' => $checks,
            'summary' => [
                'total_checks' => count($checks),
                'healthy' => 0,
                'warning' => 0,
                'critical' => 0,
            ],
        ];

        foreach ($checks as $check) {
            $overview['summary'][$check['status']]++;

            if ($check['status'] === 'critical') {
                $overview['overall_status'] = 'critical';
            } elseif ($check['status'] === 'warning' && $overview['overall_status'] !== 'critical') {
                $overview['overall_status'] = 'warning';
            }
        }

        return $overview;
    }

    /**
     * Get recent health metrics
     */
    public function getRecentMetrics(int $minutes = 60): array
    {
        $metrics = HealthMetric::recent($minutes)
            ->orderBy('recorded_at', 'desc')
            ->get()
            ->groupBy('metric_name');

        $result = [];
        foreach ($metrics as $metricName => $metricData) {
            $result[$metricName] = [
                'latest' => $metricData->first()->value,
                'average' => $metricData->avg('value'),
                'min' => $metricData->min('value'),
                'max' => $metricData->max('value'),
                'count' => $metricData->count(),
            ];
        }

        return $result;
    }

    /**
     * Get health check history
     */
    public function getHealthHistory(string $checkName = null, int $hours = 24): array
    {
        $query = HealthCheck::where('checked_at', '>=', now()->subHours($hours));

        if ($checkName) {
            $query->where('check_name', $checkName);
        }

        return $query->orderBy('checked_at', 'desc')->get()->toArray();
    }

    /**
     * Get alert history
     */
    public function getAlertHistory(int $days = 7): array
    {
        return HealthAlert::where('created_at', '>=', now()->subDays($days))
            ->orderBy('created_at', 'desc')
            ->get()
            ->toArray();
    }

    /**
     * Test notification channels
     */
    public function testNotifications(): array
    {
        $results = [];

        // Test Telegram
        if ($this->telegramService->isConfigured()) {
            $results['telegram'] = $this->telegramService->sendTestMessage();
        } else {
            $results['telegram'] = false;
        }

        // Test Discord
        if ($this->discordService->isConfigured()) {
            $results['discord'] = $this->discordService->sendTestMessage();
        } else {
            $results['discord'] = false;
        }

        return $results;
    }

    /**
     * Clean up old data
     */
    public function cleanup(): void
    {
        $retention = config('healthmonitor.retention');

        // Clean up old health checks
        if (isset($retention['health_checks'])) {
            HealthCheck::where('checked_at', '<', now()->subDays($retention['health_checks']))
                ->delete();
        }

        // Clean up old alerts
        if (isset($retention['health_alerts'])) {
            HealthAlert::where('created_at', '<', now()->subDays($retention['health_alerts']))
                ->delete();
        }

        // Clean up old metrics
        if (isset($retention['health_metrics'])) {
            HealthMetric::where('recorded_at', '<', now()->subDays($retention['health_metrics']))
                ->delete();
        }
    }

    /**
     * Get alert title based on level
     */
    private function getAlertTitle(string $level): string
    {
        return match ($level) {
            'info' => 'Health Monitor Info',
            'warning' => 'Health Monitor Warning',
            'critical' => 'Health Monitor Critical Alert',
            'emergency' => 'Health Monitor Emergency',
            default => 'Health Monitor Alert',
        };
    }

    /**
     * Check if alert is in cooldown period
     */
    private function isInCooldown(string $level): bool
    {
        $cooldown = config("healthmonitor.cooldown.{$level}", 0);

        if ($cooldown === 0) {
            return false;
        }

        $cacheKey = "health_monitor_cooldown_{$level}";
        return Cache::has($cacheKey);
    }

    /**
     * Set cooldown for alert level
     */
    private function setCooldown(string $level): void
    {
        $cooldown = config("healthmonitor.cooldown.{$level}", 0);

        if ($cooldown > 0) {
            $cacheKey = "health_monitor_cooldown_{$level}";
            Cache::put($cacheKey, true, $cooldown);
        }
    }

    /**
     * Get module status
     */
    public function getStatus(): array
    {
        return [
            'enabled' => config('healthmonitor.enabled', true),
            'telegram_configured' => $this->telegramService->isConfigured(),
            'discord_configured' => $this->discordService->isConfigured(),
            'last_check' => HealthCheck::latest('checked_at')->first()?->checked_at,
            'total_checks' => HealthCheck::count(),
            'total_alerts' => HealthAlert::count(),
            'total_metrics' => HealthMetric::count(),
        ];
    }
}
