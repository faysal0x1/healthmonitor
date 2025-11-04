<?php

namespace App\Modules\HealthMonitor\Console\Commands;

use Illuminate\Console\Command;

class HealthMonitorConfigCommand extends Command
{
    protected $signature = 'healthmonitor:config {--show : Show current configuration} {--setup : Interactive setup}';
    protected $description = 'Manage Health Monitor configuration';

    public function handle(): int
    {
        if ($this->option('show')) {
            return $this->showConfiguration();
        }

        if ($this->option('setup')) {
            return $this->interactiveSetup();
        }

        $this->info('Health Monitor Configuration Helper');
        $this->line('');
        $this->line('Usage:');
        $this->line('  --show    Show current configuration');
        $this->line('  --setup   Interactive setup');
        $this->line('');

        return 0;
    }

    private function showConfiguration(): int
    {
        $this->info('Current Health Monitor Configuration:');
        $this->line('');

        // Telegram Configuration
        $this->line('📱 Telegram:');
        $this->line('  Enabled: ' . (config('healthmonitor.notifications.telegram.enabled') ? 'Yes' : 'No'));
        $this->line('  Bot Token: ' . (config('healthmonitor.notifications.telegram.bot_token') ? 'Set' : 'Not set'));
        $this->line('  Chat ID: ' . (config('healthmonitor.notifications.telegram.chat_id') ?: 'Not set'));

        if (config('healthmonitor.notifications.telegram.chat_id') &&
            !is_numeric(config('healthmonitor.notifications.telegram.chat_id')) &&
            !str_starts_with(config('healthmonitor.notifications.telegram.chat_id'), '@')) {
            $this->line('  ⚠️  Chat ID format is invalid (should be numeric or @username)');
        }
        $this->line('');

        // Discord Configuration
        $this->line('💬 Discord:');
        $this->line('  Enabled: ' . (config('healthmonitor.notifications.discord.enabled') ? 'Yes' : 'No'));
        $this->line('  Webhook URL: ' . (config('healthmonitor.notifications.discord.webhook_url') ?: 'Not set'));

        if (config('healthmonitor.notifications.discord.webhook_url') &&
            config('healthmonitor.notifications.discord.webhook_url') === 'your_webhook_url') {
            $this->line('  ⚠️  Webhook URL is still set to placeholder value');
        }
        $this->line('');

        // Module Status
        $this->line('🔧 Module:');
        $this->line('  Enabled: ' . (config('healthmonitor.enabled') ? 'Yes' : 'No'));
        $this->line('  Error Monitoring: ' . (config('healthmonitor.error_monitoring.enabled') ? 'Yes' : 'No'));
        $this->line('');

        return 0;
    }

    private function interactiveSetup(): int
    {
        $this->info('Health Monitor Interactive Setup');
        $this->line('This will help you configure the Health Monitor module.');
        $this->line('');

        // Telegram Setup
        if ($this->confirm('Do you want to configure Telegram notifications?', false)) {
            $this->setupTelegram();
        }

        // Discord Setup
        if ($this->confirm('Do you want to configure Discord notifications?', false)) {
            $this->setupDiscord();
        }

        $this->line('');
        $this->info('Setup complete! You can now test your configuration with:');
        $this->line('php artisan healthmonitor:test-notification');
        $this->line('');

        return 0;
    }

