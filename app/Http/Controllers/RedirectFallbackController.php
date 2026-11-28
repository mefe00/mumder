<?php

namespace App\Http\Controllers;

use App\Models\Redirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Last route of the site: sends an old path to its new place, or answers 404.
 *
 * The query string is ignored and a trailing slash does not matter; the rest of the path must match exactly.
 * The fallback route itself only answers GET and HEAD.
 */
class RedirectFallbackController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $redirect = Redirect::query()
            ->where('from_path', Redirect::normalizePath($request->getPathInfo()))
            ->first();

        abort_if($redirect === null, 404);

        // Atomic counter straight on the table: no model events, so hits do not fill the audit log.
        Redirect::query()->toBase()->where('id', $redirect->getKey())
            ->increment('hits', 1, ['last_hit_at' => now()]);

        return redirect()->to($redirect->to_path, $redirect->status_code);
    }
}
