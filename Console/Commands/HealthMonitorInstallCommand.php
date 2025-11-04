<?php

namespace App\Modules\HealthMonitor\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class HealthMonitorInstallCommand extends Command
{
    protected $signature = 'healthmonitor:install {--fresh : Run migrations fresh}';
    protected $description = 'Install the Health Monitor module';

    public function handle(): int
    {
        $this->info('Installing Health Monitor module...');

        // Install composer dependencies
        $this->info('Installing composer dependencies...');
        $exitCode = $this->runComposerInstall();

        if ($exitCode !== 0) {
            $this->error('Failed to install composer dependencies. Please run: composer install');
            return 1;
        }

        // Run migrations
        if ($this->option('fresh')) {
            $this->info('Running fresh migrations...');
            Artisan::call('migrate:fresh', [
                '--path' => 'app/Modules/HealthMonitor/Database/Migrations',
                '--force' => true,
            ]);
        } else {
            $this->info('Running migrations...');
            Artisan::call('migrate', [
                '--path' => 'app/Modules/HealthMonitor/Database/Migrations',
                '--force' => true,
            ]);
        }

        $this->info('✅ Health Monitor module installed successfully!');
        $this->line('');
        $this->line('Next steps:');
        $this->line('1. Configure your notification channels in .env:');
        $this->line('   HEALTH_MONITOR_TELEGRAM_ENABLED=true');
        $this->line('   HEALTH_MONITOR_TELEGRAM_BOT_TOKEN=your_bot_token');
        $this->line('   HEALTH_MONITOR_TELEGRAM_CHAT_ID=your_chat_id');
        $this->line('   HEALTH_MONITOR_DISCORD_ENABLED=true');
        $this->line('   HEALTH_MONITOR_DISCORD_WEBHOOK_URL=your_webhook_url');
        $this->line('');
        $this->line('2. Test notifications:');
        $this->line('   php artisan healthmonitor:test-notification');
        $this->line('');
        $this->line('3. Check status:');
        $this->line('   php artisan healthmonitor:status');

        return 0;
    }

    /**
     * Run composer install in the project root
     */
    private function runComposerInstall(): int
    {
        $command = 'composer install --no-dev --optimize-autoloader';

        $this->line("Running: {$command}");

        $output = [];
        $exitCode = 0;

        exec($command . ' 2>&1', $output, $exitCode);

        if ($exitCode === 0) {
            $this->line('✅ Composer dependencies installed successfully');
        } else {
            $this->error('❌ Composer install failed:');
            foreach ($output as $line) {
                $this->line($line);
            }
        }

        return $exitCode;
    }
}
