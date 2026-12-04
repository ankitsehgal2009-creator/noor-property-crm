<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $locale = $request->user()?->locale ?? $request->session()->get('locale') ?? Setting::get('default_locale', 'en');
        app()->setLocale(in_array($locale, ['en', 'hi'], true) ? $locale : 'en');
        app('translator')->setLoaded([]); // a broker's wording must never carry over to another request
        \App\Support\Branding::applyTextOverrides(app()->getLocale());
        return $next($request);
    }
}
