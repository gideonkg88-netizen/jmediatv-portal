<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in · JTV Portal</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-64.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}?v={{ filemtime(public_path('css/portal.css')) }}">
</head>
<body>
<div class="login-page">
    <form class="login-card" method="post" action="{{ url('/login') }}">
        @csrf
        <div class="login-brand"><img src="{{ asset('images/jtv-icon-256.png') }}" alt="JTV" width="56" height="56"><span>Portal</span></div>
        <p class="muted" style="margin: 0 0 22px">For JTV staff and creators. Sign in with your portal account.</p>
        @if (session('status'))
            <div class="flash">{{ session('status') }}</div>
        @endif
        @error('email')
            <div class="flash error">{{ $message }}</div>
        @enderror
        <div class="field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" required autocomplete="current-password">
        </div>
        <button class="btn" type="submit">Sign in</button>
    </form>
</div>
</body>
</html>
