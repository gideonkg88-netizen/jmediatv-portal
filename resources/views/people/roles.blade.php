@extends('layouts.app')
@section('title', 'Roles')
@php
    $roles = $data['roles'];
    $badge = ['admin' => 'override', 'staff' => 'live', 'finance' => 'subscriptions', 'creator' => 'draft'];
@endphp

@section('content')
<div class="page-head">
    <div>
        <h1>Roles</h1>
        <p class="muted">What each role can do in the portal. The JammoTV API enforces these on every request.</p>
    </div>
    <div class="toolbar">
        <a class="btn secondary" href="{{ route('people.index', 'team') }}">Manage team</a>
        <a class="btn secondary" href="{{ route('people.index', 'creators') }}">Manage creators</a>
    </div>
</div>

<div class="card">
    <div class="card-head"><h2>Permissions</h2></div>
    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Can…</th>
                @foreach ($roles as $r)
                    <th style="text-align: center"><span class="badge {{ $badge[$r['role']] ?? 'draft' }}">{{ role_label($r['role']) }}</span></th>
                @endforeach
            </tr>
            </thead>
            <tbody>
            @foreach ($data['permissions'] as $p)
                <tr>
                    <td>{{ $p['description'] }}</td>
                    @foreach ($roles as $r)
                        <td style="text-align: center; font-size: 16px">
                            @if (in_array($p['key'], $r['permissions'], true))
                                <span style="color: var(--good)" aria-label="Yes">✓</span>
                            @else
                                <span class="muted" aria-label="No">—</span>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
            <tr>
                <td>See their own titles' watchtime and earnings (no payout pool, no repeat views)</td>
                @foreach ($roles as $r)
                    <td style="text-align: center; font-size: 16px">
                        @if ($r['role'] === 'creator')<span style="color: var(--good)" aria-label="Yes">✓</span>@else<span class="muted" aria-label="No">—</span>@endif
                    </td>
                @endforeach
            </tr>
            </tbody>
        </table>
    </div>
</div>

<div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); margin-top: 18px">
    @foreach ($roles as $r)
        <div class="card">
            <div class="card-head" style="margin-bottom: 8px">
                <h2>{{ role_label($r['role']) }}</h2>
                <span class="muted small">{{ count($r['members']) }} active</span>
            </div>
            <p class="muted" style="margin-top: 0">{{ $r['description'] }}</p>
            @forelse (array_slice($r['members'], 0, 8) as $m)
                <div style="padding: 6px 0; border-top: 1px solid var(--line)">
                    <strong>{{ $m['display_name'] }}</strong>@if ($m['id'] === $portalUser['id']) <span class="small muted">(you)</span>@endif<br>
                    <span class="small muted">{{ $m['email'] }}</span>
                </div>
            @empty
                <p class="small muted">No one has this role yet.</p>
            @endforelse
            @if (count($r['members']) > 8)
                <p class="small"><a href="{{ route('people.index', $r['role'] === 'creator' ? 'creators' : 'team') }}">and {{ count($r['members']) - 8 }} more…</a></p>
            @endif
        </div>
    @endforeach
</div>

<p class="method" style="margin-top: 18px">
    To give someone a different role, open <a href="{{ route('people.index', 'team') }}">Team</a> → Manage → Change role.
    Changing a role signs that person out so it takes effect at once. There must always be at least one active admin.
    Creators and team members can't be converted into each other.
</p>
@endsection
