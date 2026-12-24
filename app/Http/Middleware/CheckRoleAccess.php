<?php

namespace App\Http\Middleware;

use App\Services\AdminAccessService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckRoleAccess
{
    public function handle(Request $request, Closure $next)
    {
        if (! Auth::check()) {
            return new RedirectResponse(route('login'));
        }

        $user = Auth::user();

        if (! AdminAccessService::userCanAccessPath($user, $request->path())) {
            session()->flash('error', 'شما به این صفحه دسترسی ندارید.');

            return new RedirectResponse(route('403'));
        }

        return $next($request);
    }
}
