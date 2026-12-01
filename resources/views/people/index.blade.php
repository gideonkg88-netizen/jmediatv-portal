@extends('layouts.app')
@php
    $creators = $group === 'creators';
    $label = $creators ? 'Creators' : 'Team';
    $teamRoles = ['admin' => 'Admin: everything, including users and the payout pool',
                  'staff' => 'Staff: manages titles and videos; no users, payout pool or deleting',
                  'finance' => 'Finance: views everything, changes nothing'];
@endphp
@section('title', $label)

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $label }}</h1>
        <p class="muted">
            @if ($creators)
                Creators own titles. They sign in to see how their titles perform and what they've earned, and can't change anything.
            @else
                JammoTV portal users. Portal users are separate from viewers' streaming accounts.
            @endif
        </p>
    </div>
</div>

<div class="grid two">
    <div class="card">
        @if (empty($people))
            <div class="empty">No {{ strtolower($label) }} yet.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Name</th>@if ($creators)<th class="num">Titles</th>@else<th>Role</th>@endif<th>Last sign-in</th><th>Access</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($people as $p)
                        @php $me = $p['id'] === $portalUser['id']; @endphp
                        <tr @unless ($p['active']) style="opacity: .6" @endunless>
                            <td>
                                <strong>{{ $p['display_name'] }}</strong>@if ($me) <span class="small muted">(you)</span>@endif<br>
                                <span class="small muted">{{ $p['email'] }}</span>
                            </td>
                            @if ($creators)
                                <td class="num"><a href="{{ route('titles.index', ['creator' => $p['id']]) }}">{{ $p['titles'] }}</a>
                                    <span class="small muted">({{ $p['published'] }} live)</span></td>
                            @else
                                <td><span class="badge {{ $p['role'] === 'admin' ? 'override' : ($p['role'] === 'finance' ? 'subscriptions' : 'live') }}">{{ role_label($p['role']) }}</span></td>
                            @endif
                            <td class="small muted">{{ $p['last_login_at'] ? \Carbon\Carbon::parse($p['last_login_at'])->diffForHumans() : 'Never' }}</td>
                            <td><span class="badge {{ $p['active'] ? 'active' : 'expired' }}">{{ $p['active'] ? 'Active' : 'Removed' }}</span></td>
                            <td class="num">
                                <details style="display: inline-block; text-align: left">
                                    <summary class="btn secondary small">Manage</summary>
                                    <div class="card" style="position: absolute; right: 32px; z-index: 5; width: 320px; margin-top: 6px">
                                        @if (!$creators && !$me)
                                            <form method="post" action="{{ route('people.update', $p['id']) }}" style="margin-bottom: 14px">
                                                @csrf @method('patch')
                                                <input type="hidden" name="group" value="{{ $group }}">
                                                <div class="field"><label>Role</label>
                                                    <select name="role">
                                                        @foreach ($teamRoles as $value => $desc)
                                                            <option value="{{ $value }}" @selected($p['role'] === $value)>{{ role_label($value) }}</option>
                                                        @endforeach
                                                    </select></div>
                                                <button class="btn small" type="submit">Change role</button>
                                            </form>
                                        @endif
                                        <form method="post" action="{{ route('people.update', $p['id']) }}">
                                            @csrf @method('patch')
                                            <input type="hidden" name="group" value="{{ $group }}">
                                            <div class="field"><label>New temporary password</label>
                                                <input type="password" name="password" minlength="8" required autocomplete="new-password"></div>
                                            <button class="btn small" type="submit">Reset password</button>
                                        </form>
                                        @unless ($me)
                                            <form method="post" action="{{ route('people.update', $p['id']) }}" style="margin-top: 14px"
                                                  data-confirm="{{ $p['active'] ? 'Remove portal access for ' . $p['email'] . '?' : 'Restore portal access for ' . $p['email'] . '?' }}"
                                                  onsubmit="return confirm(this.dataset.confirm)">
                                                @csrf @method('patch')
                                                <input type="hidden" name="group" value="{{ $group }}">
                                                <input type="hidden" name="active" value="{{ $p['active'] ? 0 : 1 }}">
                                                <button class="btn {{ $p['active'] ? 'danger' : 'secondary' }} small" type="submit">{{ $p['active'] ? 'Remove access' : 'Restore access' }}</button>
                                            </form>
                                        @endunless
                                    </div>
                                </details>
                                @if ($creators)
                                    <a class="btn secondary small" href="{{ route('revenue.show', ['creator' => $p['id']]) }}">Earnings</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <form class="card" method="post" action="{{ route('people.store') }}">
        @csrf
        <h2 style="margin-bottom: 6px">Add {{ $creators ? 'a creator' : 'a team member' }}</h2>
        <p class="muted" style="margin-top: 0">They sign in with this email and the temporary password, then change it under Account.</p>
        @if ($creators)
            <input type="hidden" name="role" value="creator">
        @else
            <div class="field">
                <label>Role</label>
                @foreach ($teamRoles as $value => $desc)
                    <label class="check" style="font-weight: 400; margin-bottom: 6px">
                        <input type="radio" name="role" value="{{ $value }}" @checked(old('role', 'staff') === $value) required> {{ $desc }}
                    </label>
                @endforeach
            </div>
        @endif
        <div class="field">
            <label for="display_name">Name</label>
            <input id="display_name" type="text" name="display_name" value="{{ old('display_name') }}" required maxlength="80" placeholder="{{ $creators ? 'Studio or person' : 'Full name' }}">
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required>
        </div>
        <div class="field">
            <label for="password">Temporary password</label>
            <input id="password" type="password" name="password" minlength="8" required autocomplete="new-password">
            <div class="hint">At least 8 characters. Share it securely.</div>
        </div>
        <button class="btn" type="submit">Add {{ $creators ? 'creator' : 'team member' }}</button>
    </form>
</div>
@endsection
