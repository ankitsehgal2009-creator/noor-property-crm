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
        return $next($request);
    }
}
