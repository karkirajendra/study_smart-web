<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds baseline security response headers (OWASP Secure Headers).
 *
 * Deliberately conservative: no Content-Security-Policy here because the
 * Inertia/Vite front-ends need a tuned policy — adding a blanket CSP would
 * break inline bootstrap scripts. HSTS is only emitted over HTTPS so local
 * http development is unaffected.
 */
final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = [
            // Clickjacking: this app is never meant to be framed.
            'X-Frame-Options' => 'DENY',
            // MIME-sniffing.
            'X-Content-Type-Options' => 'nosniff',
            // Referrer leakage.
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            // Legacy Adobe cross-domain policy files.
            'X-Permitted-Cross-Domain-Policies' => 'none',
        ];

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        // Force HTTPS for a year once we're actually served over TLS.
        if ($request->isSecure() && ! $response->headers->has('Strict-Transport-Security')) {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains',
            );
        }

        return $response;
    }
}
