<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetAdminLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->isAdminRequest($request)) {
            App::setLocale('en');
            view()->share('currentLocale', 'en');
        }

        return $next($request);
    }

    private function isAdminRequest(Request $request): bool
    {
        if ($request->is('admin') || $request->is('admin/*')) {
            return true;
        }

        if ($request->is('filament/*')) {
            return true;
        }

        if ($request->is('livewire/*')) {
            $referer = (string) $request->headers->get('referer', '');
            return str_contains($referer, '/admin');
        }

        return false;
    }
}
