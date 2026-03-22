<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

class SetLocale
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        $preferred = $request->user()?->language;
        $locale = in_array($preferred, ['en', 'es'], true)
            ? $preferred
            : config('app.locale', 'en');

        App::setLocale($locale);

        return $next($request);
    }
}

