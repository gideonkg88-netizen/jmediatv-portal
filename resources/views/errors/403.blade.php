<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 · JTV Portal</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-64.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
</head>
<body>
<div class="login-page">
    <div class="login-card">
        <h1 style="margin-bottom: 10px">Not allowed</h1>
        <p>{{ $exception->getMessage() ?: 'You don\'t have access to this page.' }}</p>
        <p><a class="btn" href="{{ url('/') }}">Back to the dashboard</a></p>
    </div>
</div>
</body>
</html>
