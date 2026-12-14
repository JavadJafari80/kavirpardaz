<?php

namespace Packages\Education\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureEducationEnabled
{
    public function handle(Request $request, Closure $next)
    {
        if (! config('education.enabled')) {
            abort(404);
        }

        return $next($request);
    }
}
