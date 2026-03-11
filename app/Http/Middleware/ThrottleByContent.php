<?php

namespace App\Http\Middleware;

use App\Models\RateLimitHit;
use App\Models\SecurityEvent;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class ThrottleByContent
{
    public function handle(Request $request, Closure $next): Response
    {
        $contentId = $request->input('content_id') ?? $request->route('content')?->id;
        
        if (!$contentId) {
            return $next($request);
        }

        $baseKey = 'content_action:' . $request->ip() . ':' . $contentId;
        $maxAttempts = config('rate_limit.content_action', 30);
        $decayMinutes = 1;

        if (RateLimiter::tooManyAttempts($baseKey, $maxAttempts)) {
            RateLimitHit::create([
                'key' => $baseKey,
                'ip_address' => $request->ip(),
                'user_id' => auth()->id(),
                'content_id' => $contentId,
                'endpoint' => $request->path(),
            ]);

            SecurityEvent::log(
                SecurityEvent::TYPE_RATE_LIMIT,
                SecurityEvent::SEVERITY_WARNING,
                [
                    'content_id' => $contentId,
                    'attempts' => RateLimiter::attempts($baseKey),
                ]
            );

            abort(429, 'Too many requests');
        }

        RateLimiter::hit($baseKey, $decayMinutes * 60);

        return $next($request);
    }
}
