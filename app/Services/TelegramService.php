<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TelegramService
{
    protected ?string $token;

    public function __construct()
    {
        $this->token = config('services.telegram.bot_token');
    }

    protected function http(int $timeout = 10): PendingRequest
    {
        return Http::withOptions([
            'verify' => !app()->isLocal(),
        ])->timeout($timeout);
    }

    public function sendMessage(string $chatId, string $text, array $options = []): bool
    {
        if (empty($this->token)) {
            Log::info('TelegramService (dry-run sendMessage)', ['chat_id' => $chatId, 'text' => $text]);
            return true;
        }

        $payload = array_merge([
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'Markdown',
        ], $options);

        try {
            $response = $this->http(10)->post($this->apiUrl('sendMessage'), $payload);

            if (!$response->successful()) {
                Log::warning('Telegram sendMessage failed', ['status' => $response->status(), 'body' => $response->body()]);
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('Telegram sendMessage exception: ' . $e->getMessage());
            return false;
        }
    }

    public function editMessageText(string $chatId, int $messageId, string $text, array $options = []): bool
    {
        if (empty($this->token)) {
            Log::info('TelegramService (dry-run editMessageText)', ['chat_id' => $chatId, 'text' => $text]);
            return true;
        }

        $payload = array_merge([
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'text' => $text,
            'parse_mode' => 'Markdown',
        ], $options);

        try {
            $response = $this->http(10)->post($this->apiUrl('editMessageText'), $payload);
            return $response->successful();
        } catch (\Throwable $e) {
            Log::error('Telegram editMessageText exception: ' . $e->getMessage());
            return false;
        }
    }

    public function answerCallbackQuery(string $callbackQueryId, ?string $text = null): bool
    {
        if (empty($this->token)) {
            return true;
        }

        $payload = ['callback_query_id' => $callbackQueryId];
        if ($text !== null) {
            $payload['text'] = $text;
        }

        try {
            $response = $this->http(10)->post($this->apiUrl('answerCallbackQuery'), $payload);
            return $response->successful();
        } catch (\Throwable $e) {
            Log::error('Telegram answerCallbackQuery exception: ' . $e->getMessage());
            return false;
        }
    }

    public function sendDocument(string $chatId, string $filename, string $contents, ?string $caption = null): bool
    {
        if (empty($this->token)) {
            Log::info('TelegramService (dry-run sendDocument)', ['chat_id' => $chatId, 'filename' => $filename]);
            return true;
        }

        try {
            $request = $this->http(20)->attach('document', $contents, $filename);

            $data = ['chat_id' => $chatId];
            if ($caption !== null) {
                $data['caption'] = $caption;
            }

            $response = $request->post($this->apiUrl('sendDocument'), $data);

            return $response->successful();
        } catch (\Throwable $e) {
            Log::error('Telegram sendDocument exception: ' . $e->getMessage());
            return false;
        }
    }

    protected function apiUrl(string $method): string
    {
        return "https://api.telegram.org/bot{$this->token}/{$method}";
    }

    public function downloadFileToPublicStorage(string $fileId, string $directory = 'family-proofs'): ?string
    {
        if (empty($this->token)) {
            return null;
        }

        try {
            $meta = $this->http(10)->get($this->apiUrl('getFile'), ['file_id' => $fileId]);
            if (!$meta->successful()) {
                return null;
            }

            $filePath = $meta->json('result.file_path');
            if (!$filePath) {
                return null;
            }

            $fileResponse = $this->http(15)->get("https://api.telegram.org/file/bot{$this->token}/{$filePath}");
            if (!$fileResponse->successful()) {
                return null;
            }

            $ext = pathinfo($filePath, PATHINFO_EXTENSION) ?: 'jpg';
            $storagePath = "{$directory}/" . Str::random(32) . ".{$ext}";
            Storage::disk('public')->put($storagePath, $fileResponse->body());

            return $storagePath;
        } catch (\Throwable $e) {
            Log::error('Telegram downloadFile exception: ' . $e->getMessage());
            return null;
        }
    }
}