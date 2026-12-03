<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Пропускає далі тільки адміністратора. Стоїть після auth, тому сюди доходить лише той, хто увійшов.
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isAdmin()) {
            abort(403, 'Ця сторінка доступна лише адміністратору.');
        }

        return $next($request);
    }
}
