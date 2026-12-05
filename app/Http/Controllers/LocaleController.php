<?php

namespace App\Http\Controllers;

use App\Http\Middleware\LocaleMiddleware;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'in:' . implode(',', LocaleMiddleware::SUPPORTED)],
        ]);

        $locale = $validated['locale'];
        $request->session()->put('locale', $locale);

        if ($request->user()) {
            $request->user()->update(['locale' => $locale]);
        }

        return back()->withCookie(cookie('salonhub_locale', $locale, 60 * 24 * 365));
    }
}
