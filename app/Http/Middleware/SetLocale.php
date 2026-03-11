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
        $locale = $request->route('locale');
        $supportedLocales = array_keys(config('app.supported_locales', []));

        if (!$locale || !in_array($locale, $supportedLocales)) {
            $locale = config('app.default_locale', 'zh-hans');
        }

        App::setLocale($locale);

        $request->merge(['current_locale' => $locale]);

        view()->share('currentLocale', $locale);
        view()->share('supportedLocales', config('app.supported_locales', []));

        return $next($request);
    }
}
