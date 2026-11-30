<?php

namespace App\Exceptions;

use App\Services\LogErroService;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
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
            if (
                app()->isLocal()
                || in_array(get_class($exception), $this->dontReport, true)
            ) {
                return parent::render($request, $exception);
            }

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
        } catch (Throwable $e) {
            Log::error($e->getMessage());
            Log::error($e->getTraceAsString());
        }

        return parent::render($request, $exception);
    }
}
