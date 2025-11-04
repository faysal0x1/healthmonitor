<?php

namespace App\Modules\HealthMonitor\Http\Middleware;

use App\Modules\HealthMonitor\Facades\HealthMonitor;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class ErrorMonitoringMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Check if error monitoring is enabled
        if (!config('healthmonitor.error_monitoring.enabled', true)) {
            return $response;
        }

        // Only monitor configured HTTP error codes
        $statusCode = $response->getStatusCode();
        $monitorCodes = config('healthmonitor.error_monitoring.monitor_codes', []);

        if (in_array($statusCode, $monitorCodes)) {
            $this->handleHttpError($request, $response);
        }

        return $response;
    }

    /**
     * Handle HTTP error and send notification
     */
    private function handleHttpError(Request $request, Response $response): void
    {
        $statusCode = $response->getStatusCode();
        $url = $request->fullUrl();

        // Check if this path should be excluded
        $excludePaths = config('healthmonitor.error_monitoring.exclude_paths', []);
        foreach ($excludePaths as $excludePath) {
            if (str_contains($url, $excludePath)) {
                return;
            }
        }

        // Check cooldown to prevent spam
        if ($this->isInCooldown($statusCode, $url)) {
            return;
        }

        $errorType = $this->getErrorType($statusCode);
        $level = $this->getErrorLevel($statusCode);

        // Prepare error data
        $errorData = [
            'status_code' => $statusCode,
            'error_type' => $errorType,
            'url' => $url,
            'method' => $request->method(),
            'user_agent' => $request->userAgent(),
            'ip_address' => $request->ip(),
            'timestamp' => now()->toISOString(),
        ];

        // Add user information if available
        if ($request->user()) {
            $errorData['user_id'] = $request->user()->id;
            $errorData['user_email'] = $request->user()->email;
        }

        // Add request data for debugging (but limit size)
        $errorData['request_data'] = $this->getRequestData($request);

        // Create error message
        $message = $this->createErrorMessage($statusCode, $errorType, $request);

        // Send alert
        HealthMonitor::sendAlert($message, $level, $errorData);

        // Set cooldown
        $this->setCooldown($statusCode, $url);
    }

    /**
     * Get error type based on status code
     */
    private function getErrorType(int $statusCode): string
    {
        return match (true) {
            $statusCode >= 500 => 'Server Error',
            $statusCode === 404 => 'Not Found',
            $statusCode === 403 => 'Forbidden',
            $statusCode === 401 => 'Unauthorized',
            $statusCode === 419 => 'CSRF Token Mismatch',
            $statusCode === 429 => 'Too Many Requests',
            $statusCode >= 400 => 'Client Error',
            default => 'HTTP Error',
        };
    }

    /**
     * Get alert level based on status code
     */
    private function getErrorLevel(int $statusCode): string
    {
        return match (true) {
            $statusCode >= 500 => 'critical',
            $statusCode === 404 => 'warning',
            $statusCode === 403 => 'warning',
            $statusCode === 401 => 'warning',
            $statusCode === 419 => 'warning',
            $statusCode === 429 => 'warning',
            $statusCode >= 400 => 'info',
            default => 'info',
        };
    }

    /**
     * Create error message
     */
    private function createErrorMessage(int $statusCode, string $errorType, Request $request): string
    {
        $url = $request->fullUrl();
        $method = $request->method();

        return match ($statusCode) {
            404 => "🚫 404 Not Found: {$method} {$url}",
            500 => "💥 500 Server Error: {$method} {$url}",
            419 => "🔒 419 CSRF Token Mismatch: {$method} {$url}",
            403 => "🚫 403 Forbidden: {$method} {$url}",
            401 => "🔐 401 Unauthorized: {$method} {$url}",
            429 => "⏰ 429 Too Many Requests: {$method} {$url}",
            default => "⚠️ HTTP {$statusCode} {$errorType}: {$method} {$url}",
        };
    }

    /**
     * Get sanitized request data
     */
    private function getRequestData(Request $request): array
    {
        $data = [
            'headers' => $this->sanitizeHeaders($request->headers->all()),
            'query' => $request->query->all(),
            'post' => $this->sanitizePostData($request->all()),
        ];

        // Limit data size to prevent huge notifications
        $jsonData = json_encode($data);
        if (strlen($jsonData) > 1000) {
            $data = [
                'headers' => array_slice($data['headers'], 0, 5),
                'query' => array_slice($data['query'], 0, 10),
                'post' => array_slice($data['post'], 0, 10),
                'truncated' => true,
            ];
        }

        return $data;
    }

    /**
     * Sanitize headers (remove sensitive data)
     */
    private function sanitizeHeaders(array $headers): array
    {
        $sensitiveHeaders = ['authorization', 'cookie', 'x-csrf-token', 'x-api-key'];

        foreach ($sensitiveHeaders as $header) {
            if (isset($headers[$header])) {
                $headers[$header] = ['[REDACTED]'];
            }
        }

        return $headers;
    }

    /**
     * Sanitize POST data (remove sensitive fields)
     */
    private function sanitizePostData(array $data): array
    {
        $sensitiveFields = ['password', 'password_confirmation', 'token', 'api_key', 'secret'];

        foreach ($sensitiveFields as $field) {
            if (isset($data[$field])) {
                $data[$field] = '[REDACTED]';
            }
        }

        return $data;
    }

    /**
     * Check if error is in cooldown period
     */
    private function isInCooldown(int $statusCode, string $url): bool
    {
        $cooldownMinutes = config('healthmonitor.error_monitoring.cooldown_minutes', 5);
        $cacheKey = "health_monitor_error_cooldown_{$statusCode}_" . md5($url);

        return Cache::has($cacheKey);
    }

    /**
     * Set cooldown for error
     */
    private function setCooldown(int $statusCode, string $url): void
    {
        $cooldownMinutes = config('healthmonitor.error_monitoring.cooldown_minutes', 5);
        $cacheKey = "health_monitor_error_cooldown_{$statusCode}_" . md5($url);

        Cache::put($cacheKey, true, $cooldownMinutes * 60);
    }
}
