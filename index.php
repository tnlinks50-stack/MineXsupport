<?php
// index.php

require __DIR__ . '/vendor/autoload.php';

use Longman\TelegramBot\Request;
use Longman\TelegramBot\Telegram;
use Longman\TelegramBot\Entities\ServerResponse;
use Longman\TelegramBot\Exception\TelegramException;

// Load environment variables (e.g., from .env file, though Docker handles this better)
// You would typically use getenv() or $_ENV for production
$bot_api_key = getenv('TELEGRAM_BOT_TOKEN');
$bot_username = getenv('TELEGRAM_BOT_USERNAME'); // Your bot's username (e.g., MySuperBot)
$admin_chat_id = getenv('TELEGRAM_ADMIN_CHAT_ID'); // Your admin chat ID

if (!$bot_api_key || !$bot_username || !$admin_chat_id) {
    error_log("Missing TELEGRAM_BOT_TOKEN, TELEGRAM_BOT_USERNAME, or TELEGRAM_ADMIN_CHAT_ID environment variables.");
    // In a production setup, you might want to exit or handle this more gracefully
}

// Path to log files and other data
$log_path = __DIR__ . '/error.log';
$users_file = __DIR__ . '/users.json'; // Path to users.json

// Initialize the Telegram Bot SDK
try {
    $telegram = new Telegram($bot_api_key, $bot_username);

    // Add commands (examples)
    $telegram->addCommandsPath(__DIR__ . '/commands/'); // You'll create this directory

    // Handle incoming updates
    $server_response = $telegram->handle();

    if ($server_response->isOk()) {
        echo $server_response->getDescription();
    } else {
        error_log("Error: " . $server_response->getDescription());
        echo "Error: " . $server_response->getDescription();
    }

} catch (TelegramException $e) {
    // Log all Telegram errors
    error_log($e->getMessage());
    echo $e->getMessage();
}

/**
 * Helper function to get all users from users.json
 * @return array
 */
function getUsers() {
    global $users_file;
    if (!file_exists($users_file)) {
        return [];
    }
    $content = file_get_contents($users_file);
    if ($content === false) {
        error_log("Failed to read users.json");
        return [];
    }
    $users = json_decode($content, true);
    return is_array($users) ? $users : [];
}

/**
 * Helper function to save users to users.json
 * @param array $users
 * @return bool
 */
function saveUsers(array $users) {
    global $users_file;
    $json_content = json_encode($users, JSON_PRETTY_PRINT);
    if ($json_content === false) {
        error_log("Failed to encode users data to JSON: " . json_last_error_msg());
        return false;
    }
    if (file_put_contents($users_file, $json_content, LOCK_EX) === false) {
        error_log("Failed to write to users.json");
        return false;
    }
    return true;
}

// Example of a simple custom command (you'll place this in commands/start.php)
// This command will save new users to users.json
// It also shows how to send a message to the admin for a new user.