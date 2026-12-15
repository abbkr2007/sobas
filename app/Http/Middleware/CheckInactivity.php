<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckInactivity
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Exclude application submission route from inactivity check
        if ($request->is('application-submit')) {
            return $next($request);
        }

        if (Auth::guard('admin')->check() || Auth::guard('web')->check()) {
            $session = $request->session();
            $timeout = config('session.inactivity_timeout', 60) * 60;
            $lastActivityTime = $session->get('last_activity');
            $currentTime = time();

            if ($lastActivityTime && $currentTime - $lastActivityTime > $timeout) {
                Auth::guard('admin')->logout();
                Auth::guard('web')->logout();
                $session->invalidate();
                $session->regenerateToken();

                return redirect()->route('login')->with('message', 'Your session has expired due to inactivity. Please login again.');
            }

            $session->put('last_activity', $currentTime);
        }

        return $next($request);
    }
}
