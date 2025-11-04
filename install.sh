#!/bin/bash

echo "🚀 Installing Health Monitor Module..."

# Check if we're in a Laravel project
if [ ! -f "artisan" ]; then
    echo "❌ Error: This doesn't appear to be a Laravel project (artisan file not found)"
    exit 1
fi

# Install composer dependencies
echo "📦 Installing composer dependencies..."
composer install --no-dev --optimize-autoloader
if [ $? -ne 0 ]; then
    echo "❌ Error: Failed to install composer dependencies"
    exit 1
fi

# Run migrations
echo "📊 Running migrations..."
php artisan migrate --path=app/Modules/HealthMonitor/Database/Migrations --force

# Seed initial data
echo "🌱 Seeding initial data..."
php artisan db:seed --class=App\\Modules\\HealthMonitor\\Database\\Seeders\\HealthMonitorSeeder

# Clear caches
echo "🧹 Clearing caches..."
php artisan config:clear
php artisan cache:clear
php artisan route:clear

# Test the module
echo "🧪 Testing module installation..."
php artisan healthmonitor:status

echo ""
echo "✅ Health Monitor Module installed successfully!"
echo ""
echo "📋 Next steps:"
echo "1. Configure your notification channels in .env:"
echo "   HEALTH_MONITOR_TELEGRAM_ENABLED=true"
echo "   HEALTH_MONITOR_TELEGRAM_BOT_TOKEN=your_bot_token"
echo "   HEALTH_MONITOR_TELEGRAM_CHAT_ID=your_chat_id"
echo "   HEALTH_MONITOR_DISCORD_ENABLED=true"
echo "   HEALTH_MONITOR_DISCORD_WEBHOOK_URL=your_webhook_url"
echo ""
echo "2. Test notifications:"
echo "   php artisan healthmonitor:test-notification"
echo ""
echo "3. Access the dashboard:"
echo "   /admin/health-monitor"
echo ""
echo "4. API endpoints available at:"
echo "   /api/health-monitor/*"
echo ""
echo "🎉 Happy monitoring!"
