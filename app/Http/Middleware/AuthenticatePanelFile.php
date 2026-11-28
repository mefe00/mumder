<?php

namespace App\Http\Middleware;

use Filament\Facades\Filament;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Http\Request;

/**
 * The regular "auth" middleware, except that guests are sent to the panel login: the application
 * has no "login" route of its own, so the default redirect would end in a server error.
 */
class AuthenticatePanelFile extends Authenticate
{
    protected function redirectTo(Request $request): ?string
    {
        return $request->expectsJson() ? null : Filament::getPanel('panel')->getLoginUrl();
    }
}
