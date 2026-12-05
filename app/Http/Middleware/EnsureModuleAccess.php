<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware: module:products — only users given that area can open it.
 */
class EnsureModuleAccess
{
    public function handle(Request $request, Closure $next, string ...$modules): Response
    {
        $user = $request->user();

        foreach ($modules as $module) {
            if ($user && $user->canAccess($module)) {
                return $next($request);
            }
        }

        abort(403, 'You do not have access to this area. Ask the owner to give you access.');
    }
}
