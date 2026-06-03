<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;

class SetCurrentOrganization
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        app()->forgetInstance('org');
        app()->forgetInstance('org_id');

        if ($this->shouldBypassOrganizationResolution($request)) {
            return $next($request);
        }

        $organization = $this->resolveOrganization($request);

        if (!$organization) {
            if (!$request->user()) {
                return $next($request);
            }

            abort(403, 'No valid organization context found.');
        }

        App::instance('org', $organization);
        App::instance('org_id', $organization->id);

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('SET app.current_org_id = ?', [$organization->id]);
        }

        return $next($request);
    }

    private function shouldBypassOrganizationResolution(Request $request): bool
    {
        return $request->routeIs(
            'login',
            'register',
            'logout',
            'role.redirect',
            'payments.webhook',
            'subscription.webhook'
        ) || $request->is('health') || $request->is('up');
    }

    private function resolveOrganization(Request $request): ?Organization
    {
        $user = $request->user();

        if (!$user) {
            return $this->resolveGuestOrganization($request);
        }

        // Priority 1: Session
        if ($request->session()->has('organization_id')) {
            return $this->resolveUserOrganizationById($user, $request->session()->get('organization_id'));
        }

        // Priority 2: API/client header
        if ($request->headers->has('X-Organization-ID')) {
            return $this->resolveUserOrganizationById($user, $request->header('X-Organization-ID'));
        }

        // Priority 3: First active organization from the user's pivot memberships.
        return $user->organizations()
            ->where('organizations.is_active', true)
            ->orderBy('organizations.id')
            ->first();
    }

    private function resolveGuestOrganization(Request $request): ?Organization
    {
        $orgId = $request->session()->get('organization_id') ?: $request->header('X-Organization-ID');

        if (!$orgId) {
            return null;
        }

        if (!is_numeric($orgId)) {
            abort(403, 'Invalid organization context.');
        }

        return Organization::query()
            ->whereKey((int) $orgId)
            ->where('is_active', true)
            ->first();
    }

    private function resolveUserOrganizationById($user, mixed $orgId): Organization
    {
        if (!is_numeric($orgId)) {
            abort(403, 'Invalid organization context.');
        }

        $organization = $user->organizations()
            ->where('organizations.id', (int) $orgId)
            ->where('organizations.is_active', true)
            ->first();

        if (!$organization) {
            abort(403, 'Organization is inactive or not accessible for this user.');
        }

        return $organization;
    }
}
