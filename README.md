# Health Monitor Module for Modulas

A comprehensive health monitoring module for Laravel applications with Telegram and Discord notifications. This module is designed to work with [Modulas](https://github.com/faysal0x1/modulas) - a powerful Laravel module management system.

## Features

- **Real-time Health Checks**: Monitor database, cache, queue, storage, memory, and disk space
- **HTTP Error Monitoring**: Automatically detect and alert on 404, 500, 419, and other HTTP errors
- **Multi-channel Notifications**: Send alerts via Telegram and Discord
- **Metrics Collection**: Track system performance metrics over time
- **Alert Management**: Configurable alert levels and cooldown periods
- **Data Retention**: Automatic cleanup of old data
- **RESTful API**: Complete API for monitoring and management
- **Scheduled Tasks**: Automatic health checks and cleanup
- **Modulas Integration**: Seamlessly integrates with Modulas module management system

## Installation

### Via Composer

```bash
composer require pencilbox/healthmonitor-module
```

### Publish Assets

```bash
# Publish config
php artisan vendor:publish --tag=healthmonitor-config

# Publish migrations
php artisan vendor:publish --tag=healthmonitor-migrations

# Optional: Publish to app/Modules for development
php artisan vendor:publish --tag=healthmonitor-module
```

### Run Migrations

```bash
php artisan migrate
```

### Install Module

```bash
php artisan healthmonitor:install
```

## Configuration

The module automatically registers with Modulas using the package namespace `pencilbox/healthmonitor-module:healthmonitor`.

### Environment Variables

Add the following to your `.env` file:

```env
# Modulas Module Configuration
HEALTH_MONITOR_MODULE_ENABLED=true
HEALTH_MONITOR_MODULE_AUTO_REGISTER=true

# Health Monitor Settings
HEALTH_MONITOR_ENABLED=true

# Telegram Configuration
HEALTH_MONITOR_TELEGRAM_ENABLED=true
HEALTH_MONITOR_TELEGRAM_BOT_TOKEN=your_bot_token
HEALTH_MONITOR_TELEGRAM_CHAT_ID=your_chat_id

# Discord Configuration
HEALTH_MONITOR_DISCORD_ENABLED=true
HEALTH_MONITOR_DISCORD_WEBHOOK_URL=your_webhook_url
HEALTH_MONITOR_DISCORD_USERNAME=Health Monitor
HEALTH_MONITOR_DISCORD_AVATAR_URL=optional_avatar_url

# Error Monitoring Configuration
HEALTH_MONITOR_ERROR_MONITORING_ENABLED=true
```

### Modulas Configuration

The module will automatically appear in `config/modules.php`:

```php
'pencilbox/healthmonitor-module:healthmonitor' => [
    'package' => 'pencilbox/healthmonitor-module',
    'module_key' => 'healthmonitor',
    'enabled' => env('HEALTH_MONITOR_MODULE_ENABLED', true),
    'auto_register' => env('HEALTH_MONITOR_MODULE_AUTO_REGISTER', true),
    // ... other settings
],
```

You can manage it via Modulas commands:

```bash
# List modules
php artisan module:manage list

# Enable/Disable
php artisan module:manage enable pencilbox/healthmonitor-module:healthmonitor
php artisan module:manage disable pencilbox/healthmonitor-module:healthmonitor

# Status
php artisan module:manage status
```

## Usage

### Using the Facade

```php
use Pencilbox\HealthMonitor\Facades\HealthMonitor;

// Perform basic health check
$health = HealthMonitor::performCheck('basic');

// Perform detailed health check
$health = HealthMonitor::performCheck('detailed');

// Get health overview
$overview = HealthMonitor::getHealthOverview();

// Send alert
HealthMonitor::sendAlert('System is running normally', 'info');
```

### Using the Service

```php
use Pencilbox\HealthMonitor\Services\HealthMonitorService;

$healthMonitor = app(HealthMonitorService::class);
$healthMonitor->performCheck('basic');
```

## Commands

- `php artisan healthmonitor:install` - Install the module
- `php artisan healthmonitor:status` - Show module status
- `php artisan healthmonitor:test-notification` - Test notifications
- `php artisan healthmonitor:test-error` - Test error monitoring
- `php artisan healthmonitor:cleanup` - Clean up old data
- `php artisan healthmonitor:config` - Show configuration

## API Endpoints

- `GET /api/health-monitor/status` - Get module status
- `GET /api/health-monitor/health` - Get current health overview
- `GET /api/health-monitor/metrics` - Get recent metrics
- `GET /api/health-monitor/history` - Get health check history
- `GET /api/health-monitor/alerts` - Get alert history
- `POST /api/health-monitor/test-notification` - Test notifications
- `POST /api/health-monitor/cleanup` - Clean up old data

## Health Checks

### Basic Checks (every minute)
- **Database**: Connection and response time
- **Cache**: Read/write functionality
- **Memory**: Usage percentage
- **Disk Space**: Available space

### Detailed Checks (every 5 minutes)
- **Queue**: Pending job count
- **Storage**: File system operations
- **Response Time**: Application performance

## Error Monitoring

The module automatically monitors HTTP errors and sends alerts:

- **404**: Not Found
- **500**: Internal Server Error
- **419**: CSRF Token Mismatch
- **403**: Forbidden
- **401**: Unauthorized
- **429**: Too Many Requests

## Package Structure

```
pencilbox/healthmonitor-module/
├── src/
│   ├── Providers/
│   │   └── HealthMonitorServiceProvider.php
│   ├── Services/
│   ├── Models/
│   ├── Console/
│   ├── Http/
│   └── Facades/
├── config/
│   └── healthmonitor.php
├── database/
│   └── migrations/
└── composer.json
```

## Requirements

- PHP ^8.3
- Laravel ^11.0 || ^12.0
- Modulas ^1.0
- Guzzle HTTP ^7.0
- Telegram Bot API (optional)
- Discord Webhook (optional)

## License

MIT License - see LICENSE file for details.

## Support

For issues and questions, please visit the [GitHub repository](https://github.com/pencilbox/healthmonitor-module).
