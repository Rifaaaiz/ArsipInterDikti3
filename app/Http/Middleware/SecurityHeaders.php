<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    private const PLATFORM_HEADER_STATUSES = [200, 201, 204, 206, 301, 302, 303, 304, 307, 308];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Hilangkan kebocoran versi PHP (expose_php = On) dari response.
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }
        $response->headers->remove('X-Powered-By');

        // nginx `add_header` (without `always`) only covers these statuses; on any other status
        // (404, 419, 500, ...) the platform adds nothing, so the application must set the header.
        $platformHeaders = in_array($response->getStatusCode(), self::PLATFORM_HEADER_STATUSES, true)
            ? array_map('strtolower', config('security.platform_headers', []))
            : [];

        foreach (config('security.headers', []) as $name => $value) {
            if (in_array(strtolower($name), $platformHeaders, true)) {
                continue;
            }
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        // The hosting platform already adds these to every response; drop the copies set
        // by the application (including controllers) so each header is sent only once.
        foreach ($platformHeaders as $name) {
            $response->headers->remove($name);
        }

        $this->applyContentSecurityPolicy($response);

        if (config('security.hsts.enabled') && $request->isSecure()) {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age='.config('security.hsts.max_age').'; includeSubDomains'
            );
        }

        return $response;
    }

    private function applyContentSecurityPolicy(Response $response): void
    {
        if (! config('security.csp.enabled')) {
            return;
        }

        // CSP hanya relevan untuk dokumen HTML; file arsip (PDF, gambar) tidak diberi CSP
        // agar viewer bawaan browser tetap berfungsi.
        $contentType = (string) $response->headers->get('Content-Type', 'text/html');
        if (! str_contains($contentType, 'text/html')) {
            return;
        }

        $nonce = "'nonce-".app('csp.nonce')."'";
        $directives = [];
        foreach (config('security.csp.directives', []) as $directive => $sources) {
            $sources = array_map(fn ($source) => $source === "'nonce'" ? $nonce : $source, (array) $sources);
            $directives[] = trim($directive.' '.implode(' ', $sources));
        }

        if ($reportUri = config('security.csp.report_uri')) {
            $directives[] = 'report-uri '.$reportUri;
        }

        $header = config('security.csp.report_only')
            ? 'Content-Security-Policy-Report-Only'
            : 'Content-Security-Policy';

        $response->headers->set($header, implode('; ', $directives));
    }
}
