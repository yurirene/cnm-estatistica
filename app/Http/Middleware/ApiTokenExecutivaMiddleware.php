<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ApiTokenExecutivaMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $expectedToken = (string) config('services.executiva.api_token');

        if ($expectedToken === '') {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $authHeader = $request->header('Authorization');

        if (!$authHeader || !preg_match('/Bearer\s+(.+)/', $authHeader, $matches)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $token = $matches[1];

        if (!hash_equals($expectedToken, $token)) {
            return response()->json(['message' => 'Invalid token'], 401);
        }

        return $next($request);
    }
}