    private function setupTelegram(): void
    {
        $this->line('');
        $this->info('📱 Telegram Setup');
        $this->line('');

        $this->line('To get your Telegram bot token:');
        $this->line('1. Message @BotFather on Telegram');
        $this->line('2. Send /newbot');
        $this->line('3. Follow the instructions to create a bot');
        $this->line('4. Copy the bot token');
        $this->line('');

        $botToken = $this->ask('Enter your Telegram bot token');
        if (empty($botToken)) {
            $this->warn('Bot token is required for Telegram notifications');
            return;
        }

        $this->line('');
        $this->line('To get your Chat ID:');
        $this->line('1. Add your bot to a group or start a chat with it');
        $this->line('2. Send a message to the bot');
        $this->line('3. Visit: https://api.telegram.org/bot' . $botToken . '/getUpdates');
        $this->line('4. Look for "chat":{"id":123456789} in the response');
        $this->line('5. Use the numeric ID or @username');
        $this->line('');

        $chatId = $this->ask('Enter your Telegram Chat ID (numeric or @username)');
        if (empty($chatId)) {
            $this->warn('Chat ID is required for Telegram notifications');
            return;
        }

        $this->line('');
        $this->info('Telegram configuration:');
        $this->line('Bot Token: ' . substr($botToken, 0, 10) . '...');
        $this->line('Chat ID: ' . $chatId);
        $this->line('');

        if ($this->confirm('Save this configuration?', true)) {
            $this->updateEnvFile([
                'HEALTH_MONITOR_TELEGRAM_ENABLED' => 'true',
                'HEALTH_MONITOR_TELEGRAM_BOT_TOKEN' => $botToken,
                'HEALTH_MONITOR_TELEGRAM_CHAT_ID' => $chatId,
            ]);
            $this->line('✅ Telegram configuration saved!');
        }
    }

    private function setupDiscord(): void
    {
        $this->line('');
        $this->info('💬 Discord Setup');
        $this->line('');

        $this->line('To get your Discord webhook URL:');
        $this->line('1. Go to your Discord server');
        $this->line('2. Right-click on a channel → Edit Channel');
        $this->line('3. Go to Integrations → Webhooks');
        $this->line('4. Click "Create Webhook"');
        $this->line('5. Copy the Webhook URL');
        $this->line('');

        $webhookUrl = $this->ask('Enter your Discord webhook URL');
        if (empty($webhookUrl)) {
            $this->warn('Webhook URL is required for Discord notifications');
            return;
        }

        if (!filter_var($webhookUrl, FILTER_VALIDATE_URL) || !str_contains($webhookUrl, 'discord.com/api/webhooks/')) {
            $this->warn('Invalid webhook URL format. Expected: https://discord.com/api/webhooks/...');
            return;
        }

        $username = $this->ask('Enter bot username (optional)', 'Health Monitor');
        $avatarUrl = $this->ask('Enter avatar URL (optional)');

        $this->line('');
        $this->info('Discord configuration:');
        $this->line('Webhook URL: ' . substr($webhookUrl, 0, 50) . '...');
        $this->line('Username: ' . $username);
        $this->line('Avatar URL: ' . ($avatarUrl ?: 'Not set'));
        $this->line('');

        if ($this->confirm('Save this configuration?', true)) {
            $this->updateEnvFile([
                'HEALTH_MONITOR_DISCORD_ENABLED' => 'true',
                'HEALTH_MONITOR_DISCORD_WEBHOOK_URL' => $webhookUrl,
                'HEALTH_MONITOR_DISCORD_USERNAME' => $username,
                'HEALTH_MONITOR_DISCORD_AVATAR_URL' => $avatarUrl ?: '',
            ]);
            $this->line('✅ Discord configuration saved!');
        }
    }

    private function updateEnvFile(array $config): void
    {
        $envFile = base_path('.env');

        if (!file_exists($envFile)) {
            $this->warn('.env file not found. Please add these variables manually:');
            foreach ($config as $key => $value) {
                $this->line("{$key}={$value}");
            }
            return;
        }

        $envContent = file_get_contents($envFile);

        foreach ($config as $key => $value) {
            $pattern = "/^{$key}=.*$/m";
            $replacement = "{$key}={$value}";

            if (preg_match($pattern, $envContent)) {
                $envContent = preg_replace($pattern, $replacement, $envContent);
            } else {
                $envContent .= "\n{$replacement}";
            }
        }

        file_put_contents($envFile, $envContent);
    }
}
