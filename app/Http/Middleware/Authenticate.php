<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    protected function authenticate($request, array $guards)
    {
        parent::authenticate($request, $guards);
        $user = $request->user();
        if ($request->hasSession() && ($user->locked || (int) $user->access_version !== (int) $request->session()->get('access_version', 0))) {
            $this->auth->guard()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $this->unauthenticated($request, $guards);
        }
    }

    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
    protected function redirectTo(Request $request): ?string
    {
        return $request->expectsJson() ? null : route('login');
    }
}
