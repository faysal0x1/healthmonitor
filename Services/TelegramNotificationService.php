<?php

namespace App\Modules\HealthMonitor\Services;

use App\Modules\HealthMonitor\Models\HealthAlert;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;

class TelegramNotificationService
{
    private Client $client;
    private ?string $botToken;
    private ?string $chatId;
    private string $parseMode;

    public function __construct()
    {
        $this->client = new Client();
        $this->botToken = config('healthmonitor.notifications.telegram.bot_token');
        $this->chatId = config('healthmonitor.notifications.telegram.chat_id');
        $this->parseMode = config('healthmonitor.notifications.telegram.parse_mode', 'HTML');
    }

    /**
     * Send a health alert to Telegram
     */
    public function sendAlert(HealthAlert $alert): bool
    {
        if (!config('healthmonitor.notifications.telegram.enabled')) {
            return false;
        }

        try {
            $message = $this->formatMessage($alert);

            $response = $this->client->post("https://api.telegram.org/bot{$this->botToken}/sendMessage", [
                'json' => [
                    'chat_id' => $this->chatId,
                    'text' => $message,
                    'parse_mode' => $this->parseMode,
                    'disable_web_page_preview' => true,
                ],
                'timeout' => 10,
            ]);

            if ($response->getStatusCode() === 200) {
                $alert->markAsSent();
                return true;
            }

            $alert->markAsFailed('HTTP ' . $response->getStatusCode());
            return false;
        } catch (GuzzleException $e) {
            $alert->markAsFailed($e->getMessage());
            Log::error('Failed to send Telegram alert', [
                'alert_id' => $alert->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Send a test message to verify configuration
     */
    public function sendTestMessage(): bool
    {
        if (!config('healthmonitor.notifications.telegram.enabled')) {
            Log::info('Telegram notifications are disabled');
            return false;
        }

        // Validate configuration before attempting to send
        if (!$this->isConfigured()) {
            Log::error('Telegram is not properly configured', [
                'bot_token_set' => !empty($this->botToken),
                'chat_id_set' => !empty($this->chatId),
                'chat_id_value' => $this->chatId
            ]);
            return false;
        }

        // Validate chat_id format
        if (!is_numeric($this->chatId) && !str_starts_with($this->chatId, '@')) {
            Log::error('Invalid Telegram chat_id format', [
                'chat_id' => $this->chatId,
                'expected_format' => 'numeric ID or @username'
            ]);
            return false;
        }

        try {
            $message = "🔧 <b>Health Monitor Test</b>\n\n";
            $message .= "✅ Telegram notifications are working correctly!\n";
            $message .= "🕐 Time: " . now()->format('Y-m-d H:i:s') . "\n";
            $message .= "🌐 Server: " . config('app.name');

            $response = $this->client->post("https://api.telegram.org/bot{$this->botToken}/sendMessage", [
                'json' => [
                    'chat_id' => $this->chatId,
                    'text' => $message,
                    'parse_mode' => $this->parseMode,
                    'disable_web_page_preview' => true,
                ],
                'timeout' => 10,
            ]);

            if ($response->getStatusCode() === 200) {
                Log::info('Telegram test message sent successfully');
                return true;
            } else {
                Log::error('Telegram API returned non-200 status', [
                    'status_code' => $response->getStatusCode(),
                    'response' => $response->getBody()->getContents()
                ]);
                return false;
            }
        } catch (GuzzleException $e) {
            Log::error('Failed to send Telegram test message', [
                'error' => $e->getMessage(),
                'bot_token' => $this->botToken ? 'set' : 'not_set',
                'chat_id' => $this->chatId
            ]);
            return false;
        }
    }

    /**
     * Format alert message for Telegram
     */
    private function formatMessage(HealthAlert $alert): string
    {
        $emoji = $this->getLevelEmoji($alert->level);
        $message = "{$emoji} <b>{$alert->title}</b>\n\n";
        $message .= "{$alert->message}\n\n";

        if ($alert->data) {
            $message .= "📊 <b>Details:</b>\n";
            foreach ($alert->data as $key => $value) {
                $formattedValue = $this->formatValue($value);
                $message .= "• <b>" . ucfirst(str_replace('_', ' ', $key)) . ":</b> {$formattedValue}\n";
            }
            $message .= "\n";
        }

        $message .= "🕐 <b>Time:</b> " . $alert->created_at->format('Y-m-d H:i:s') . "\n";
        $message .= "🌐 <b>Server:</b> " . config('app.name');

        return $message;
    }

    /**
     * Format value for display in Telegram message
     */
    private function formatValue($value): string
    {
        if (is_array($value)) {
            if (empty($value)) {
                return 'Empty array';
            }

            // For simple arrays, join with comma
            if (array_keys($value) === range(0, count($value) - 1)) {
                return implode(', ', array_map([$this, 'formatValue'], $value));
            }

            // For associative arrays, show key-value pairs (limited)
            $pairs = [];
            $count = 0;
            foreach ($value as $k => $v) {
                if ($count >= 3) { // Limit to 3 pairs to avoid huge messages
                    $pairs[] = '...';
                    break;
                }
                $pairs[] = "{$k}: " . $this->formatValue($v);
                $count++;
            }
            return '{' . implode(', ', $pairs) . '}';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_null($value)) {
            return 'null';
        }

        if (is_object($value)) {
            return get_class($value);
        }

        return (string) $value;
    }

    /**
     * Get emoji for alert level
     */
    private function getLevelEmoji(string $level): string
    {
        return match ($level) {
            'info' => 'ℹ️',
            'warning' => '⚠️',
            'critical' => '🚨',
            'emergency' => '🆘',
            default => '📢',
        };
    }

    /**
     * Check if Telegram is properly configured
     */
    public function isConfigured(): bool
    {
        return !empty($this->botToken) && !empty($this->chatId);
    }
}
