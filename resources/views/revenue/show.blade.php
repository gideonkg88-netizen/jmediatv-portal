@extends('layouts.app')
@php
    $staff = portal_can('view_catalog'); // JammoTV team (admin, staff, finance): sees every title
    $money = portal_can('view_revenue') || $portalUser['role'] === 'creator'; // earnings: admin, finance, the creator
    $pool = portal_can('view_revenue'); // pool, shares, platform cut, subscription revenue: admin, finance
    $s = $statement['summary'];
    $everyone = $staff && !$creatorId;
@endphp
@section('title', $staff ? 'Revenue & payouts' : 'Earnings')

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $staff ? 'Revenue & payouts' : 'Earnings' }}: {{ month_label($month) }}</h1>
        <p class="muted">@if ($staff)Calculated by the JammoTV API from unique watch time. Repeat views are not paid.@else Calculated by JammoTV from watchtime (hrs).@endif</p>
    </div>
    <form class="toolbar" method="get" action="{{ route('revenue.show') }}">
        <a class="btn secondary small" href="{{ route('revenue.show', ['month' => shift_month($month, -1), 'creator' => $creatorId]) }}">‹ Prev</a>
        <input type="month" name="month" value="{{ $month }}" required aria-label="Month">
        @if ($staff)
            <select name="creator" aria-label="Creator">
                <option value="">All creators</option>
                @foreach ($creators as $c)
                    <option value="{{ $c['id'] }}" @selected($creatorId === $c['id'])>{{ $c['display_name'] ?: $c['email'] }}</option>
                @endforeach
            </select>
        @endif
        <button class="btn secondary" type="submit">Show</button>
        <a class="btn secondary small" href="{{ route('revenue.show', ['month' => shift_month($month, 1), 'creator' => $creatorId]) }}">Next ›</a>
    </form>
</div>

<div class="grid kpis">
    @include('partials.kpi', ['label' => $everyone ? 'Total creator payouts' : ($staff ? 'Creator earnings' : 'Your earnings'), 'value' => kes($s['creator_payout_kes']), 'money' => true])
    @if ($staff)
        @include('partials.kpi', ['label' => 'Payout pool', 'value' => kes($s['pool_kes'], 0),
            'note' => $s['pool_source'] === 'override' ? 'Set by staff' . ($s['pool_note'] ? ': ' . $s['pool_note'] : '') : 'From subscription revenue'])
        @include('partials.kpi', ['label' => 'Paid watch time, all titles', 'value' => hrs($s['active_unique_hours']),
            'note' => 'Unique hours on active contracts. The share denominator'])
    @else
        @include('partials.kpi', ['label' => 'Viewers', 'value' => number_format($s['viewers'])])
        @include('partials.kpi', ['label' => 'Plays', 'value' => number_format($s['plays'])])
    @endif
    @if ($staff)
        @include('partials.kpi', ['label' => 'Platform keeps', 'value' => kes($s['platform_share_kes']),
            'note' => $everyone ? 'Subscription revenue: ' . kes($s['revenue_received_kes'], 0) : null])
    @else
        @include('partials.kpi', ['label' => 'Watchtime (hrs)', 'value' => hrs($s['unique_hours'])])
    @endif
</div>

