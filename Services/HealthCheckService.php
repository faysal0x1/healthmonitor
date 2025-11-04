<?php

namespace App\Modules\HealthMonitor\Services;

use App\Modules\HealthMonitor\Models\HealthCheck;
use App\Modules\HealthMonitor\Models\HealthMetric;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Queue;

class HealthCheckService
{
    /**
     * Perform a basic health check
     */
    public function performBasicCheck(): array
    {
        $checks = [];

        // Database check
        $checks['database'] = $this->checkDatabase();

        // Cache check
        $checks['cache'] = $this->checkCache();

        // Memory check
        $checks['memory'] = $this->checkMemory();

        // Disk space check
        $checks['disk_space'] = $this->checkDiskSpace();

        return $checks;
    }

    /**
     * Perform a detailed health check
     */
    public function performDetailedCheck(): array
    {
        $checks = $this->performBasicCheck();

        // Queue check
        $checks['queue'] = $this->checkQueue();

        // Storage check
        $checks['storage'] = $this->checkStorage();

        // Response time check
        $checks['response_time'] = $this->checkResponseTime();

        return $checks;
    }

    /**
     * Check database connectivity
     */
    public function checkDatabase(): array
    {
        try {
            $start = microtime(true);
            DB::connection()->getPdo();
            $responseTime = (microtime(true) - $start) * 1000;

            $status = 'healthy';
            $message = 'Database connection successful';

            if ($responseTime > 1000) {
                $status = 'warning';
                $message = 'Database response time is slow';
            }

            $this->recordHealthCheck('database', $status, $message, [
                'response_time' => round($responseTime, 2),
                'connection' => 'active',
            ]);

            return [
                'status' => $status,
                'message' => $message,
                'response_time' => round($responseTime, 2),
            ];

        } catch (\Exception $e) {
            $this->recordHealthCheck('database', 'critical', 'Database connection failed: ' . $e->getMessage());

            return [
                'status' => 'critical',
                'message' => 'Database connection failed: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Check cache functionality
     */
    public function checkCache(): array
    {
        try {
            $testKey = 'health_check_' . time();
            $testValue = 'test_value_' . rand(1000, 9999);

            $start = microtime(true);
            Cache::put($testKey, $testValue, 60);
            $retrieved = Cache::get($testKey);
            $responseTime = (microtime(true) - $start) * 1000;

            if ($retrieved !== $testValue) {
                throw new \Exception('Cache read/write test failed');
            }

            Cache::forget($testKey);

            $status = 'healthy';
            $message = 'Cache is working correctly';

            if ($responseTime > 100) {
                $status = 'warning';
                $message = 'Cache response time is slow';
            }

            $this->recordHealthCheck('cache', $status, $message, [
                'response_time' => round($responseTime, 2),
                'driver' => config('cache.default'),
            ]);

            return [
                'status' => $status,
                'message' => $message,
                'response_time' => round($responseTime, 2),
            ];

        } catch (\Exception $e) {
            $this->recordHealthCheck('cache', 'critical', 'Cache test failed: ' . $e->getMessage());

            return [
                'status' => 'critical',
                'message' => 'Cache test failed: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Check memory usage
     */
    public function checkMemory(): array
    {
        $memoryUsage = memory_get_usage(true);
        $memoryLimit = $this->parseMemoryLimit(ini_get('memory_limit'));
        $memoryPercent = ($memoryUsage / $memoryLimit) * 100;

        $status = 'healthy';
        $message = 'Memory usage is normal';

        if ($memoryPercent > config('healthmonitor.thresholds.memory_usage.critical', 90)) {
            $status = 'critical';
            $message = 'Memory usage is critically high';
        } elseif ($memoryPercent > config('healthmonitor.thresholds.memory_usage.warning', 80)) {
            $status = 'warning';
            $message = 'Memory usage is high';
        }

        $this->recordHealthCheck('memory', $status, $message, [
            'usage_bytes' => $memoryUsage,
            'usage_mb' => round($memoryUsage / 1024 / 1024, 2),
            'limit_bytes' => $memoryLimit,
            'limit_mb' => round($memoryLimit / 1024 / 1024, 2),
            'percentage' => round($memoryPercent, 2),
        ]);

        $this->recordMetric('memory_usage', 'gauge', $memoryPercent, [
            'unit' => 'percent',
        ]);

        return [
            'status' => $status,
            'message' => $message,
            'usage_percent' => round($memoryPercent, 2),
            'usage_mb' => round($memoryUsage / 1024 / 1024, 2),
        ];
    }

    /**
     * Check disk space
     */
    public function checkDiskSpace(): array
    {
        $path = storage_path();
        $totalSpace = disk_total_space($path);
        $freeSpace = disk_free_space($path);
        $usedSpace = $totalSpace - $freeSpace;
        $usagePercent = ($usedSpace / $totalSpace) * 100;

        $status = 'healthy';
        $message = 'Disk space is sufficient';

        if ($usagePercent > config('healthmonitor.thresholds.disk_usage.critical', 95)) {
            $status = 'critical';
            $message = 'Disk space is critically low';
        } elseif ($usagePercent > config('healthmonitor.thresholds.disk_usage.warning', 85)) {
            $status = 'warning';
            $message = 'Disk space is running low';
        }

        $this->recordHealthCheck('disk_space', $status, $message, [
            'total_gb' => round($totalSpace / 1024 / 1024 / 1024, 2),
            'free_gb' => round($freeSpace / 1024 / 1024 / 1024, 2),
            'used_gb' => round($usedSpace / 1024 / 1024 / 1024, 2),
            'usage_percent' => round($usagePercent, 2),
        ]);

        $this->recordMetric('disk_usage', 'gauge', $usagePercent, [
            'unit' => 'percent',
        ]);

        return [
            'status' => $status,
            'message' => $message,
            'usage_percent' => round($usagePercent, 2),
            'free_gb' => round($freeSpace / 1024 / 1024 / 1024, 2),
        ];
    }

    /**
     * Check queue functionality
     */
    public function checkQueue(): array
    {
        try {
            $start = microtime(true);
            $queueSize = Queue::size();
            $responseTime = (microtime(true) - $start) * 1000;

            $status = 'healthy';
            $message = 'Queue is functioning normally';

            if ($queueSize > 1000) {
                $status = 'warning';
                $message = 'Queue has many pending jobs';
            } elseif ($queueSize > 5000) {
                $status = 'critical';
                $message = 'Queue is overloaded with pending jobs';
            }

            $this->recordHealthCheck('queue', $status, $message, [
                'queue_size' => $queueSize,
                'response_time' => round($responseTime, 2),
                'driver' => config('queue.default'),
            ]);

            $this->recordMetric('queue_size', 'gauge', $queueSize, [
                'driver' => config('queue.default'),
            ]);

            return [
                'status' => $status,
                'message' => $message,
                'queue_size' => $queueSize,
            ];

        } catch (\Exception $e) {
            $this->recordHealthCheck('queue', 'critical', 'Queue check failed: ' . $e->getMessage());

            return [
                'status' => 'critical',
                'message' => 'Queue check failed: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Check storage functionality
     */
    public function checkStorage(): array
    {
        try {
            $testFile = 'health_check_' . time() . '.txt';
            $testContent = 'Health check test content';

            $start = microtime(true);
            Storage::put($testFile, $testContent);
            $retrieved = Storage::get($testFile);
            Storage::delete($testFile);
            $responseTime = (microtime(true) - $start) * 1000;

            if ($retrieved !== $testContent) {
                throw new \Exception('Storage read/write test failed');
            }

            $status = 'healthy';
            $message = 'Storage is working correctly';

            if ($responseTime > 500) {
                $status = 'warning';
                $message = 'Storage response time is slow';
            }

            $this->recordHealthCheck('storage', $status, $message, [
                'response_time' => round($responseTime, 2),
                'driver' => config('filesystems.default'),
            ]);

            return [
                'status' => $status,
                'message' => $message,
                'response_time' => round($responseTime, 2),
            ];

        } catch (\Exception $e) {
            $this->recordHealthCheck('storage', 'critical', 'Storage test failed: ' . $e->getMessage());

            return [
                'status' => 'critical',
                'message' => 'Storage test failed: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Check response time
     */
    public function checkResponseTime(): array
    {
        $start = microtime(true);

        // Simulate a simple operation
        $test = 0;
        for ($i = 0; $i < 1000; $i++) {
            $test += $i;
        }

        $responseTime = (microtime(true) - $start) * 1000;

        $status = 'healthy';
        $message = 'Response time is normal';

        if ($responseTime > config('healthmonitor.thresholds.response_time.critical', 5000)) {
            $status = 'critical';
            $message = 'Response time is critically slow';
        } elseif ($responseTime > config('healthmonitor.thresholds.response_time.warning', 2000)) {
            $status = 'warning';
            $message = 'Response time is slow';
        }

        $this->recordHealthCheck('response_time', $status, $message, [
            'response_time' => round($responseTime, 2),
        ]);

        $this->recordMetric('response_time', 'gauge', $responseTime, [
            'unit' => 'milliseconds',
        ]);

        return [
            'status' => $status,
            'message' => $message,
            'response_time' => round($responseTime, 2),
        ];
    }

    /**
     * Record a health check result
     */
    private function recordHealthCheck(string $checkName, string $status, string $message, array $data = []): void
    {
        HealthCheck::create([
            'check_name' => $checkName,
            'status' => $status,
            'message' => $message,
            'data' => $data,
            'checked_at' => now(),
        ]);
    }

    /**
     * Record a metric
     */
    private function recordMetric(string $metricName, string $metricType, float $value, array $labels = []): void
    {
        HealthMetric::create([
            'metric_name' => $metricName,
            'metric_type' => $metricType,
            'value' => $value,
            'labels' => $labels,
            'recorded_at' => now(),
        ]);
    }

    /**
     * Parse memory limit string to bytes
     */
    private function parseMemoryLimit(string $limit): int
    {
        $limit = trim($limit);
        $last = strtolower($limit[strlen($limit) - 1]);
        $value = (int) $limit;

        switch ($last) {
            case 'g':
                $value *= 1024;
            case 'm':
                $value *= 1024;
            case 'k':
                $value *= 1024;
        }

        return $value;
    }
}
