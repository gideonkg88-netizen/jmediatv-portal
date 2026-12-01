<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in · JammoTV Portal</title>
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
</head>
<body>
<div class="login-page">
    <form class="login-card" method="post" action="{{ url('/login') }}">
        @csrf
        <div class="brand">Jammo<span style="color: var(--pink)">TV</span> Portal</div>
        <p class="muted" style="margin: 0 0 22px">For JammoTV staff and creators. Use your JammoTV account.</p>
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
