<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Filament\Auth\MultiFactor\Http\Middleware\EnsureMultiFactorAuthenticationIsEnabled;
use Filament\Facades\Filament;
use Illuminate\Http\Request;

/**
 * Filament evaluates "MFA required" once, at route registration, when no user is logged in,
 * so the requirement cannot be a per-user closure. The panel therefore requires MFA on every
 * page and this middleware lets users who do not need it (editors, viewers) through.
 */
class EnsureMultiFactorIsSetUp extends EnsureMultiFactorAuthenticationIsEnabled
{
    public function handle(Request $request, Closure $next): mixed
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User || ! $user->requiresMultiFactor()) {
            return $next($request);
        }

        return parent::handle($request, $next);
    }
}
