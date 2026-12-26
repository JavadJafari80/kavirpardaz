<?php

namespace App\Http\Middleware;

use App\Support\OutputLeakCleaner;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DiscardLeakedOutput
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        OutputLeakCleaner::discardWhitespace();

        return $response;
    }
}
