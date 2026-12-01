@extends('layouts.app')
@section('title', 'Dashboard')

@php
    $staff = portal_can('view_catalog'); // JammoTV team (admin, staff, finance): sees every title
    $money = portal_can('view_revenue') || $portalUser['role'] === 'creator'; // earnings: admin, finance, the creator
    $pool = portal_can('view_revenue'); // pool, shares, platform cut, subscription revenue: admin, finance
    $cur = $overview['current'];
    $prev = $overview['previous'];
    $month = $overview['month'];
@endphp

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $staff && !$creatorId ? 'JammoTV performance' : 'How your titles are doing' }}</h1>
        <p class="muted">{{ month_label($month) }} · @if ($pool)Earnings count unique watch time only. Repeat views are shown but not paid.@elseif ($staff)How the catalogue is being watched.@else Earnings are based on watchtime (hrs).@endif</p>
    </div>
    <form class="toolbar" method="get">
        @if ($staff)
            <select name="creator" onchange="this.form.submit()" aria-label="Creator">
                <option value="">All creators</option>
                @foreach ($creators as $c)
                    <option value="{{ $c['id'] }}" @selected($creatorId === $c['id'])>{{ $c['display_name'] ?: $c['email'] }}</option>
                @endforeach
            </select>
        @endif
        <a class="btn secondary small" href="{{ request()->fullUrlWithQuery(['month' => shift_month($month, -1)]) }}">‹ Prev</a>
        <input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()" aria-label="Month">
        <a class="btn secondary small" href="{{ request()->fullUrlWithQuery(['month' => shift_month($month, 1)]) }}">Next ›</a>
    </form>
</div>

<div class="grid kpis">
    @if ($money)
        @include('partials.kpi', ['label' => $staff && !$creatorId ? 'Creator payouts' : ($staff ? 'Creator earnings' : 'Your earnings'),
            'value' => kes($cur['creator_payout_kes']), 'money' => true,
            'change' => change($cur['creator_payout_kes'], $prev['creator_payout_kes']),
            'note' => $pool ? 'From a pool of ' . kes($cur['pool_kes'], 0) : 'Your share of creator revenue'])
    @else
        @include('partials.kpi', ['label' => 'Plays', 'value' => number_format($cur['plays']),
            'change' => change($cur['plays'], $prev['plays']), 'note' => 'Times someone pressed play'])
    @endif
    @include('partials.kpi', ['label' => $staff ? 'Unique watch time' : 'Watchtime (hrs)', 'value' => hrs($cur['unique_hours']),
        'change' => change($cur['unique_hours'], $prev['unique_hours']),
        'note' => $staff ? hrs(max(0, $cur['watch_hours'] - $cur['unique_hours'])) . ' of repeat views (not paid)' : null])
    @include('partials.kpi', ['label' => 'Viewers', 'value' => number_format($cur['viewers']),
        'change' => change($cur['viewers'], $prev['viewers']), 'note' => number_format($cur['plays']) . ' ' . Str::plural('play', $cur['plays'])])
    @if ($pool && !$creatorId)
        @include('partials.kpi', ['label' => 'Subscription revenue', 'value' => kes($cur['revenue_received_kes'], 0), 'money' => true,
            'change' => change($cur['revenue_received_kes'], $prev['revenue_received_kes']),
            'note' => 'Platform keeps ' . kes($cur['platform_share_kes'], 0) . ' of the pool'])
    @else
        @include('partials.kpi', ['label' => 'Titles', 'value' => number_format($overview['catalogue']['titles']),
            'note' => $overview['catalogue']['published'] . ' published · ' . $overview['catalogue']['active_contracts'] . ' on an active contract'])
    @endif
</div>

