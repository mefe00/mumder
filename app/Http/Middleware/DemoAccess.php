<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DemoAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! app()->environment('staging')) {
            return $next($request);
        }

        abort_if($request->is('_onizleme', '_onizleme/*'), 404);

        $username = (string) config('app.demo_username');
        $password = (string) config('app.demo_password');

        if ($username === '' || $password === '') {
            return response('Demo erişimi henüz ayarlanmadı.', 503);
        }

        $response = hash_equals($username, (string) $request->getUser()) && hash_equals($password, (string) $request->getPassword())
            ? $next($request)
            : response('Demo erişimi için giriş yapın.', 401, ['WWW-Authenticate' => 'Basic realm="MUMDER Demo", charset="UTF-8"']);

        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
