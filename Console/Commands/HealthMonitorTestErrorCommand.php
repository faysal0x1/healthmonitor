<?php

namespace App\Modules\HealthMonitor\Console\Commands;

use App\Modules\HealthMonitor\Facades\HealthMonitor;
use Illuminate\Console\Command;

class HealthMonitorTestErrorCommand extends Command
{
    protected $signature = 'healthmonitor:test-error {--code=404 : HTTP status code to test}';
    protected $description = 'Test error monitoring by triggering a test error';

    public function handle(): int
    {
        $statusCode = (int) $this->option('code');

        $this->info("Testing error monitoring with HTTP {$statusCode}...");

        // Create error data
        $errorData = [
            'status_code' => $statusCode,
            'error_type' => $this->getErrorType($statusCode),
            'url' => 'http://test.com/test-error',
            'method' => 'GET',
            'user_agent' => 'HealthMonitor Test',
            'ip_address' => '127.0.0.1',
            'timestamp' => now()->toISOString(),
            'test' => true,
        ];

        // Create error message
        $message = $this->createErrorMessage($statusCode, $errorData['error_type']);

        // Send alert
        HealthMonitor::sendAlert($message, $this->getErrorLevel($statusCode), $errorData);

        $this->info("✅ Test error alert sent for HTTP {$statusCode}");
        $this->line("Check your configured notification channels (Telegram/Discord) for the alert.");

        return 0;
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
    private function createErrorMessage(int $statusCode, string $errorType): string
    {
        $url = 'http://test.com/test-error';
        $method = 'GET';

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
}
