<?php

namespace Packages\Marketing\Http\Middleware;

use Packages\Marketing\Models\MarketerProfile;
use Closure;
use Illuminate\Http\Request;

class EnsureApprovedMarketer
{
    /**
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        $profile = $user->marketerProfile;
        if (! $profile) {
            return redirect()->route('affiliate', ['apply' => 1])
                ->with('error', 'ابتدا درخواست همکاری در فروش را ثبت کنید.');
        }

        if ($profile->canAccessOperationalPanel()) {
            return $next($request);
        }

        // Pre-activation workflow pages live under affiliate.*; never grant operational routes.
        return redirect()->route('affiliate.pending')
            ->with('error', 'حساب بازاریابی شما هنوز فعال نشده است: '.$profile->statusLabel());
    }
}
