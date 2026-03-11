<?php

namespace App\Http\Middleware;

use App\Models\SecurityEvent;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifySignedMediaUrl
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->hasValidSignature()) {
            SecurityEvent::log(
                SecurityEvent::TYPE_SIGNATURE_FAILED,
                SecurityEvent::SEVERITY_WARNING,
                [
                    'url' => $request->fullUrl(),
                    'referer' => $request->header('Referer'),
                ]
            );

            abort(403, 'Invalid or expired signature');
        }

        if ($this->isSuspiciousUserAgent($request)) {
            SecurityEvent::log(
                SecurityEvent::TYPE_SUSPICIOUS_CRAWL,
                SecurityEvent::SEVERITY_WARNING,
                [
                    'url' => $request->fullUrl(),
                    'user_agent' => $request->userAgent(),
                ]
            );

            abort(403, 'Automated access denied');
        }

        if ($this->isDisallowedFetchSite($request)) {
            SecurityEvent::log(
                SecurityEvent::TYPE_UNAUTHORIZED_ACCESS,
                SecurityEvent::SEVERITY_WARNING,
                [
                    'url' => $request->fullUrl(),
                    'sec_fetch_site' => $request->header('Sec-Fetch-Site'),
                ]
            );

            abort(403, 'Cross-site media access denied');
        }

        $allowedOrigins = config('media.signed_url.allowed_origins', []);
        $referer = $request->header('Referer');
        
        if (!empty($allowedOrigins) && $referer) {
            $refererHost = parse_url($referer, PHP_URL_HOST);
            $appHost = parse_url(config('app.url'), PHP_URL_HOST);
            
            if ($refererHost !== $appHost && !in_array($refererHost, $allowedOrigins)) {
                SecurityEvent::log(
                    SecurityEvent::TYPE_UNAUTHORIZED_ACCESS,
                    SecurityEvent::SEVERITY_WARNING,
                    [
                        'url' => $request->fullUrl(),
                        'referer' => $referer,
                        'referer_host' => $refererHost,
                    ]
                );

                abort(403, 'Access denied from this origin');
            }
        }

        return $next($request);
    }

    protected function isSuspiciousUserAgent(Request $request): bool
    {
        if (!config('media.protection.block_suspicious_bots', true)) {
            return false;
        }

        $userAgent = strtolower((string) $request->userAgent());

        if ($userAgent === '') {
            return false;
        }

        foreach (config('media.protection.suspicious_user_agents', []) as $needle) {
            if (str_contains($userAgent, strtolower($needle))) {
                return true;
            }
        }

        return false;
    }

    protected function isDisallowedFetchSite(Request $request): bool
    {
        $fetchSite = strtolower((string) $request->header('Sec-Fetch-Site'));

        if ($fetchSite === '') {
            return false;
        }

        return !in_array(
            $fetchSite,
            config('media.protection.allowed_fetch_sites', ['same-origin', 'same-site', 'none']),
            true
        );
    }
}
