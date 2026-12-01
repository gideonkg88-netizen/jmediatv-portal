@extends('layouts.app')
@section('title', 'Account')

@section('content')
<div class="page-head"><div><h1>Account</h1><p class="muted">{{ $portalUser['display_name'] }} · {{ $portalUser['email'] }} · {{ ucfirst($portalUser['role']) }}</p></div></div>

<form class="card" method="post" action="{{ route('account.password') }}" style="max-width: 460px">
    @csrf @method('put')
    <h2 style="margin-bottom: 14px">Change password</h2>
    <div class="field">
        <label for="current_password">Current password</label>
        <input id="current_password" type="password" name="current_password" required autocomplete="current-password">
    </div>
    <div class="field">
        <label for="password">New password</label>
        <input id="password" type="password" name="password" minlength="8" required autocomplete="new-password">
    </div>
    <div class="field">
        <label for="password_confirmation">Confirm new password</label>
        <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password">
    </div>
    <button class="btn" type="submit">Change password</button>
    <p class="small muted" style="margin-bottom: 0">This signs you out of the portal everywhere else.</p>
</form>
@endsection
