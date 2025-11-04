<?php

namespace App\Modules\HealthMonitor\Database\Seeders;

use Illuminate\Database\Seeder;
use App\Modules\HealthMonitor\Models\HealthCheck;
use App\Modules\HealthMonitor\Models\HealthAlert;
use App\Modules\HealthMonitor\Models\HealthMetric;

class HealthMonitorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create sample health check
        HealthCheck::create([
            'check_name' => 'initial_setup',
            'status' => 'healthy',
            'message' => 'Health Monitor module initialized successfully',
            'data' => [
                'version' => '1.0.0',
                'setup_time' => now()->toISOString(),
            ],
            'checked_at' => now(),
        ]);

        // Create sample alert
        HealthAlert::create([
            'alert_type' => 'health_monitor',
            'level' => 'info',
            'title' => 'Health Monitor Initialized',
            'message' => 'Health Monitor module has been successfully initialized and is ready to monitor your application.',
            'data' => [
                'module' => 'HealthMonitor',
                'version' => '1.0.0',
            ],
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        // Create sample metrics
        $metrics = [
            ['name' => 'memory_usage', 'type' => 'gauge', 'value' => 45.2],
            ['name' => 'disk_usage', 'type' => 'gauge', 'value' => 32.1],
            ['name' => 'response_time', 'type' => 'gauge', 'value' => 125.5],
            ['name' => 'queue_size', 'type' => 'gauge', 'value' => 0],
        ];

        foreach ($metrics as $metric) {
            HealthMetric::create([
                'metric_name' => $metric['name'],
                'metric_type' => $metric['type'],
                'value' => $metric['value'],
                'labels' => ['unit' => $metric['name'] === 'response_time' ? 'milliseconds' : 'percent'],
                'recorded_at' => now(),
            ]);
        }
    }
}
