<?php

namespace App\Modules\HealthMonitor\Console\Commands;

use App\Modules\HealthMonitor\Facades\HealthMonitor;
use Illuminate\Console\Command;

class HealthMonitorTestNotificationCommand extends Command
{
    protected $signature = 'healthmonitor:test-notification {--channel= : Test specific channel (telegram, discord, or all)}';
    protected $description = 'Send test notifications to configured channels';

    public function handle(): int
    {
        $channel = $this->option('channel') ?? 'all';

        $this->info('Testing Health Monitor notifications...');
        $this->line('');

        if ($channel === 'all' || $channel === 'telegram') {
            $this->info('Testing Telegram...');
            if (config('healthmonitor.notifications.telegram.enabled')) {
                $telegramService = app(\App\Modules\HealthMonitor\Services\TelegramNotificationService::class);

                // Check configuration first
                if (!$telegramService->isConfigured()) {
                    $this->line('❌ Telegram is not properly configured');
                    $this->line('   Bot Token: ' . (config('healthmonitor.notifications.telegram.bot_token') ? 'Set' : 'Not set'));
                    $this->line('   Chat ID: ' . (config('healthmonitor.notifications.telegram.chat_id') ?: 'Not set'));
                    $this->line('   Expected Chat ID format: numeric ID (e.g., 123456789) or @username');
                } else {
                    if ($telegramService->sendTestMessage()) {
                        $this->line('✅ Telegram test message sent successfully');
                    } else {
                        $this->line('❌ Failed to send Telegram test message');
                        $this->line('   Check the logs for more details');
                    }
                }
            } else {
                $this->line('⚠️ Telegram notifications are disabled');
            }
            $this->line('');
        }

        if ($channel === 'all' || $channel === 'discord') {
            $this->info('Testing Discord...');
            if (config('healthmonitor.notifications.discord.enabled')) {
                $discordService = app(\App\Modules\HealthMonitor\Services\DiscordNotificationService::class);

                // Check configuration first
                if (!$discordService->isConfigured()) {
                    $this->line('❌ Discord is not properly configured');
                    $this->line('   Webhook URL: ' . (config('healthmonitor.notifications.discord.webhook_url') ?: 'Not set'));
                    $this->line('   Expected format: https://discord.com/api/webhooks/...');
                } else {
                    if ($discordService->sendTestMessage()) {
                        $this->line('✅ Discord test message sent successfully');
                    } else {
                        $this->line('❌ Failed to send Discord test message');
                        $this->line('   Check the logs for more details');
                    }
                }
            } else {
                $this->line('⚠️ Discord notifications are disabled');
            }
            $this->line('');
        }

        // Test alert system
        $this->info('Testing alert system...');
        HealthMonitor::sendAlert(
            'This is a test alert from the Health Monitor module.',
            'info',
            [
                'test' => true,
                'timestamp' => now()->toISOString(),
            ]
        );
        $this->line('✅ Test alert sent to configured channels');

        return 0;
    }
}
