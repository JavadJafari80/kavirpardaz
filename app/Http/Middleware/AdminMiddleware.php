<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check() && (! Auth::user()->hasRole('user'))) {
            return $next($request);
        }

        return redirect('/403')->with('error', 'شما به این صفحه دسترسی ندارید.');
    }
}
