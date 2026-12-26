<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Determines the locale of the current request:
 * 1. the locale stored in the account of the logged-in user
 * 2. the locale stored in the cookie
 * 3. the default locale of the application
 */
class SetLocaleMiddleware
{
    public const COOKIE_NAME = 'locale';

    public function handle(Request $request, Closure $next)
    {
        $available = array_keys(config('app.available_locales'));
        $user = $request->user();
        $cookieLocale = $request->cookie(self::COOKIE_NAME);

        $locale = null;
        if ($user && in_array($user->locale, $available, true)) {
            $locale = $user->locale;
        } elseif (in_array($cookieLocale, $available, true)) {
            $locale = $cookieLocale;

            // take over the locale chosen before login into the account
            if ($user && empty($user->locale)) {
                $user->forceFill(['locale' => $locale])->save();
            }
        }

        if ($locale !== null) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
