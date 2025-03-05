<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckAdminToken
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {

        if (!Auth::guard('api')->check()) {
            return response()->json([
                'success' => 0,
                'message' => 'Unauthorized. Token is missing or invalid.',
            ], 401);
        }

        $user = Auth::guard('api')->user();
        if ($user->type !== 'admin') {
            return response()->json([
                'success' => 0,
                'message' => 'Access denied. Only admins can access this route.',
            ], 403);
        }

        return $next($request);
    }
}