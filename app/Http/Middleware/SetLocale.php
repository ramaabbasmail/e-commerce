<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{

    public function handle($request, Closure $next)
    {
        $supportedLanguages = ['en', 'nl', 'ar'];
        $locale = $request->header('Accept-Language', 'en');

        if (!in_array($locale, $supportedLanguages)) {
            $locale = 'en';
        }
        app()->setLocale($locale);

        return $next($request);
    }
}
