<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') · JammoTV Portal</title>
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        <div class="brand">Jammo<span>TV</span> Portal</div>
        <a class="nav {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">Dashboard</a>
        <a class="nav {{ request()->routeIs('titles.*') ? 'active' : '' }}" href="{{ route('titles.index') }}">
            {{ portal_can('view_catalog') ? 'Titles' : 'My titles' }}
        </a>
        @if (portal_can('view_revenue') || $portalUser['role'] === 'creator')
            <a class="nav {{ request()->routeIs('revenue.*') ? 'active' : '' }}" href="{{ route('revenue.show') }}">
                {{ portal_can('view_revenue') ? 'Revenue & payouts' : 'Earnings' }}
            </a>
        @endif
        @if (portal_can('view_billing'))
            <a class="nav {{ request()->routeIs('streamers.index', 'streamers.show') ? 'active' : '' }}" href="{{ route('streamers.index') }}">Streamers</a>
            <a class="nav {{ request()->routeIs('payments.*') ? 'active' : '' }}" href="{{ route('payments.index') }}">Payments</a>
            <a class="nav {{ request()->routeIs('plans.*') ? 'active' : '' }}" href="{{ route('plans.index') }}">Plans</a>
        @endif
        @if (portal_can('manage_users'))
            <a class="nav {{ request()->is('people/team') ? 'active' : '' }}" href="{{ route('people.index', 'team') }}">Team</a>
            <a class="nav {{ request()->is('people/creators') ? 'active' : '' }}" href="{{ route('people.index', 'creators') }}">Creators</a>
            <a class="nav {{ request()->is('people/roles') ? 'active' : '' }}" href="{{ route('people.roles') }}">Roles</a>
        @endif
        <div class="spacer"></div>
        <div class="who">
            <strong>{{ $portalUser['display_name'] ?: $portalUser['email'] }}</strong>
            {{ $portalUser['email'] }}<br>
            <span class="role">{{ role_label($portalUser['role']) }}</span>
            <a href="{{ route('account') }}" style="color: var(--nav-ink); margin-left: 8px">Account</a>
            <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">Sign out</button></form>
        </div>
    </aside>
    <main>
        @if (session('status'))
            <div class="flash">{{ session('status') }}</div>
        @endif
        @if (session('error_status'))
            <div class="flash error">{{ session('error_status') }}</div>
        @endif
        @if ($errors->any())
            <div class="flash error">{{ $errors->first() }}</div>
        @endif
        @yield('content')
    </main>
</div>
@stack('scripts')
</body>
</html>
