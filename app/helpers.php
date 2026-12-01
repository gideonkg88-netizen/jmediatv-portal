<?php

use App\Services\JammoApi;
use Carbon\Carbon;

if (!function_exists('kes')) {
    /** KES 1,234.50 */
    function kes($amount, int $decimals = 2): string
    {
        return 'KES ' . number_format((float) $amount, $decimals);
    }
}

if (!function_exists('hrs')) {
    /** 1,234.5 h */
    function hrs($hours): string
    {
        $h = (float) $hours;
        return number_format($h, $h > 0 && $h < 10 ? 2 : 1) . ' h';
    }
}

if (!function_exists('pct')) {
    function pct($value, int $decimals = 2): string
    {
        return number_format((float) $value, $decimals) . '%';
    }
}

if (!function_exists('month_label')) {
    /** '2026-11' -> 'November 2026' (or 'Nov' when short). */
    function month_label(string $month, bool $short = false): string
    {
        return Carbon::createFromFormat('Y-m-d', $month . '-01')->format($short ? 'M' : 'F Y');
    }
}

if (!function_exists('shift_month')) {
    function shift_month(string $month, int $by): string
    {
        return Carbon::createFromFormat('Y-m-d', $month . '-01')->addMonthsNoOverflow($by)->format('Y-m');
    }
}

if (!function_exists('change')) {
    /** Percentage change between two numbers, or null when there's nothing to compare. */
    function change($now, $before): ?float
    {
        $before = (float) $before;
        return $before > 0 ? round(((float) $now - $before) / $before * 100, 1) : null;
    }
}

if (!function_exists('portal_can')) {
    /**
     * Whether the signed-in portal user has a permission from the API:
     * view_catalog, view_revenue, view_people, view_billing, check_payments, manage_plans, manage_content, manage_terms, set_pool or manage_users.
     */
    function portal_can(string $permission): bool
    {
        return in_array($permission, JammoApi::user()['permissions'] ?? [], true);
    }
}

if (!function_exists('role_label')) {
    function role_label(string $role): string
    {
        return ['admin' => 'Admin', 'staff' => 'Staff', 'finance' => 'Finance', 'creator' => 'Creator'][$role] ?? ucfirst($role);
    }
}

if (!function_exists('api_image')) {
    function api_image(?string $path): ?string
    {
        return JammoApi::imageUrl($path);
    }
}
