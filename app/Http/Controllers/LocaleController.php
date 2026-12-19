<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocaleMiddleware;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        if (in_array($locale, SetLocaleMiddleware::SUPPORTED_LOCALES, true)) {
            $request->session()->put('locale', $locale);
        }

        return back();
    }
}
