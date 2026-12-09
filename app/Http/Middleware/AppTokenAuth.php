<?php

namespace App\Http\Middleware;

use App\Models\AppToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** The Android app signs in with a bearer token (see AppController::login); only admins. */
class AppTokenAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = AppToken::findByPlain($request->bearerToken());
        if (! $token || ! $token->user?->isAdmin()) {
            return response()->json(['message' => 'Niet ingelogd.'], 401);
        }

        if (! $token->last_used_at || $token->last_used_at->lt(now()->subMinutes(5))) {
            $token->forceFill(['last_used_at' => now()])->save();
        }
        Auth::setUser($token->user);
        $request->attributes->set('app_token', $token);

        return $next($request);
    }
}
