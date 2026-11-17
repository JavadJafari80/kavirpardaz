<?php

namespace App\Http\Middleware;

use App\Services\AdminAccessService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckRoleAccess
{
    public function handle(Request $request, Closure $next)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        if (! AdminAccessService::userCanAccessPath($user, $request->path())) {
            return redirect()->route('403')->with(
                'error',
                'شما به این صفحه دسترسی ندارید.'
            );
        }

        return $next($request);
    }
}
