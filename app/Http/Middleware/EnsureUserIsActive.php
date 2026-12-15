<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends signed-in users who are not ACTIVE (pending approval or blocked) to their
 * information page. The user row is already loaded by the auth guard, so this costs no query.
 */
class EnsureUserIsActive
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user !== null && ! $user->isActive()) {
            return redirect()->route($user->status->homeRouteName());
        }

        return $next($request);
    }
}