@if ($everyone)
    <div class="grid two">
        <div class="card">
            <div class="card-head"><h2>By creator</h2></div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Creator</th><th class="num">Titles</th><th class="num">Unique hrs</th><th class="num">Payout</th><th class="num">Platform</th></tr></thead>
                    <tbody>
                    @forelse ($statement['creators'] as $c)
                        <tr>
                            <td>@if ($c['creator_id'])<a href="{{ route('revenue.show', ['month' => $month, 'creator' => $c['creator_id']]) }}">{{ $c['creator_name'] }}</a>@else<span class="muted">{{ $c['creator_name'] }}</span>@endif</td>
                            <td class="num">{{ $c['titles'] }}</td>
                            <td class="num">{{ number_format($c['unique_hours'], 2) }}</td>
                            <td class="num"><strong>{{ kes($c['creator_payout_kes']) }}</strong></td>
                            <td class="num">{{ kes($c['platform_share_kes']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">No titles yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if (portal_can('set_pool'))
        <form class="card" method="post" action="{{ route('revenue.pool', $month) }}">
            @csrf @method('put')
            <h2 style="margin-bottom: 6px">Payout pool for {{ month_label($month) }}</h2>
            <p class="muted" style="margin-top: 0">
                By default the pool is {{ (float) $statement['payout_pool_pct'] }}% of the month's subscription revenue
                ({{ kes($s['revenue_received_kes'], 0) }}). Set an amount to override it.
            </p>
            <div class="field">
                <label class="check"><input type="radio" name="mode" value="subscriptions" @checked($s['pool_source'] !== 'override')> Use subscription revenue</label>
                <label class="check" style="margin-top: 8px"><input type="radio" name="mode" value="override" @checked($s['pool_source'] === 'override')> Set the pool by hand</label>
            </div>
            <div class="field">
                <label for="amount_kes">Amount (KES)</label>
                <input id="amount_kes" type="number" name="amount_kes" min="0" step="0.01" value="{{ old('amount_kes', $s['pool_source'] === 'override' ? $s['pool_kes'] : '') }}">
            </div>
            <div class="field">
                <label for="note">Note</label>
                <input id="note" type="text" name="note" maxlength="300" value="{{ old('note', $s['pool_note']) }}" placeholder="e.g. Approved by finance">
            </div>
            <button class="btn" type="submit">Save pool</button>
        </form>
        @else
            <div class="card">
                <h2 style="margin-bottom: 6px">Payout pool for {{ month_label($month) }}</h2>
                <p style="font-size: 26px; font-weight: 700; margin: 8px 0">{{ kes($s['pool_kes'], 0) }}</p>
                <p class="muted" style="margin: 0">
                    @if ($s['pool_source'] === 'override')
                        Set by an admin{{ $s['pool_note'] ? ': ' . $s['pool_note'] : '' }}.
                    @else
                        {{ (float) $statement['payout_pool_pct'] }}% of the month's subscription revenue ({{ kes($s['revenue_received_kes'], 0) }}).
                    @endif
                    Only admins can change the pool.
                </p>
            </div>
        @endif
    </div>
@endif

<div class="card">
    <div class="card-head"><h2>By title</h2><span class="muted small">{{ count($statement['titles']) }} {{ Str::plural('title', count($statement['titles'])) }}</span></div>
    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Title</th>
                @if ($staff)<th>Creator</th>@endif
                <th>Contract</th>
                <th class="num">{{ $staff ? 'Unique hrs' : 'Watchtime (hrs)' }}</th>
                @if ($staff)
                    <th class="num">Share</th>
                    <th class="num">Content revenue</th>
                @endif
                <th class="num">Split</th>
                <th class="num">{{ $staff ? 'Creator' : 'You earn' }}</th>
                @if ($staff)<th class="num">Platform</th>@endif
            </tr>
            </thead>
            <tbody>
            @forelse ($statement['titles'] as $t)
                <tr>
                    <td><a href="{{ route('titles.show', $t['title_id']) }}">{{ $t['name'] }}</a></td>
                    @if ($staff)<td>{{ $t['creator_name'] ?? '—' }}</td>@endif
                    <td><span class="badge {{ $t['contract_status'] }}">{{ $t['contract_status'] }}</span></td>
                    <td class="num">{{ number_format($t['unique_hours'], 2) }}</td>
                    @if ($staff)
                        <td class="num">{{ pct($t['share_pct']) }}</td>
                        <td class="num">{{ kes($t['content_revenue_kes']) }}</td>
                    @endif
                    <td class="num muted">{{ (float) $t['creator_share_pct'] }}/{{ 100 - (float) $t['creator_share_pct'] }}</td>
                    <td class="num"><strong>{{ kes($t['creator_payout_kes']) }}</strong></td>
                    @if ($staff)<td class="num">{{ kes($t['platform_share_kes']) }}</td>@endif
                </tr>
            @empty
                <tr><td colspan="9" class="empty">No titles yet.</td></tr>
            @endforelse
            </tbody>
            <tfoot>
            <tr>
                <td>Total</td>@if ($staff)<td></td>@endif<td></td>
                <td class="num">{{ number_format($s['unique_hours'], 2) }}</td>
                @if ($staff)<td></td><td class="num">{{ kes($s['content_revenue_kes']) }}</td>@endif
                <td></td>
                <td class="num">{{ kes($s['creator_payout_kes']) }}</td>
                @if ($staff)<td class="num">{{ kes($s['platform_share_kes']) }}</td>@endif
            </tr>
            </tfoot>
        </table>
    </div>
    <p class="method" style="margin: 16px 0 0"><strong>{{ $staff ? 'Method.' : 'How you earn.' }}</strong> {{ $statement['method'] }}</p>
</div>
@endsection
