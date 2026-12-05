<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class LocaleMiddleware
{
    public const SUPPORTED = ['en', 'hi'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->hasSession() ? $request->session()->get('locale') : null;

        if (! $locale && $request->user()) {
            $locale = $request->user()->locale;
        }

        if (! $locale) {
            $locale = $request->cookie('salonhub_locale');
        }

        if (! $locale && $request->header('Accept-Language')) {
            $preferred = substr((string) $request->header('Accept-Language'), 0, 2);
            if (in_array($preferred, self::SUPPORTED, true)) {
                $locale = $preferred;
            }
        }

        if (! in_array($locale, self::SUPPORTED, true)) {
            $locale = config('app.locale', 'en');
        }

        App::setLocale($locale);

        return $next($request);
    }
}
