<?php

namespace App\Http\Controllers\Concerns;

use App\Exceptions\DomainException;
use App\Services\LogErroService;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Respostas padronizadas (redirect + flash 'mensagem') para controllers.
 * Requer as constantes MSG_SUCESSO e MSG_ERRO (definidas em App\Http\Controllers\Controller).
 */
trait RespondsWithFlash
{
    protected function successRedirect(string $route, ?array $params = []): RedirectResponse
    {
        return redirect()->route($route, $params ?? [])->with([
            'mensagem' => [
                'status' => true,
                'texto' => static::MSG_SUCESSO,
            ],
        ]);
    }

    protected function errorRedirectBack(?string $texto = null): RedirectResponse
    {
        return redirect()->back()->with([
            'mensagem' => [
                'status' => false,
                'texto' => $texto ?? static::MSG_ERRO,
            ],
        ])->withInput();
    }

    /**
     * Trata exceção inesperada: HttpExceptionInterface e DomainException são relançadas;
     * demais são registradas via LogErroService e retornam redirect back com erro.
     */
    protected function handleUnexpected(Throwable $th, ?string $texto = null): RedirectResponse
    {
        if ($th instanceof HttpExceptionInterface || $th instanceof DomainException) {
            throw $th;
        }

        LogErroService::registrarExcecao($th);

        return $this->errorRedirectBack($texto);
    }
}
