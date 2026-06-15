<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->preferred_language
            ?? session('locale')
            ?? config('app.locale', 'fr');

        if (! in_array($locale, ['fr', 'ar', 'en'], true)) {
            $locale = 'fr';
        }

        App::setLocale($locale);
        session(['locale' => $locale]);

        return $next($request);
    }
}
