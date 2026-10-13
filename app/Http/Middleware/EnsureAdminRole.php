<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Restricts user management to full administrators (editors manage content only). */
class EnsureAdminRole
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->role !== 'admin') {
            return redirect()->route('admin.dashboard')->with('error', 'Only administrators can manage users.');
        }
        return $next($request);
    }
}
