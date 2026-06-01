<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    public function create()
    {
        return Inertia::render('Auth/Login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $credentials['email'] = strtolower($credentials['email']);

        Log::debug('auth.login.attempt', [
            'email' => $credentials['email'],
            'current_route' => $request->route()?->getName(),
            'path' => $request->path(),
            'remember' => $request->boolean('remember'),
        ]);

        if (Auth::guard('web')->attempt($credentials, $request->boolean('remember'))) {
            $intended = $request->session()->pull('url.intended');

            $request->session()->regenerate();
            $request->session()->forget(['error']);

            $user = Auth::guard('web')->user();

            if (! $user) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                throw ValidationException::withMessages([
                    'email' => trans('auth.failed'),
                ]);
            }

            if (! $user->hasValidRole()) {
                Log::warning('auth.login.invalid_role', [
                    'user_id' => $user->id,
                    'role' => $user->role,
                    'current_route' => $request->route()?->getName(),
                    'path' => $request->path(),
                ]);

                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                throw ValidationException::withMessages([
                    'email' => 'Your account role is not configured correctly.',
                ]);
            }

            $target = $this->allowedIntendedUrl($intended, $user->role) ?: $user->redirectPath();

            Log::info('auth.login.success', [
                'user_id' => $user->id,
                'role' => $user->role,
                'redirect_target' => $target,
                'current_route' => $request->route()?->getName(),
                'path' => $request->path(),
            ]);

            return redirect()->to($target);
        }

        Log::warning('auth.login.failed', [
            'email' => $credentials['email'],
            'current_route' => $request->route()?->getName(),
            'path' => $request->path(),
        ]);

        throw ValidationException::withMessages([
            'email' => trans('auth.failed'),
        ]);
    }

    public function destroy(Request $request)
    {
        $user = $request->user();

        Log::info('auth.logout', [
            'user_id' => $user?->id,
            'role' => $user?->role,
            'current_route' => $request->route()?->getName(),
            'path' => $request->path(),
        ]);

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    private function allowedIntendedUrl(?string $intended, string $role): ?string
    {
        if (! $intended) {
            return null;
        }

        $path = parse_url($intended, PHP_URL_PATH) ?: '/';

        return match ($role) {
            'barber' => str_starts_with($path, '/barber') ? $intended : null,
            'client' => (
                str_starts_with($path, '/book')
                || str_starts_with($path, '/barbers')
                || str_starts_with($path, '/reservations')
                || str_starts_with($path, '/checkout')
            ) ? $intended : null,
            'admin' => str_starts_with($path, '/admin') ? $intended : null,
            default => null,
        };
    }
}
