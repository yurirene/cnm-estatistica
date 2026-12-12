<?php

namespace App\Exceptions;

use App\Services\LogErroService;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<Throwable>>
     */
    protected $dontReport = [
        \Illuminate\Auth\AuthenticationException::class,
        \Illuminate\Auth\Access\AuthorizationException::class,
        \Illuminate\Validation\ValidationException::class,
        \Illuminate\Session\TokenMismatchException::class,
        NotFoundHttpException::class,
        MethodNotAllowedHttpException::class,
        TooManyRequestsHttpException::class,
        DomainException::class,
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
        'antiga_senha',
        'nova_senha',
        'token',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->renderable(function (DomainException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => false,
                    'mensagem' => $e->getMessage(),
                ], 422);
            }

            return redirect()->back()->withInput()->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => $e->getMessage(),
                ],
            ]);
        });
    }

    public function render($request, Throwable $exception)
    {
        try {
            if ($this->deveRegistrarErro($exception)) {
                LogErroService::registrar([
                    'message' => $exception->getMessage(),
                    'line' => $exception->getLine(),
                    'file' => $exception->getFile(),
                    'metodo' => $request->method(),
                    'tipo_erro' => get_class($exception),
                    'IP' => $request->ip(),
                    'uri' => $request->fullUrl(),
                    'body' => json_encode($request->except($this->dontFlash)),
                    'trace' => $exception->getTraceAsString(),
                ]);
            }
        } catch (Throwable $e) {
            Log::error($e->getMessage());
            Log::error($e->getTraceAsString());
        }

        return parent::render($request, $exception);
    }

    /**
     * Evita Telegram/log de ruído: 4xx de cliente, crawlers em método errado, validação etc.
     */
    protected function deveRegistrarErro(Throwable $exception): bool
    {
        if (app()->isLocal()) {
            return false;
        }

        if ($this->shouldntReport($exception)) {
            return false;
        }

        if ($exception instanceof HttpExceptionInterface && $exception->getStatusCode() < 500) {
            return false;
        }

        return true;
    }
}
