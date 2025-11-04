<?php

namespace App\Modules\HealthMonitor\Console\Commands;

use App\Modules\HealthMonitor\Facades\HealthMonitor;
use Illuminate\Console\Command;

class HealthMonitorCleanupCommand extends Command
{
    protected $signature = 'healthmonitor:cleanup {--dry-run : Show what would be deleted without actually deleting}';
    protected $description = 'Clean up old health monitoring data';

    public function handle(): int
    {
        $isDryRun = $this->option('dry-run');

        if ($isDryRun) {
            $this->info('Dry run mode - showing what would be deleted:');
            $this->line('');
        } else {
            $this->info('Cleaning up old health monitoring data...');
            $this->line('');
        }

        $retention = config('healthmonitor.retention');

        // Check health checks
        if (isset($retention['health_checks'])) {
            $cutoffDate = now()->subDays($retention['health_checks']);
            $count = \App\Modules\HealthMonitor\Models\HealthCheck::where('checked_at', '<', $cutoffDate)->count();

            if ($count > 0) {
                $this->line("Health checks older than {$retention['health_checks']} days: {$count}");
                if (!$isDryRun) {
                    \App\Modules\HealthMonitor\Models\HealthCheck::where('checked_at', '<', $cutoffDate)->delete();
                    $this->line('✅ Deleted old health checks');
                }
            } else {
                $this->line('No old health checks to delete');
            }
        }

        // Check health alerts
        if (isset($retention['health_alerts'])) {
            $cutoffDate = now()->subDays($retention['health_alerts']);
            $count = \App\Modules\HealthMonitor\Models\HealthAlert::where('created_at', '<', $cutoffDate)->count();

            if ($count > 0) {
                $this->line("Health alerts older than {$retention['health_alerts']} days: {$count}");
                if (!$isDryRun) {
                    \App\Modules\HealthMonitor\Models\HealthAlert::where('created_at', '<', $cutoffDate)->delete();
                    $this->line('✅ Deleted old health alerts');
                }
            } else {
                $this->line('No old health alerts to delete');
            }
        }

        // Check health metrics
        if (isset($retention['health_metrics'])) {
            $cutoffDate = now()->subDays($retention['health_metrics']);
            $count = \App\Modules\HealthMonitor\Models\HealthMetric::where('recorded_at', '<', $cutoffDate)->count();

            if ($count > 0) {
                $this->line("Health metrics older than {$retention['health_metrics']} days: {$count}");
                if (!$isDryRun) {
                    \App\Modules\HealthMonitor\Models\HealthMetric::where('recorded_at', '<', $cutoffDate)->delete();
                    $this->line('✅ Deleted old health metrics');
                }
            } else {
                $this->line('No old health metrics to delete');
            }
        }

        if ($isDryRun) {
            $this->line('');
            $this->info('Dry run completed. Run without --dry-run to perform actual cleanup.');
        } else {
            $this->line('');
            $this->info('✅ Cleanup completed successfully!');
        }

        return 0;
    }
}
