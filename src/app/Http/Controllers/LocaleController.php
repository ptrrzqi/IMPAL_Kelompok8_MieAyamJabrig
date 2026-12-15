<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;

class LocaleController extends Controller
{
    public function switch(string $locale): RedirectResponse
    {
        if (! in_array($locale, SetLocale::SUPPORTED_LOCALES, true)) {
            abort(400);
        }

        session(['locale' => $locale]);

        return back()->withCookie(cookie('lms_locale', $locale, 60 * 24 * 365));
    }
}