<div class="grid two">
    <div class="card">
        <div class="card-head">
            <h2>Last 12 months</h2>
            <span class="muted small">{{ $staff ? 'Unique watch hours' : 'Watchtime in hours' }} (bars)@if ($money) and {{ $staff && !$creatorId ? 'creator payouts' : 'earnings' }} (line)@endif</span>
        </div>
        <div class="chart-box"><canvas id="trend"></canvas></div>
    </div>
    <div class="card">
        <div class="card-head"><h2>Top titles this month</h2></div>
        @php $topMax = max(array_column($overview['top_titles'], 'unique_hours') ?: [1]); @endphp
        @forelse ($overview['top_titles'] as $t)
            <div style="margin-bottom: 14px">
                <div style="display: flex; justify-content: space-between; gap: 8px">
                    <a href="{{ route('titles.show', $t['title_id']) }}"><strong>{{ $t['name'] }}</strong></a>
                    <span class="num">{{ hrs($t['unique_hours']) }}</span>
                </div>
                <div class="bar" style="margin: 6px 0 3px"><span style="width: {{ $topMax > 0 ? min(100, $t['unique_hours'] / $topMax * 100) : 0 }}%"></span></div>
                <div class="small muted">
                    @if ($pool){{ pct($t['share_pct']) }} of paid watch time · {{ kes($t['creator_payout_kes']) }} to creator
                    @elseif ($money){{ number_format($t['viewers']) }} viewers · {{ kes($t['creator_payout_kes']) }} earned
                    @else{{ number_format($t['viewers']) }} {{ Str::plural('viewer', $t['viewers']) }} · {{ number_format($t['plays']) }} {{ Str::plural('play', $t['plays']) }}
                    @endif
                </div>
            </div>
        @empty
            <div class="empty">No one has watched {{ $staff && !$creatorId ? 'anything' : 'your titles' }} in {{ month_label($month) }} yet.</div>
        @endforelse
    </div>
</div>

<div class="grid kpis" style="margin-top: 18px">
    @include('partials.kpi', ['label' => $staff ? 'Lifetime unique watch time' : 'Lifetime watchtime (hrs)', 'value' => hrs($overview['lifetime']['unique_hours']),
        'note' => $staff ? hrs($overview['lifetime']['watch_hours']) . ' watched in total' : null])
    @include('partials.kpi', ['label' => 'Lifetime viewers', 'value' => number_format($overview['lifetime']['viewers'])])
    @if ($overview['platform'])
        @include('partials.kpi', ['label' => 'Watching right now', 'value' => number_format($overview['platform']['live_streams'])])
        @include('partials.kpi', ['label' => 'Paying subscribers', 'value' => number_format($overview['platform']['paying_accounts']),
            'note' => $overview['platform']['creators'] . ' creators · ' . $overview['catalogue']['titles'] . ' titles'])
    @endif
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/vendor/chart.umd.min.js') }}"></script>
<script>
    (function () {
        const trend = @json($overview['trend']);
        const labels = trend.map(m => new Date(m.month + '-01T00:00:00').toLocaleString(undefined, {month: 'short', year: '2-digit'}));
        new Chart(document.getElementById('trend'), {
            data: {
                labels,
                datasets: [
                    {type: 'bar', label: @json($staff ? 'Unique watch hours' : 'Watchtime (hrs)'), data: trend.map(m => m.unique_hours),
                     backgroundColor: 'rgba(109, 40, 217, .75)', borderRadius: 4, yAxisID: 'hours'},
                    @if ($money)
                    {type: 'line', label: 'Earnings (KES)', data: trend.map(m => m.creator_payout_kes),
                     borderColor: '#e0448f', backgroundColor: '#e0448f', cubicInterpolationMode: 'monotone', yAxisID: 'kes'},
                    @endif
                ],
            },
            options: {
                maintainAspectRatio: false,
                interaction: {mode: 'index', intersect: false},
                plugins: {legend: {position: 'bottom'}},
                scales: {
                    hours: {position: 'left', beginAtZero: true, title: {display: true, text: 'Hours'}},
                    @if ($money)
                    kes: {position: 'right', beginAtZero: true, grid: {drawOnChartArea: false}, title: {display: true, text: 'KES'}},
                    @endif
                },
            },
        });
    })();
</script>
@endpush
