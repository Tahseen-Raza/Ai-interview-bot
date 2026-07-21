<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        // user logged in hai?
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        // yahan apni condition rakho: users table me 'role' = 'admin'
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Only admins can access this page.');
        }

        return $next($request);
    }
}
