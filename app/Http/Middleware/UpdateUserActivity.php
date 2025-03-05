<?php

namespace App\Http\Middleware;

use App\Models\UserDevice;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class UpdateUserActivity
{

    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();
            $deviceId = $request->header('Device-ID');

            if ($deviceId) {
                UserDevice::where('user_id', $user->id)
                    ->where('device_id', $deviceId)
                    ->update(['last_activity' => now()]);
            }
        }

        return $next($request);
    }
}
