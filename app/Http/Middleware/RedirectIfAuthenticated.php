<?php

namespace App\Http\Middleware;

use App\Providers\RouteServiceProvider;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RedirectIfAuthenticated
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string|null  ...$guards
     * @return mixed
     */
    public function handle(Request $request, Closure $next, ...$guards)
    {
        $guards = empty($guards) ? [null] : $guards;

        foreach ($guards as $guard) {
            if (Auth::guard($guard)->check()) {
                //return redirect(RouteServiceProvider::HOME);
                return redirect($this->dashboardFor((int) Auth::guard($guard)->user()->role_id)); // Redirect to the dedicated dashboard.
            }
        }

        if (Auth::guard('sstudent')->check()) {
            return redirect()->route('student.dashboard');
        }

        return $next($request);
    }

    private function dashboardFor(int $roleId): string {
        return match ($roleId) {
            3, 4, 8 => route('filldart.dashboard'),
            10 => route('guest.home'),
            default => route('index'),
        };
    }
}
