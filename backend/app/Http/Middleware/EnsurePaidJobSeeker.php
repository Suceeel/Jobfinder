<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePaidJobSeeker
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || $user->role !== 'job_seeker' || ! $user->is_paid || $user->status !== 'active') {
            return response()->json(['message' => 'Payment required.'], 402);
        }

        return $next($request);
    }
}
