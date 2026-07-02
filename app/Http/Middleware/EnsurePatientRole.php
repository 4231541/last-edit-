<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards /patient/* routes — only users with role='patient' may enter.
 * All other authenticated users are redirected to their own dashboard.
 */
class EnsurePatientRole
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->role !== 'patient') {
            return redirect()->route('dashboard')
                ->with('error', 'This area is for patients only.');
        }

        return $next($request);
    }
}
