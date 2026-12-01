@extends('layouts.app')
@php $s = $d['streamer']; @endphp
@section('title', $s['display_name'] ?: $s['email'])

@section('content')
<p class="small"><a href="{{ route('streamers.index') }}">‹ Streamers</a></p>
<div class="page-head">
    <div>
        <h1>{{ $s['display_name'] ?: $s['email'] }}</h1>
        <p class="muted">{{ $s['email'] }}@if ($s['phone']) · {{ $s['phone'] }}@endif · joined {{ \Carbon\Carbon::parse($s['created_at'])->format('j M Y') }}
            · signs in with {{ $s['google_linked'] && $s['has_password'] ? 'Google or password' : ($s['google_linked'] ? 'Google' : 'password') }}</p>
    </div>
</div>

<div class="grid kpis">
    @include('partials.kpi', ['label' => 'Subscription', 'value' => $s['plan_active'] ? ($s['plan_name'] ?: 'Active') : 'None',
        'note' => $s['plan_active'] ? 'Until ' . ($s['plan_expires_at'] ? \Carbon\Carbon::parse($s['plan_expires_at'])->format('j M Y') : 'no end date') : 'No active plan'])
    @include('partials.kpi', ['label' => 'Total paid', 'value' => kes($d['paid_kes'], 0), 'money' => true,
        'note' => count($d['payments']) . ' ' . Str::plural('payment', count($d['payments'])) . ' attempted'])
    @include('partials.kpi', ['label' => 'Titles watched', 'value' => number_format(count(array_unique(array_column($d['watch_history'], 'title_id'))))])
    @include('partials.kpi', ['label' => 'Screens', 'value' => $s['max_streams'], 'note' => 'At a time'])
</div>

<div class="card">
    <div class="card-head"><h2>Billing & payments</h2></div>
    @if (empty($d['payments']))
        <div class="empty">No payments yet.</div>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr><th>Date</th><th>Plan</th><th class="num">Amount</th><th>M-Pesa number</th><th>Status</th><th>Receipt</th><th>Paid until</th>@if (portal_can('check_payments'))<th></th>@endif</tr></thead>
                <tbody>
                @foreach ($d['payments'] as $p)
                    <tr>
                        <td class="small">{{ \Carbon\Carbon::parse($p['created_at'])->timezone('Africa/Nairobi')->format('j M Y, H:i') }}</td>
                        <td>{{ $p['plan_name'] }}</td>
                        <td class="num">{{ $p['currency'] }} {{ number_format($p['amount']) }}</td>
                        <td>{{ $p['phone'] }}</td>
                        <td>@include('streamers.status', ['p' => $p])</td>
                        <td>{{ $p['receipt'] ?: '—' }}</td>
                        <td class="small">{{ $p['paid_until'] ? \Carbon\Carbon::parse($p['paid_until'])->format('j M Y') : '—' }}</td>
                        @if (portal_can('check_payments'))
                            <td class="num">@include('streamers.check', ['p' => $p])</td>
                        @endif
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="card">
    <div class="card-head"><h2>Watch history</h2><span class="muted small">Most recent first</span></div>
    @if (empty($d['watch_history']))
        <div class="empty">Hasn't watched anything yet.</div>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr><th>Title</th><th>Video</th><th class="num">Unique hrs</th><th class="num">Total hrs</th><th>Last watched</th></tr></thead>
                <tbody>
                @foreach ($d['watch_history'] as $h)
                    <tr>
                        <td><a href="{{ route('titles.show', $h['title_id']) }}">{{ $h['title_name'] }}</a></td>
                        <td>{{ $h['video_name'] }}</td>
                        <td class="num">{{ number_format($h['unique_hours'], 2) }}</td>
                        <td class="num muted">{{ number_format($h['watch_hours'], 2) }}</td>
                        <td class="small">{{ \Carbon\Carbon::parse($h['last_watched_at'])->diffForHumans() }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
