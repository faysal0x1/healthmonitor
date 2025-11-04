<?php

namespace App\Modules\HealthMonitor\Services;

use App\Modules\HealthMonitor\Models\HealthAlert;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;

class DiscordNotificationService
{
    private Client $client;
    private ?string $webhookUrl;
    private string $username;
    private ?string $avatarUrl;

    public function __construct()
    {
        $this->client = new Client();
        $this->webhookUrl = config('healthmonitor.notifications.discord.webhook_url');
        $this->username = config('healthmonitor.notifications.discord.username', 'Health Monitor');
        $this->avatarUrl = config('healthmonitor.notifications.discord.avatar_url');
    }

    /**
     * Send a health alert to Discord
     */
    public function sendAlert(HealthAlert $alert): bool
    {
        if (!config('healthmonitor.notifications.discord.enabled')) {
            return false;
        }

        try {
            $embed = $this->createEmbed($alert);

            $payload = [
                'username' => $this->username,
                'embeds' => [$embed],
            ];

            if ($this->avatarUrl) {
                $payload['avatar_url'] = $this->avatarUrl;
            }

            $response = $this->client->post($this->webhookUrl, [
                'json' => $payload,
                'timeout' => 10,
            ]);

            if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
                $alert->markAsSent();
                Log::info('Health alert sent to Discord', ['alert_id' => $alert->id]);
                return true;
            }

            $alert->markAsFailed('HTTP ' . $response->getStatusCode());
            return false;

        } catch (GuzzleException $e) {
            $alert->markAsFailed($e->getMessage());
            Log::error('Failed to send Discord alert', [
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
        if (!config('healthmonitor.notifications.discord.enabled')) {
            Log::info('Discord notifications are disabled');
            return false;
        }

        // Validate configuration before attempting to send
        if (!$this->isConfigured()) {
            Log::error('Discord is not properly configured', [
                'webhook_url_set' => !empty($this->webhookUrl),
                'webhook_url_value' => $this->webhookUrl
            ]);
            return false;
        }

        // Validate webhook URL format
        if (!filter_var($this->webhookUrl, FILTER_VALIDATE_URL) || !str_contains($this->webhookUrl, 'discord.com/api/webhooks/')) {
            Log::error('Invalid Discord webhook URL format', [
                'webhook_url' => $this->webhookUrl,
                'expected_format' => 'https://discord.com/api/webhooks/...'
            ]);
            return false;
        }

        try {
            $embed = [
                'title' => '🔧 Health Monitor Test',
                'description' => '✅ Discord notifications are working correctly!',
                'color' => 0x00ff00, // Green
                'fields' => [
                    [
                        'name' => 'Time',
                        'value' => now()->format('Y-m-d H:i:s'),
                        'inline' => true,
                    ],
                    [
                        'name' => 'Server',
                        'value' => config('app.name'),
                        'inline' => true,
                    ],
                ],
                'timestamp' => now()->toISOString(),
            ];

            $payload = [
                'username' => $this->username,
                'embeds' => [$embed],
            ];

            if ($this->avatarUrl) {
                $payload['avatar_url'] = $this->avatarUrl;
            }

            $response = $this->client->post($this->webhookUrl, [
                'json' => $payload,
                'timeout' => 10,
            ]);

            if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
                Log::info('Discord test message sent successfully');
                return true;
            } else {
                Log::error('Discord webhook returned non-2xx status', [
                    'status_code' => $response->getStatusCode(),
                    'response' => $response->getBody()->getContents()
                ]);
                return false;
            }

        } catch (GuzzleException $e) {
            Log::error('Failed to send Discord test message', [
                'error' => $e->getMessage(),
                'webhook_url' => $this->webhookUrl ? 'set' : 'not_set'
            ]);
            return false;
        }
    }

    /**
     * Create Discord embed for alert
     */
    private function createEmbed(HealthAlert $alert): array
    {
        $color = $this->getLevelColor($alert->level);
        $emoji = $this->getLevelEmoji($alert->level);

        $embed = [
            'title' => "{$emoji} {$alert->title}",
            'description' => $alert->message,
            'color' => $color,
            'timestamp' => $alert->created_at->toISOString(),
            'footer' => [
                'text' => config('app.name') . ' Health Monitor',
            ],
        ];

        if ($alert->data) {
            $fields = [];
            foreach ($alert->data as $key => $value) {
                $fields[] = [
                    'name' => ucfirst(str_replace('_', ' ', $key)),
                    'value' => $this->formatValue($value),
                    'inline' => true,
                ];
            }
            $embed['fields'] = $fields;
        }

        return $embed;
    }

    /**
     * Get color for alert level
     */
    private function getLevelColor(string $level): int
    {
        return match ($level) {
            'info' => 0x0099ff, // Blue
            'warning' => 0xffaa00, // Orange
            'critical' => 0xff0000, // Red
            'emergency' => 0x800080, // Purple
            default => 0x808080, // Gray
        };
    }

    /**
     * Format value for display in Discord message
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
     * Check if Discord is properly configured
     */
    public function isConfigured(): bool
    {
        return !empty($this->webhookUrl);
    }
}
