<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pages seen while logged in must not be kept by the browser. On a shared or
 * borrowed phone, pressing Back after logging out (or after Quick exit) should
 * not bring a journal or a chat back from the browser's memory.
 */
class PrivatePages
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->user() && ! $response->headers->hasCacheControlDirective('public')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
