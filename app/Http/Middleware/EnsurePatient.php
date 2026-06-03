<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePatient
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->role !== 'patient') {
            abort(403, 'Patient access required');
        }

        return $next($request);
    }
}
