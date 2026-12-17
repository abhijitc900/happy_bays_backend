<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiKeyMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('X-API-KEY');

        if ($key !== config('app.API_SECRET_KEY')) {
            return response()->json([
                'success' => false,
                'message' => 'Api Secret Key is not valid. Please provide a valid API key in the request header.',
            ], 401);
        }
        return $next($request);
    }
}
