@extends('layouts.app')
@php $v = $data['video']; @endphp
@section('title', 'Viewers · ' . $v['name'])

@section('content')
<p class="small"><a href="{{ route('titles.show', ['title' => $v['title_id'], 'tab' => 'videos']) }}">‹ {{ $v['title_name'] }}</a></p>
<div class="page-head">
    <div>
        <h1>Viewers: {{ $v['name'] }}@if ($v['season'] !== null) <span class="muted">S{{ $v['season'] }} E{{ $v['episode'] }}</span>@endif</h1>
        <p class="muted">{{ number_format($data['total']) }} {{ Str::plural('viewer', $data['total']) }}{{ $month ? ' in ' . month_label($month) : ', all time' }}. Unique hours earn; repeat viewing doesn't.</p>
    </div>
    <form class="toolbar" method="get">
        <input type="month" name="month" value="{{ $month }}" aria-label="Month">
        <button class="btn secondary" type="submit">Show</button>
        @if ($month)<a class="btn secondary" href="{{ url()->current() }}">All time</a>@endif
    </form>
</div>

<div class="card">
    @if (empty($data['viewers']))
        <div class="empty">No one has watched this video{{ $month ? ' in ' . month_label($month) : '' }}.</div>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr><th>Viewer</th><th>Phone</th><th class="num">Unique hrs</th><th class="num">Total hrs</th><th class="num">Plays</th><th>Progress</th><th>First watched</th><th>Last watched</th></tr></thead>
                <tbody>
                @foreach ($data['viewers'] as $r)
                    <tr>
                        <td>
                            @if (portal_can('view_billing'))
                                <a href="{{ route('streamers.show', $r['account_id']) }}"><strong>{{ $r['display_name'] ?: '—' }}</strong></a>
                            @else
                                <strong>{{ $r['display_name'] ?: '—' }}</strong>
                            @endif
                            <br><span class="small muted">{{ $r['email'] }}</span>
                        </td>
                        <td>{{ $r['phone'] ?: '—' }}</td>
                        <td class="num">{{ number_format($r['unique_hours'], 2) }}</td>
                        <td class="num muted">{{ number_format($r['watch_hours'], 2) }}</td>
                        <td class="num">{{ $r['plays'] }}</td>
                        <td style="min-width: 110px">
                            @if ($r['completed'])<span class="badge active">Finished</span>
                            @elseif ($r['progress_pct'] !== null)<div class="bar"><span style="width: {{ $r['progress_pct'] }}%"></span></div><span class="small muted">{{ $r['progress_pct'] }}%</span>
                            @else — @endif
                        </td>
                        <td class="small">{{ \Carbon\Carbon::parse($r['first_watched_at'])->timezone('Africa/Nairobi')->format('j M Y, H:i') }}</td>
                        <td class="small">{{ \Carbon\Carbon::parse($r['last_watched_at'])->timezone('Africa/Nairobi')->format('j M Y, H:i') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.pager', ['total' => $data['total'], 'perPage' => 100, 'page' => $page])
    @endif
</div>
@endsection
