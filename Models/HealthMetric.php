<?php

namespace App\Modules\HealthMonitor\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class HealthMetric extends Model
{
    use HasFactory;

    protected $fillable = [
        'metric_name',
        'metric_type',
        'value',
        'labels',
        'recorded_at',
    ];

    protected $casts = [
        'labels' => 'array',
        'recorded_at' => 'datetime',
    ];

    /**
     * Scope for specific metric name
     */
    public function scopeMetricName($query, string $metricName)
    {
        return $query->where('metric_name', $metricName);
    }

    /**
     * Scope for specific metric type
     */
    public function scopeMetricType($query, string $metricType)
    {
        return $query->where('metric_type', $metricType);
    }

    /**
     * Scope for recent metrics
     */
    public function scopeRecent($query, int $minutes = 60)
    {
        return $query->where('recorded_at', '>=', now()->subMinutes($minutes));
    }

    /**
     * Scope for gauge metrics
     */
    public function scopeGauge($query)
    {
        return $query->where('metric_type', 'gauge');
    }

    /**
     * Scope for counter metrics
     */
    public function scopeCounter($query)
    {
        return $query->where('metric_type', 'counter');
    }

    /**
     * Scope for histogram metrics
     */
    public function scopeHistogram($query)
    {
        return $query->where('metric_type', 'histogram');
    }

    /**
     * Get average value for a metric in a time range
     */
    public static function getAverageValue(string $metricName, int $minutes = 60): float
    {
        return static::metricName($metricName)
            ->recent($minutes)
            ->avg('value') ?? 0;
    }

    /**
     * Get latest value for a metric
     */
    public static function getLatestValue(string $metricName): ?float
    {
        $metric = static::metricName($metricName)
            ->orderBy('recorded_at', 'desc')
            ->first();

        return $metric?->value;
    }

    /**
     * Get sum of values for a metric in a time range
     */
    public static function getSumValue(string $metricName, int $minutes = 60): float
    {
        return static::metricName($metricName)
            ->recent($minutes)
            ->sum('value') ?? 0;
    }
}
