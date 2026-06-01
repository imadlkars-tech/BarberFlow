<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string  $role
     * @return mixed
     */
    public function handle(Request $request, Closure $next, string $role)
    {
        $user = $request->user();

        if (! $user) {
            Log::debug('auth.role.guest', [
                'required_role' => $role,
                'current_route' => $request->route()?->getName(),
                'path' => $request->path(),
                'decision' => 'redirect_login',
                'redirect_target' => route('login', absolute: false),
            ]);

            return redirect()->guest(route('login'));
        }

        if (! $user->hasValidRole()) {
            Log::warning('auth.role.invalid_role', [
                'user_id' => $user->id,
                'role' => $user->role,
                'required_role' => $role,
                'current_route' => $request->route()?->getName(),
                'path' => $request->path(),
                'decision' => 'abort_403',
            ]);

            abort(403, 'Invalid account role.');
        }

        if ($user->role !== $role) {
            $destination = $user->redirectPath();

            if ($request->getPathInfo() === $destination) {
                Log::warning('auth.role.self_redirect_blocked', [
                    'user_id' => $user->id,
                    'role' => $user->role,
                    'required_role' => $role,
                    'current_route' => $request->route()?->getName(),
                    'path' => $request->path(),
                    'redirect_target' => $destination,
                    'decision' => 'abort_403',
                ]);

                abort(403, 'Invalid role redirect target.');
            }

            Log::info('auth.role.redirect', [
                'user_id' => $user->id,
                'role' => $user->role,
                'required_role' => $role,
                'current_route' => $request->route()?->getName(),
                'path' => $request->path(),
                'redirect_target' => $destination,
                'decision' => 'redirect_role_home',
            ]);

            return redirect()->to($destination);
        }

        Log::debug('auth.role.allow', [
            'user_id' => $user->id,
            'role' => $user->role,
            'required_role' => $role,
            'current_route' => $request->route()?->getName(),
            'path' => $request->path(),
            'decision' => 'allow',
        ]);

        return $next($request);
    }
}
