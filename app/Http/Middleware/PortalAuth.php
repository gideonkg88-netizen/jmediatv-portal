<?php

namespace App\Http\Middleware;

use App\Services\JammoApi;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Requires a signed-in portal user. `portal:<permission>` also requires that permission
 * (view_catalog, view_revenue, view_people, manage_content, manage_terms, set_pool, manage_users). The API enforces the same
 * rules; this just avoids showing pages a user can't use.
 */
class PortalAuth
{
    private const DENIED = [
        'view_catalog' => 'This page is for the JammoTV team.',
        'view_revenue' => 'Only admins and finance can see revenue and earnings.',
        'manage_plans' => 'Only admins can create or change plans.',
        'manage_terms' => 'Only admins can change a title\'s revenue split or contract.',
        'view_people' => 'This page is for the JammoTV team.',
        'view_billing' => 'This page is for the JammoTV team.',
        'manage_content' => 'Only admins and staff can change titles and videos.',
        'set_pool' => 'Only admins can set the payout pool.',
        'manage_users' => 'Only admins can manage portal users.',
    ];

    public function handle(Request $request, Closure $next, ?string $permission = null): Response
    {
        $user = JammoApi::user();
        if (!$user) {
            return redirect()->guest(route('login'));
        }
        if ($permission && !in_array($permission, $user['permissions'] ?? [], true)) {
            abort(403, self::DENIED[$permission] ?? 'You don\'t have access to this page.');
        }
        View::share('portalUser', $user);
        return $next($request);
    }
}
