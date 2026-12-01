<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 · JammoTV Portal</title>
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
