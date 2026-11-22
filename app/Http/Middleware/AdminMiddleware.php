<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminMiddleware
{
    /**
     * Only staff accounts (role_type != user) may enter the admin area.
     * Customers, guests, and users without roles are denied.
     *
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        if ($user->isAdmin()) {
            return $next($request);
        }

        return redirect('/403')->with('error', 'شما به این صفحه دسترسی ندارید.');
    }
}
