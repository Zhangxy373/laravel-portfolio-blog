<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetTheme
{
    public function handle(Request $request, Closure $next): Response
    {
        $theme = $request->cookie('theme', 'system');

        if (!in_array($theme, ['light', 'dark', 'system'])) {
            $theme = 'system';
        }

        view()->share('currentTheme', $theme);

        return $next($request);
    }
}
