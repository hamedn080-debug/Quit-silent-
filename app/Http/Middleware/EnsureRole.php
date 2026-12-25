<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Usage: ->middleware('role:employee'). Runs after "auth". */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        // A suspended account may still have an open session, so check on every request.
        abort_unless($request->user()?->status === 'active' && in_array($request->user()->role, $roles, true), 403);

        $response = $next($request);
        // On a shared phone the "back" button must not bring the page of the previous person.
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
