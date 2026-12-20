<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The drive is only for accounts with a plan that has not run out; the rest are sent to the plan page.
 */
class EnsurePlanIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()->hasActivePlan()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(Response::HTTP_PAYMENT_REQUIRED, 'Tu plan terminó. Actívalo para seguir usando tu drive.');
        }

        return redirect()->route('plan.show');
    }
}
