<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramService
{
    /**
     * Limite prático do Telegram para sendMessage (4096).
     * Deixamos margem para encoding HTML.
     */
    public const MAX_MESSAGE_LENGTH = 3900;

    public static function sendMessage(string $chatId, string $message): bool
    {
        $token = (string) config('app.telegram_token');

        if ($token === '' || $chatId === '') {
            Log::warning('Telegram não configurado (token ou chat_id vazio).');

            return false;
        }

        try {
            if (mb_strlen($message) > self::MAX_MESSAGE_LENGTH) {
                $message = mb_substr($message, 0, self::MAX_MESSAGE_LENGTH - 20) . "\n…(truncado)";
            }

            $response = Http::timeout(10)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $message,
                'parse_mode' => 'HTML',
                'disable_web_page_preview' => true,
            ]);

            if (! $response->successful()) {
                Log::error('Falha ao enviar mensagem Telegram', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return false;
            }

            return true;
        } catch (\Throwable $th) {
            Log::error('Falha ao enviar mensagem Telegram', [
                'message' => $th->getMessage(),
            ]);

            return false;
        }
    }

    public static function chatIdErros(): string
    {
        return (string) config('app.telegram_chat_id', '');
    }

    public static function escape(string $texto): string
    {
        return htmlspecialchars($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
