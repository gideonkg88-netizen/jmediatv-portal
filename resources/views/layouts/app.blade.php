<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') · JTV Portal</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-64.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}?v={{ filemtime(public_path('css/portal.css')) }}">
    <script>
        // Laptops: remember whether the menu was hidden, before the page draws (no flash).
        try { if (localStorage.getItem('portal.nav') === 'collapsed') document.documentElement.classList.add('nav-collapsed'); } catch (e) {}
    </script>
</head>
<body>
<div class="shell">
    {{-- Phones: a slim bar with the menu button; the sidebar slides in over the page. --}}
    <header class="topbar">
        <button type="button" class="menu-btn" data-menu aria-controls="sidebar" aria-expanded="false" aria-label="Menu">
            <span></span><span></span><span></span>
        </button>
        <a class="brand" href="{{ route('dashboard') }}" aria-label="JTV Portal home"><img class="brand-mark" src="{{ asset('images/jtv-wordmark.png') }}" alt="JTV"><span class="brand-sub">Portal</span></a>
    </header>
    <div class="scrim" data-menu-close></div>
    <aside class="sidebar" id="sidebar">
        <div class="brand-row">
            <a class="brand" href="{{ route('dashboard') }}" aria-label="JTV Portal home"><img class="brand-mark" src="{{ asset('images/jtv-wordmark.png') }}" alt="JTV"><span class="brand-sub">Portal</span></a>
            <button type="button" class="collapse-btn" data-collapse title="Hide menu" aria-label="Hide menu">«</button>
        </div>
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
<script>
    (() => {
        const root = document.documentElement;
        const btn = document.querySelector('[data-menu]');
        const wide = window.matchMedia('(min-width: 901px)');
        const remember = (v) => { try { localStorage.setItem('portal.nav', v); } catch (e) {} };
        const setOpen = (open) => {
            root.classList.toggle('nav-open', open);
            btn.setAttribute('aria-expanded', String(open));
        };
        // Laptops: ☰ brings the sidebar back and « hides it. Phones: ☰ slides the menu in and out.
        btn.addEventListener('click', () => {
            if (wide.matches) { root.classList.remove('nav-collapsed'); remember('open'); }
            else setOpen(!root.classList.contains('nav-open'));
        });
        document.querySelector('[data-collapse]').addEventListener('click', () => {
            root.classList.add('nav-collapsed'); remember('collapsed');
        });
        document.querySelector('[data-menu-close]').addEventListener('click', () => setOpen(false));
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setOpen(false); });
        wide.addEventListener('change', () => setOpen(false));
    })();
</script>
@stack('scripts')
</body>
</html>
