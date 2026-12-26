<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocaleMiddleware;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    /**
     * Change the language of the UI. The choice is stored in a cookie and,
     * for logged-in users, in their account.
     */
    public function update(Request $request)
    {
        $data = $request->validate([
            'locale' => ['required', 'string', Rule::in(array_keys(config('app.available_locales')))],
        ]);

        if ($user = $request->user()) {
            $user->forceFill(['locale' => $data['locale']])->save();
        }

        return back()->withCookie(cookie()->forever(SetLocaleMiddleware::COOKIE_NAME, $data['locale']));
    }
}
