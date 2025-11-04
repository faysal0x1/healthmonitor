<?php

namespace App\Modules\HealthMonitor\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class HealthCheck extends Model
{
    use HasFactory;

    protected $fillable = [
        'check_name',
        'status',
        'message',
        'data',
        'checked_at',
    ];

    protected $casts = [
        'data' => 'array',
        'checked_at' => 'datetime',
    ];

    /**
     * Scope for healthy checks
     */
    public function scopeHealthy($query)
    {
        return $query->where('status', 'healthy');
    }

    /**
     * Scope for warning checks
     */
    public function scopeWarning($query)
    {
        return $query->where('status', 'warning');
    }

    /**
     * Scope for critical checks
     */
    public function scopeCritical($query)
    {
        return $query->where('status', 'critical');
    }

    /**
     * Scope for specific check name
     */
    public function scopeCheckName($query, string $checkName)
    {
        return $query->where('check_name', $checkName);
    }

    /**
     * Scope for recent checks
     */
    public function scopeRecent($query, int $minutes = 60)
    {
        return $query->where('checked_at', '>=', now()->subMinutes($minutes));
    }

    /**
     * Get the latest check for a specific check name
     */
    public static function getLatestCheck(string $checkName): ?self
    {
        return static::checkName($checkName)
            ->orderBy('checked_at', 'desc')
            ->first();
    }

    /**
     * Check if the status is healthy
     */
    public function isHealthy(): bool
    {
        return $this->status === 'healthy';
    }

    /**
     * Check if the status is warning
     */
    public function isWarning(): bool
    {
        return $this->status === 'warning';
    }

    /**
     * Check if the status is critical
     */
    public function isCritical(): bool
    {
        return $this->status === 'critical';
    }
}
