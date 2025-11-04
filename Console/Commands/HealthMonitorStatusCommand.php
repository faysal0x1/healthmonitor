<?php

namespace App\Modules\HealthMonitor\Console\Commands;

use App\Modules\HealthMonitor\Facades\HealthMonitor;
use Illuminate\Console\Command;

class HealthMonitorStatusCommand extends Command
{
    protected $signature = 'healthmonitor:status';
    protected $description = 'Show Health Monitor status and configuration';

    public function handle(): int
    {
        $this->info('Health Monitor Status');
        $this->line('==================');

        $status = HealthMonitor::getStatus();

        // Module status
        $this->line('');
        $this->info('Module Status:');
        $this->line('Enabled: ' . ($status['enabled'] ? '✅ Yes' : '❌ No'));
        $this->line('Telegram: ' . ($status['telegram_configured'] ? '✅ Configured' : '❌ Not configured'));
        $this->line('Discord: ' . ($status['discord_configured'] ? '✅ Configured' : '❌ Not configured'));

        // Data counts
        $this->line('');
        $this->info('Data Counts:');
        $this->line('Health Checks: ' . $status['total_checks']);
        $this->line('Alerts: ' . $status['total_alerts']);
        $this->line('Metrics: ' . $status['total_metrics']);

        // Last check
        if ($status['last_check']) {
            $this->line('');
            $this->info('Last Health Check:');
            $this->line($status['last_check']->format('Y-m-d H:i:s'));
        }

        // Current health overview
        $this->line('');
        $this->info('Current Health Overview:');
        $overview = HealthMonitor::getHealthOverview();

        $this->line('Overall Status: ' . $this->getStatusIcon($overview['overall_status']) . ' ' . ucfirst($overview['overall_status']));
        $this->line('');

        foreach ($overview['checks'] as $checkName => $check) {
            $this->line($checkName . ': ' . $this->getStatusIcon($check['status']) . ' ' . $check['status'] . ' - ' . $check['message']);
        }

        return 0;
    }

    private function getStatusIcon(string $status): string
    {
        return match ($status) {
            'healthy' => '✅',
            'warning' => '⚠️',
            'critical' => '🚨',
            'emergency' => '🆘',
            default => '❓',
        };
    }
}
