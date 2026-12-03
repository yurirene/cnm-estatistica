<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Throwable;

class LogErroService
{
    /**
     * Registra detalhe técnico de uma exceção (para suporte).
     * Usar sempre que a UI mostrar mensagem genérica ao usuário.
     */
    public static function registrarExcecao(Throwable $th, array $extra = []): void
    {
        self::registrar(array_merge([
            'message' => $th->getMessage(),
            'line' => $th->getLine(),
            'file' => $th->getFile(),
            'tipo_erro' => get_class($th)
        ], $extra));
    }

    public static function registrar(array $informacoes): void
    {
        try {
            Log::notice('Erro Lançado', [
                'user_id' => auth()->id() ?? null,
                'log' => $informacoes,
            ]);

            if (! self::deveNotificarTelegram()) {
                return;
            }

            if (isset($informacoes['trace'])) {
                unset($informacoes['trace']);
            }

            self::sendTelegram($informacoes);
        } catch (Throwable $th) {
            Log::error('ERRO AO REGISTRAR LOG DE ERRO', [
                'message' => $th->getMessage(),
                'line' => $th->getLine(),
                'file' => $th->getFile(),
            ]);
        }
    }

    public static function sendTelegram(array $informacoes): void
    {
        try {
            $chatId = TelegramService::chatIdErros();
            if ($chatId === '') {
                Log::warning('TELEGRAM_BOT_API_CHAT_ID não configurado; erro não notificado.');

                return;
            }

            $usuarioLogado = auth()->user()->email
                ?? session()->get('ultimo_usuario')
                ?? 'Não encontrado';

            $app = config('app.name', 'CNM');
            $env = config('app.env', 'unknown');
            $uri = request()?->fullUrl() ?? '-';
            $metodo = request()?->method() ?? '-';

            $linhas = [
                '<b>ERRO NA PLATAFORMA</b>',
                '',
                '<b>App:</b> ' . TelegramService::escape((string) $app) . ' (' . TelegramService::escape((string) $env) . ')',
                '<b>Quando:</b> ' . date('d/m/Y H:i:s'),
                '<b>Usuário:</b> ' . TelegramService::escape((string) $usuarioLogado),
                '<b>HTTP:</b> ' . TelegramService::escape($metodo . ' ' . $uri),
            ];

            $camposPrioritarios = ['tipo_erro', 'message', 'file', 'line', 'modulo'];
            foreach ($camposPrioritarios as $campo) {
                if (! array_key_exists($campo, $informacoes)) {
                    continue;
                }
                $linhas[] = '<b>' . TelegramService::escape(ucfirst($campo)) . ':</b> '
                    . TelegramService::escape(self::valorParaTexto($informacoes[$campo]));
            }

            foreach ($informacoes as $campo => $info) {
                if (in_array($campo, [...$camposPrioritarios, 'trace'], true)) {
                    continue;
                }
                $linhas[] = '<b>' . TelegramService::escape(ucfirst((string) $campo)) . ':</b> '
                    . TelegramService::escape(self::valorParaTexto($info));
            }

            if (! empty($informacoes['trace'])) {
                $trace = self::valorParaTexto($informacoes['trace']);
                $trace = mb_substr($trace, 0, 1200);
                $linhas[] = '';
                $linhas[] = '<b>Trace (resumo):</b>';
                $linhas[] = '<pre>' . TelegramService::escape($trace) . '</pre>';
            }

            TelegramService::sendMessage($chatId, implode("\n", $linhas));
        } catch (Throwable $th) {
            Log::error([
                'title' => 'ERRO AO REGISTRAR LOG DE ERRO PELO TELEGRAM',
                'message' => $th->getMessage(),
                'line' => $th->getLine(),
                'file' => $th->getFile(),
            ]);
        }
    }

    private static function deveNotificarTelegram(): bool
    {
        if (! config('app.telegram_erros_enabled', true)) {
            return false;
        }

        // Em local só notifica se explicitamente habilitado.
        if (app()->isLocal() && ! config('app.telegram_erros_em_local', false)) {
            return false;
        }

        return TelegramService::chatIdErros() !== ''
            && (string) config('app.telegram_token') !== '';
    }

    private static function valorParaTexto(mixed $valor): string
    {
        if (is_null($valor)) {
            return '';
        }

        if (is_bool($valor)) {
            return $valor ? 'true' : 'false';
        }

        if (is_scalar($valor)) {
            return (string) $valor;
        }

        $json = json_encode($valor, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $json === false ? '[nao-serializavel]' : $json;
    }
}
