<?php

namespace Tests\Feature\Security;

use App\Exceptions\Handler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class ClientErrorNotificationTest extends TestCase
{
    public function test_method_not_allowed_is_not_logged_as_erro_lancado(): void
    {
        Log::spy();

        $handler = app(Handler::class);
        $request = Request::create('/logout', 'GET');
        $exception = new MethodNotAllowedHttpException(['POST']);

        $handler->render($request, $exception);

        Log::shouldNotHaveReceived('notice', ['Erro Lançado']);
    }

    public function test_not_found_is_not_logged_as_erro_lancado(): void
    {
        Log::spy();

        $handler = app(Handler::class);
        $request = Request::create('/rota-inexistente', 'GET');
        $exception = new NotFoundHttpException();

        $handler->render($request, $exception);

        Log::shouldNotHaveReceived('notice', ['Erro Lançado']);
    }

    public function test_get_logout_redirects_instead_of_405(): void
    {
        $this->get('/logout')->assertRedirect(route('login'));
    }
}
