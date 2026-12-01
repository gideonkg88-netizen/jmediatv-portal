@extends('layouts.app')
@section('title', 'Streamers')

@section('content')
<div class="page-head">
    <div>
        <h1>Streamers</h1>
        <p class="muted">Viewer accounts: {{ number_format($data['summary']['streamers']) }} in total, {{ number_format($data['summary']['subscribed']) }} with an active plan.</p>
    </div>
    <form class="toolbar" method="get">
        <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Name, email or phone" aria-label="Search">
        <select name="plan" aria-label="Plan">
            @foreach (['all' => 'Everyone', 'active' => 'Active plan', 'inactive' => 'No active plan'] as $value => $label)
                <option value="{{ $value }}" @selected($filters['plan'] === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn secondary" type="submit">Show</button>
    </form>
</div>

<div class="card">
    @if (empty($data['streamers']))
        <div class="empty">No streamers match.</div>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr><th>Streamer</th><th>Phone</th><th>Plan</th><th class="num">Paid</th><th class="num">Payments</th><th class="num">Watched</th><th>Last watched</th><th>Joined</th></tr></thead>
                <tbody>
                @foreach ($data['streamers'] as $s)
                    <tr>
                        <td><a href="{{ route('streamers.show', $s['id']) }}"><strong>{{ $s['display_name'] ?: '—' }}</strong></a><br><span class="small muted">{{ $s['email'] }}</span></td>
                        <td>{{ $s['phone'] ?: '—' }}</td>
                        <td>
                            @if ($s['plan_active'])
                                <span class="badge active">{{ $s['plan_name'] ?: 'Active' }}</span><br>
                                <span class="small muted">until {{ $s['plan_expires_at'] ? \Carbon\Carbon::parse($s['plan_expires_at'])->format('j M Y') : 'no end date' }}</span>
                            @else
                                <span class="badge expired">None</span>
                            @endif
                        </td>
                        <td class="num">{{ kes($s['paid_kes'], 0) }}</td>
                        <td class="num">{{ $s['payments'] }}</td>
                        <td class="num">{{ hrs($s['watch_hours']) }}</td>
                        <td class="small">{{ $s['last_watched_at'] ? \Carbon\Carbon::parse($s['last_watched_at'])->diffForHumans() : 'Never' }}</td>
                        <td class="small muted">{{ \Carbon\Carbon::parse($s['created_at'])->format('j M Y') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.pager', ['total' => $data['total'], 'perPage' => $perPage, 'page' => $page])
    @endif
</div>
@endsection
