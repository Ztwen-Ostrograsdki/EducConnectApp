<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class OnlyForDirecteurOrTeachersMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = tenant();

        /**@var \App\Models\User */
        $user = auth('tenant')->user();

        if($user && $user->hasRole('directeur')) return $next($request);

        elseif($user && $user->hasRole('enseignant')) return $next($request);

        else return abort(403);
        
    }
}
