<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AccessToAnalyticDashboard
{
    /**
     * DASHBOARD SWITCH (added 29-12-2026): users allowed to see the analytic dashboard
     * (rule "view-analytics-dashboard" in AppServiceProvider) are sent there from the old
     * /filldart-dashboard. Everyone else (e.g. trainers) still gets the old dashboard.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->can('view-analytics-dashboard')) {
            return redirect()->route('filldart.analytic-dashboard.preview');
        }

        return $next($request);
    }
}
