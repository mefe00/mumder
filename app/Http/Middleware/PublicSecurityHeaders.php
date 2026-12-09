<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response as ViewResponse;
use Symfony\Component\HttpFoundation\Response;

class PublicSecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if (! app()->environment('production', 'staging')) {
            return $response;
        }

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        if (! $response->headers->has('Referrer-Policy')) {
            $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }
        if (str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')
            && ! $request->is('panel', 'panel/*', 'livewire/*', 'livewire-*')) {
            $view = $response instanceof ViewResponse ? $response->getOriginalContent() : null;
            $includesMap = $view instanceof View && $view->name() === 'pages.page.contact';
            $editorPreview = $request->routeIs('visual-editor.preview');

            $response->headers->set('Content-Security-Policy', implode('; ', [
                "default-src 'self'",
                "script-src 'self'",
                "style-src 'self' 'unsafe-inline'",
                "img-src 'self' data: https:",
                "object-src 'none'",
                "base-uri 'self'",
                $editorPreview ? "frame-ancestors 'self'" : "frame-ancestors 'none'",
                ...($includesMap ? ['frame-src https://www.google.com/maps/embed'] : []),
                "form-action 'self'",
            ]));
        }

        return $response;
    }
}
