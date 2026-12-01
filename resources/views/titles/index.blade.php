@extends('layouts.app')
@section('title', 'Titles')

@php
    $staff = portal_can('view_catalog'); // JammoTV team (admin, staff, finance): sees every title
    $money = portal_can('view_revenue') || $portalUser['role'] === 'creator'; // earnings: admin, finance, the creator
    $pool = portal_can('view_revenue'); // pool, shares, platform cut, subscription revenue: admin, finance
    $month = $data['month'];
    $s = $data['summary'];
@endphp

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $staff ? 'Titles' : 'My titles' }}</h1>
        <p class="muted">{{ $money ? 'Performance and earnings' : 'Performance' }} for {{ month_label($month) }}.</p>
    </div>
    <div class="toolbar">
        <form class="toolbar" method="get">
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search titles" aria-label="Search">
            @if ($staff)
                <select name="creator" aria-label="Creator">
                    <option value="">All creators</option>
                    @foreach ($creators as $c)
                        <option value="{{ $c['id'] }}" @selected(($filters['creator'] ?? '') === $c['id'])>{{ $c['display_name'] ?: $c['email'] }}</option>
                    @endforeach
                </select>
            @endif
            <input type="month" name="month" value="{{ $month }}" aria-label="Month">
            <button class="btn secondary" type="submit">Show</button>
        </form>
        @if (portal_can('manage_content'))
            <a class="btn" href="{{ route('titles.create') }}">+ New title</a>
        @endif
    </div>
</div>

<div class="card">
    @if (empty($data['items']))
        <div class="empty">
            @if ($staff)
                No titles match.@if (portal_can('manage_content')) <a href="{{ route('titles.create') }}">Add a title</a>.@endif
            @else
                You don't have any titles yet. JammoTV staff add titles to your account.
            @endif
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Title</th>
                    @if ($staff)<th>Creator</th>@endif
                    <th>Status</th>
                    <th class="num">{{ $staff ? 'Unique hrs' : 'Watchtime (hrs)' }}</th>
                    @if ($staff)<th class="num">Repeat hrs</th>@endif
                    <th class="num">Viewers</th>
                    @if ($pool)<th>Share of paid time</th>@endif
                    @if ($money)<th class="num">{{ $staff ? 'Creator earns' : 'You earn' }}</th>@endif
                    @if ($pool)<th class="num">Platform keeps</th>@endif
                    <th class="num">{{ $staff ? 'Lifetime unique' : 'Lifetime watchtime (hrs)' }}</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($data['items'] as $t)
                    <tr>
                        <td>
                            <a class="title-cell" href="{{ route('titles.show', $t['title_id']) }}">
                                @php $img = api_image($t['poster']); @endphp
                                <span class="thumb" @if ($img) style="background-image: url('{{ $img }}')" @endif>@unless ($img){{ mb_substr($t['name'], 0, 1) }}@endunless</span>
                                <span>
                                    <strong>{{ $t['name'] }}</strong><br>
                                    <span class="small muted">{{ ucfirst($t['kind']) }} · {{ $t['videos'] }} {{ Str::plural('video', $t['videos']) }}@if ($money) · {{ (float) $t['creator_share_pct'] }}/{{ 100 - (float) $t['creator_share_pct'] }} split @endif</span>
                                </span>
                            </a>
                        </td>
                        @if ($staff)<td>{{ $t['creator_name'] ?? '—' }}</td>@endif
                        <td>
                            <span class="badge {{ $t['published'] ? 'live' : 'draft' }}">{{ $t['published'] ? 'Live' : 'Draft' }}</span>
                            @if ($t['contract_status'] === 'expired')<span class="badge expired">Expired</span>@endif
                        </td>
                        <td class="num">{{ number_format($t['unique_hours'], 2) }}</td>
                        @if ($staff)<td class="num muted">{{ number_format($t['repeat_hours'], 2) }}</td>@endif
                        <td class="num">{{ number_format($t['viewers']) }}</td>
                        @if ($pool)
                            <td style="min-width: 130px">
                                <div class="bar"><span style="width: {{ min(100, $t['share_pct']) }}%"></span></div>
                                <span class="small muted">{{ pct($t['share_pct']) }}</span>
                            </td>
                        @endif
                        @if ($money)<td class="num"><strong>{{ kes($t['creator_payout_kes']) }}</strong></td>@endif
                        @if ($pool)<td class="num">{{ kes($t['platform_share_kes']) }}</td>@endif
                        <td class="num">{{ number_format($t['lifetime_unique_hours'], 1) }}{{ $staff ? ' h' : '' }}</td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot>
                <tr>
                    <td>Total</td>
                    @if ($staff)<td></td>@endif
                    <td></td>
                    <td class="num">{{ number_format($s['unique_hours'], 2) }}</td>
                    @if ($staff)<td class="num">{{ number_format(max(0, $s['watch_hours'] - $s['unique_hours']), 2) }}</td>@endif
                    <td class="num">{{ number_format($s['viewers']) }}</td>
                    @if ($pool)<td></td>@endif
                    @if ($money)<td class="num">{{ kes($s['creator_payout_kes']) }}</td>@endif
                    @if ($pool)<td class="num">{{ kes($s['platform_share_kes']) }}</td>@endif
                    <td></td>
                </tr>
                </tfoot>
            </table>
        </div>
    @endif
</div>
@endsection
