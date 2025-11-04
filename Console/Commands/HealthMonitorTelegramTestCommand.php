<?php

namespace App\Modules\HealthMonitor\Console\Commands;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class HealthMonitorTelegramTestCommand extends Command
{
    protected $signature = 'healthmonitor:test-telegram {--chat-id= : Test with specific chat ID}';
    protected $description = 'Test Telegram bot configuration and get chat information';

    public function handle(): int
    {
        $botToken = config('healthmonitor.notifications.telegram.bot_token');
        $chatId = $this->option('chat-id') ?? config('healthmonitor.notifications.telegram.chat_id');

        if (empty($botToken)) {
            $this->error('Bot token is not configured');
            return 1;
        }

        if (empty($chatId)) {
            $this->error('Chat ID is not configured');
            return 1;
        }

        $this->info('Testing Telegram Bot Configuration');
        $this->line('Bot Token: ' . substr($botToken, 0, 10) . '...');
        $this->line('Chat ID: ' . $chatId);
        $this->line('');

        $client = new Client();

        // Test 1: Get bot information
        $this->info('1. Testing bot information...');
        try {
            $response = $client->get("https://api.telegram.org/bot{$botToken}/getMe");
            $data = json_decode($response->getBody()->getContents(), true);

            if ($data['ok']) {
                $bot = $data['result'];
                $this->line('✅ Bot is valid');
                $this->line('   Username: @' . $bot['username']);
                $this->line('   First Name: ' . $bot['first_name']);
                $this->line('   Can Join Groups: ' . ($bot['can_join_groups'] ? 'Yes' : 'No'));
                $this->line('   Can Read All Group Messages: ' . ($bot['can_read_all_group_messages'] ? 'Yes' : 'No'));
            } else {
                $this->error('❌ Bot token is invalid: ' . $data['description']);
                return 1;
            }
        } catch (GuzzleException $e) {
            $this->error('❌ Failed to get bot information: ' . $e->getMessage());
            return 1;
        }

        $this->line('');

        // Test 2: Get updates to see available chats
        $this->info('2. Checking recent updates...');
        try {
            $response = $client->get("https://api.telegram.org/bot{$botToken}/getUpdates");
            $data = json_decode($response->getBody()->getContents(), true);

            if ($data['ok']) {
                $updates = $data['result'];
                $this->line('✅ Found ' . count($updates) . ' recent updates');

                if (empty($updates)) {
                    $this->warn('⚠️  No recent updates found. Make sure to:');
                    $this->line('   1. Start a chat with your bot (@' . $bot['username'] . ')');
                    $this->line('   2. Send a message to the bot');
                    $this->line('   3. Or add the bot to a group and send a message');
                } else {
                    $this->line('Available chats:');
                    $chats = [];
                    foreach ($updates as $update) {
                        if (isset($update['message']['chat'])) {
                            $chat = $update['message']['chat'];
                            $chatId = $chat['id'];
                            $chatType = $chat['type'];
                            $chatTitle = $chat['title'] ?? $chat['first_name'] ?? $chat['username'] ?? 'Unknown';

                            if (!isset($chats[$chatId])) {
                                $chats[$chatId] = [
                                    'id' => $chatId,
                                    'type' => $chatType,
                                    'title' => $chatTitle,
                                    'username' => $chat['username'] ?? null
                                ];
                            }
                        }
                    }

                    foreach ($chats as $chat) {
                        $this->line('   ID: ' . $chat['id'] . ' | Type: ' . $chat['type'] . ' | Name: ' . $chat['title']);
                        if ($chat['username']) {
                            $this->line('   Username: @' . $chat['username']);
                        }
                    }
                }
            } else {
                $this->error('❌ Failed to get updates: ' . $data['description']);
            }
        } catch (GuzzleException $e) {
            $this->error('❌ Failed to get updates: ' . $e->getMessage());
        }

        $this->line('');

        // Test 3: Try to send a message
        $this->info('3. Testing message sending...');
        try {
            $message = "🔧 <b>Health Monitor Test</b>\n\n";
            $message .= "✅ This is a test message from the Health Monitor module!\n";
            $message .= "🕐 Time: " . now()->format('Y-m-d H:i:s') . "\n";
            $message .= "🌐 Server: " . config('app.name');

            $response = $client->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                'json' => [
                    'chat_id' => $chatId,
                    'text' => $message,
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => true,
                ],
                'timeout' => 10,
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            if ($data['ok']) {
                $this->line('✅ Test message sent successfully!');
                $this->line('   Message ID: ' . $data['result']['message_id']);
            } else {
                $this->error('❌ Failed to send message: ' . $data['description']);
                $this->line('   Error Code: ' . $data['error_code']);

                if ($data['error_code'] === 400) {
                    $this->line('');
                    $this->warn('Common solutions for "Bad Request" errors:');
                    $this->line('1. Make sure the bot is added to the chat/group');
                    $this->line('2. For groups: Make sure the bot has permission to send messages');
                    $this->line('3. For private chats: Make sure you have started a conversation with the bot');
                    $this->line('4. Check if the chat ID is correct (use numeric ID instead of username)');
                }
            }
        } catch (GuzzleException $e) {
            $this->error('❌ Failed to send message: ' . $e->getMessage());
        }

        $this->line('');
        $this->info('Troubleshooting Tips:');
        $this->line('1. For private chats: Start a conversation with @' . $bot['username']);
        $this->line('2. For groups: Add @' . $bot['username'] . ' to the group and give it admin permissions');
        $this->line('3. Use numeric chat IDs instead of usernames for better reliability');
        $this->line('4. Make sure the bot is not blocked or restricted');

        return 0;
    }
}