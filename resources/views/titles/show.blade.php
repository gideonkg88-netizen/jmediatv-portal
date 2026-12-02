@extends('layouts.app')
@php
    $staff = portal_can('view_catalog'); // JammoTV team (admin, staff, finance): sees every title
    $money = portal_can('view_revenue') || $portalUser['role'] === 'creator'; // earnings: admin, finance, the creator
    $pool = portal_can('view_revenue'); // pool, shares, platform cut, subscription revenue: admin, finance
    $t = $d['title'];
    $tot = $d['totals'];
    $poster = api_image($t['poster']);
    $backdrop = api_image($t['backdrop']);
    // The four artwork shapes the apps and website use.
    $artwork = [
        'poster' => ['Poster', 'Portrait, 2:3, e.g. 600×900. Poster cards and Top 10', $poster],
        'backdrop' => ['Backdrop', 'Landscape, 16:9, e.g. 1920×1080. TV and desktop hero, details page', $backdrop],
        'thumbnail' => ['Thumbnail', 'Landscape, 16:9, small, e.g. 800×450. Continue watching and episode cards', api_image($t['thumbnail'] ?? null)],
        'mobile_backdrop' => ['Mobile backdrop', 'Portrait, 9:16, e.g. 1080×1920. Full-screen hero on phones', api_image($t['mobile_backdrop'] ?? null)],
    ];
@endphp
@section('title', $t['name'])

@section('content')
<p class="small"><a href="{{ route('titles.index') }}">‹ {{ $staff ? 'Titles' : 'My titles' }}</a></p>

<div class="title-hero">
    <div class="poster" @if ($poster) style="background-image: url('{{ $poster }}')" @endif></div>
    <div style="flex: 1; min-width: 0">
        <h1>{{ $t['name'] }}</h1>
        <div class="meta">
            <span class="badge {{ $t['published'] ? 'live' : 'draft' }}">{{ $t['published'] ? 'Live' : 'Draft' }}</span>
            <span class="badge {{ $t['contract_status'] }}">{{ $t['contract_status'] === 'active' ? 'Active contract' : 'Contract expired' }}</span>
            <span>{{ ucfirst($t['kind']) }}</span>
            @if (!empty($t['release_date']))<span>· Released {{ \Carbon\Carbon::parse($t['release_date'])->format('j M Y') }}</span>
            @elseif ($t['year'])<span>· {{ $t['year'] }}</span>@endif
            @if ($t['rating'])<span>· {{ $t['rating'] }}+</span>@endif
            @if ($t['genres'])<span>· {{ implode(', ', array_map('ucfirst', $t['genres'])) }}</span>@endif
        </div>
        @if (!empty($t['production']['directors']))
            <div class="meta"><span>Directed by {{ implode(', ', $t['production']['directors']) }}</span></div>
        @endif
        <div class="meta">
            <span>Creator: <strong>{{ $t['creator_name'] ?? ($money ? 'Unassigned (earnings go to the platform)' : 'Unassigned') }}</strong></span>
            @if ($money)<span>· Split <strong>{{ (float) $t['creator_share_pct'] }}/{{ 100 - (float) $t['creator_share_pct'] }}</strong> creator/platform</span>@endif
        </div>
    </div>
</div>

<nav class="tabs">
    @foreach (['performance' => $money ? 'Performance & earnings' : 'Performance', 'details' => $staff ? 'Details' : 'About', 'videos' => 'Videos'] as $key => $label)
        <a class="{{ $tab === $key ? 'active' : '' }}" href="{{ route('titles.show', ['title' => $t['id'], 'tab' => $key, 'year' => $year]) }}">{{ $label }}</a>
    @endforeach
</nav>

@if ($tab === 'performance')
    <div class="page-head" style="margin-bottom: 14px">
        <h2>{{ $year }}</h2>
        <div class="toolbar">
            <a class="btn secondary small" href="{{ route('titles.show', ['title' => $t['id'], 'year' => $year - 1]) }}">‹ {{ $year - 1 }}</a>
            @if ($year < now()->year)
                <a class="btn secondary small" href="{{ route('titles.show', ['title' => $t['id'], 'year' => $year + 1]) }}">{{ $year + 1 }} ›</a>
            @endif
        </div>
    </div>

    <div class="grid kpis">
        @if ($money)
            @include('partials.kpi', ['label' => ($staff ? 'Creator earnings ' : 'Your earnings ') . $year, 'value' => kes($tot['creator_payout_kes']), 'money' => true,
                'note' => $pool ? 'Platform keeps ' . kes($tot['platform_share_kes']) : null])
        @endif
        @include('partials.kpi', ['label' => $staff ? 'Unique watch time' : 'Watchtime (hrs)', 'value' => hrs($tot['unique_hours']),
            'note' => $staff ? hrs($tot['repeat_hours']) . ' of repeat views (not paid)' : null])
        @include('partials.kpi', ['label' => 'Plays', 'value' => number_format($tot['plays'])])
    </div>

    <div class="card">
        <div class="card-head"><h2>Month by month</h2><span class="muted small">{{ $staff ? 'Unique watch hours' : 'Watchtime in hours' }} (bars)@if ($money) and {{ $staff ? 'creator earnings' : 'your earnings' }} (line)@endif</span></div>
        <div class="chart-box"><canvas id="months"></canvas></div>
    </div>

    <div class="card">
        <div class="card-head"><h2>{{ $money ? 'Earnings statement' : 'Month by month' }}</h2></div>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Month</th>
                    <th class="num">{{ $staff ? 'Unique hrs' : 'Watchtime (hrs)' }}</th>
                    @if ($staff)<th class="num">Repeat hrs</th>@endif
                    <th class="num">Viewers</th>
                    @if ($pool)
                        <th class="num">Paid hrs, all titles</th>
                        <th class="num">Share</th>
                        <th class="num">Pool</th>
                        <th class="num">Content revenue</th>
                        <th class="num">Creator ({{ (float) $t['creator_share_pct'] }}%)</th>
                        <th class="num">Platform</th>
                    @else
                        <th class="num">Plays</th>
                        @if ($money)<th class="num">Your earnings</th>@endif
                    @endif
                </tr>
                </thead>
                <tbody>
                @foreach ($d['months'] as $m)
                    <tr>
                        <td>{{ month_label($m['month']) }}</td>
                        <td class="num">{{ number_format($m['unique_hours'], 2) }}</td>
                        @if ($staff)<td class="num muted">{{ number_format($m['repeat_hours'], 2) }}</td>@endif
                        <td class="num">{{ number_format($m['viewers']) }}</td>
                        @if ($pool)
                            <td class="num muted">{{ number_format($m['active_unique_hours'], 2) }}</td>
                            <td class="num">{{ pct($m['share_pct']) }}</td>
                            <td class="num muted">{{ kes($m['pool_kes'], 0) }}</td>
                            <td class="num">{{ kes($m['content_revenue_kes']) }}</td>
                            <td class="num"><strong>{{ kes($m['creator_payout_kes']) }}</strong></td>
                            <td class="num">{{ kes($m['platform_share_kes']) }}</td>
                        @else
                            <td class="num">{{ number_format($m['plays']) }}</td>
                            @if ($money)<td class="num"><strong>{{ kes($m['creator_payout_kes']) }}</strong></td>@endif
                        @endif
                    </tr>
                @endforeach
                </tbody>
                <tfoot>
                <tr>
                    <td>Total</td>
                    <td class="num">{{ number_format($tot['unique_hours'], 2) }}</td>
                    @if ($staff)<td class="num">{{ number_format($tot['repeat_hours'], 2) }}</td>@endif
                    <td></td>
                    @if ($pool)
                        <td></td><td></td><td></td>
                        <td class="num">{{ kes($tot['content_revenue_kes']) }}</td>
                        <td class="num">{{ kes($tot['creator_payout_kes']) }}</td>
                        <td class="num">{{ kes($tot['platform_share_kes']) }}</td>
                    @else
                        <td class="num">{{ number_format($tot['plays']) }}</td>
                        @if ($money)<td class="num">{{ kes($tot['creator_payout_kes']) }}</td>@endif
                    @endif
                </tr>
                </tfoot>
            </table>
        </div>
        @if ($money)
        <p class="method" style="margin: 16px 0 0">
            <strong>How earnings are worked out.</strong>
            @if ($pool)
                Each month, this title's share = its unique watch hours ÷ the unique watch hours of every title on an
                active contract. Content revenue = share × that month's pool. The creator receives
                {{ (float) $t['creator_share_pct'] }}% of the content revenue.
            @else
                JammoTV shares each month's creator revenue between titles by watchtime, and you receive your
                agreed {{ (float) $t['creator_share_pct'] }}% of this title's part.
            @endif
            @if ($pool)Unique means each viewer is counted once for each part of a video, so rewatching earns nothing.@endif
            Calculated by JammoTV.
            @if ($t['contract_status'] === 'expired')<br><strong>This title's contract has expired, so it currently earns nothing.</strong>@endif
        </p>
        @endif
    </div>
@elseif ($tab === 'details' && !portal_can('manage_content'))
    <div class="card" style="max-width: 760px">
        <h2 style="margin-bottom: 12px">About this title</h2>
        <p style="white-space: pre-line; margin-top: 0">{{ $t['synopsis'] ?: 'No synopsis yet.' }}</p>
        <div class="meta" style="margin-bottom: 16px">
            <span>{{ ucfirst($t['kind']) }}</span>
            @if ($t['year'])<span>· {{ $t['year'] }}</span>@endif
            @if ($t['rating'])<span>· Rated {{ $t['rating'] }}+</span>@endif
            @if ($t['genres'])<span>· {{ implode(', ', array_map('ucfirst', $t['genres'])) }}</span>@endif
        </div>
        @include('titles._credits', ['t' => $t])
        @if ($backdrop)
            <img src="{{ $backdrop }}" alt="Backdrop" style="width: 100%; border-radius: 8px; margin-top: 16px">
        @endif
        <p class="method" style="margin: 16px 0 0">
            @if ($staff)Your role can view titles but not change them. Admins and staff manage titles, artwork and videos.
            @else JammoTV staff manage titles, artwork and videos. To change anything here, contact your JammoTV account manager.@endif
        </p>
    </div>
@elseif ($tab === 'details')
    <div class="grid two">
        <form class="card" method="post" action="{{ route('titles.update', $t['id']) }}">
            @csrf @method('patch')
            <h2 style="margin-bottom: 16px">Details</h2>
            <div class="field">
                <label for="name">Name</label>
                <input id="name" type="text" name="name" value="{{ old('name', $t['name']) }}" required maxlength="200">
            </div>
            <div class="field">
                <label for="synopsis">Synopsis</label>
                <textarea id="synopsis" name="synopsis" maxlength="5000">{{ old('synopsis', $t['synopsis']) }}</textarea>
            </div>
            <div class="form-grid">
                <div class="field">
                    <label for="year">Year</label>
                    <input id="year" type="number" name="year" value="{{ old('year', $t['year']) }}" min="1880" max="2100">
                </div>
                <div class="field">
                    <label for="rating">Age rating</label>
                    <input id="rating" type="text" name="rating" value="{{ old('rating', $t['rating']) }}" placeholder="e.g. 16" maxlength="10">
                </div>
            </div>
            <div class="field">
                <label for="genres">Genres</label>
                <input id="genres" type="text" name="genres" value="{{ old('genres', implode(', ', $t['genres'])) }}" placeholder="drama, thriller">
                <div class="hint">Separate with commas.</div>
            </div>
            @include('titles._credits_fields', ['t' => $t])

                <h2 style="margin: 22px 0 14px">{{ portal_can('manage_terms') ? 'Contract' : 'Owner' }}</h2>
                <div class="field">
                    <label for="creator_id">Creator (owner)</label>
                    <select id="creator_id" name="creator_id">
                        <option value="">{{ portal_can('manage_terms') ? 'Unassigned: earnings go to the platform' : 'Unassigned' }}</option>
                        @foreach ($creators as $c)
                            <option value="{{ $c['id'] }}" @selected(old('creator_id', $t['creator_id']) === $c['id'])>{{ $c['display_name'] ?: $c['email'] }} ({{ $c['email'] }})</option>
                        @endforeach
                    </select>
                </div>
                @if (portal_can('manage_terms'))
                <div class="form-grid">
                    <div class="field">
                        <label for="creator_share_pct">Creator share (%)</label>
                        <input id="creator_share_pct" type="number" name="creator_share_pct" step="0.01" min="0" max="100"
                               value="{{ old('creator_share_pct', (float) $t['creator_share_pct']) }}" required>
                        <div class="hint">The platform keeps the rest. Standard split is 70/30.</div>
                    </div>
                    <div class="field">
                        <label for="contract_status">Contract</label>
                        <select id="contract_status" name="contract_status">
                            <option value="active" @selected(old('contract_status', $t['contract_status']) === 'active')>Active: earns</option>
                            <option value="expired" @selected(old('contract_status', $t['contract_status']) === 'expired')>Expired: earns nothing</option>
                        </select>
                    </div>
                </div>
                @endif
                <div class="field">
                    <input type="hidden" name="published" value="0">
                    <label class="check"><input type="checkbox" name="published" value="1" @checked(old('published', $t['published']))> Published (visible in the apps)</label>
                </div>
            <button class="btn" type="submit">Save changes</button>
        </form>

        <form class="card" method="post" action="{{ route('titles.artwork', $t['id']) }}">
            @csrf
            @method('PUT')
            <h2 style="margin-bottom: 4px">Artwork</h2>
            <p class="muted small" style="margin-top: 0">
                Images come from the title's HLS folder on the server. Type a file name for each, or leave it empty to
                match by name (<code>*_mobile_thumbnail_*</code>, <code>*_tv_backdrop_*</code>, <code>*_tv_thumbnail_*</code>,
                <code>*_mobile_backdrop_*</code>).
            </p>
            @if (!empty($files['error']))<p class="muted small">{{ $files['error'] }}</p>@endif
            <div class="field">
                <label for="art-folder">HLS folder</label>
                <input id="art-folder" name="folder" value="{{ old('folder', $files['folder'] ?? '') }}" placeholder="DEEPFAKE_hls">
                <div class="hint">Relative to the server's HLS root. Defaults to the folder of the title's first video.</div>
            </div>
            <datalist id="art-files">
                @foreach ($files['files'] ?? [] as $f)<option value="{{ $f['name'] }}">@endforeach
            </datalist>
            @foreach ($artwork as $kind => [$label, $hint, $url])
                @php($match = collect($files['files'] ?? [])->firstWhere('matches', $kind)['name'] ?? null)
                <div class="field" style="display: grid; grid-template-columns: 96px 1fr; gap: 12px; align-items: start">
                    @if ($url)
                        <img src="{{ $url }}" alt="{{ $label }}" style="width: 96px; height: 72px; object-fit: cover; border-radius: 6px; background: var(--bg)">
                    @else
                        <div style="width: 96px; height: 72px; border-radius: 6px; background: var(--bg)" title="No {{ strtolower($label) }} yet"></div>
                    @endif
                    <div>
                        <label for="art-{{ $kind }}">{{ $label }}</label>
                        <input id="art-{{ $kind }}" name="{{ $kind }}" list="art-files" value="{{ old($kind) }}" autocomplete="off"
                               placeholder="{{ $match ?? 'file name' }}">
                        <div class="hint">{{ $hint }}.@if ($match) Empty uses {{ $match }}.@endif</div>
                    </div>
                </div>
            @endforeach
            @if (!empty($files['files']))
                <p class="muted small">In the folder: {{ collect($files['files'])->pluck('name')->implode(', ') }}</p>
            @endif
            <button class="btn secondary" type="submit">Set artwork</button>
        </form>
    </div>
@else
    <div class="card">
        <div class="card-head"><h2>Videos</h2><span class="muted small">Watch time in {{ $year }}</span></div>
        @if (empty($d['videos']))
            <div class="empty">No videos yet.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Video</th><th>Episode</th><th class="num">Runtime</th><th>Stream</th><th class="num">{{ $staff ? 'Unique hrs' : 'Watchtime (hrs)' }}</th>@if ($staff)<th class="num">Total hrs</th>@endif<th class="num">Viewers</th>@if (portal_can('view_people'))<th></th>@endif</tr></thead>
                    <tbody>
                    @foreach ($d['videos'] as $v)
                        <tr>
                            <td>{{ $v['name'] }}</td>
                            <td>{{ $v['season'] !== null ? 'S' . $v['season'] . ' E' . $v['episode'] : '—' }}</td>
                            <td class="num">{{ $v['duration_s'] ? gmdate($v['duration_s'] >= 3600 ? 'G\h i\m' : 'i\m s\s', $v['duration_s']) : '—' }}</td>
                            <td><span class="badge {{ $v['hls_status'] === 'ready' ? 'live' : 'draft' }}">{{ $v['hls_status'] }}</span></td>
                            <td class="num">{{ number_format($v['unique_hours'], 2) }}</td>
                            @if ($staff)<td class="num">{{ number_format($v['watch_hours'], 2) }}</td>@endif
                            <td class="num">{{ number_format($v['viewers']) }}</td>
                            @if (portal_can('view_people'))
                                <td class="num"><a class="btn secondary small" href="{{ route('titles.viewers', ['title' => $t['id'], 'video' => $v['id']]) }}">Viewers</a></td>
                            @endif
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @if (portal_can('manage_content'))
        <form class="card" method="post" action="{{ route('titles.videos.store', $t['id']) }}">
            @csrf
            <h2 style="margin-bottom: 6px">Add a video</h2>
            <p class="muted" style="margin-top: 0">Videos are HLS packages already on the streaming server: a folder containing
                <code>master.m3u8</code>. It's ready to play as soon as it's added.</p>
            <div class="form-grid">
                <div class="field"><label for="v-name">Name</label><input id="v-name" type="text" name="name" value="{{ old('name', $t['kind'] === 'film' ? $t['name'] : '') }}" required></div>
                <div class="field"><label for="hls_dir">HLS folder</label><input id="hls_dir" type="text" name="hls_dir" value="{{ old('hls_dir') }}" placeholder="MY_SERIES_hls/s01e01" required>
                    <div class="hint">Relative to the server's HLS root (STREAMER_HLS_ROOT), containing master.m3u8.</div></div>
            </div>
            <div class="form-grid">
                @if ($t['kind'] === 'series')
                    <div class="field"><label for="season">Season</label><input id="season" type="number" name="season" min="0" value="{{ old('season') }}"></div>
                    <div class="field"><label for="episode">Episode</label><input id="episode" type="number" name="episode" min="0" value="{{ old('episode') }}"></div>
                @endif
                <div class="field"><label for="duration_s">Runtime (seconds)</label><input id="duration_s" type="number" name="duration_s" min="0" value="{{ old('duration_s') }}">
                    <div class="hint">Leave empty to read it from the playlist.</div></div>
                <div class="field"><label for="credits_at_s">Credits start at (seconds)</label><input id="credits_at_s" type="number" name="credits_at_s" min="0" value="{{ old('credits_at_s') }}"></div>
            </div>
            <button class="btn" type="submit">Add video</button>
        </form>
    @endif
@endif
@endsection

@if ($tab === 'performance')
@push('scripts')
<script src="{{ asset('js/vendor/chart.umd.min.js') }}"></script>
<script>
    (function () {
        const months = @json($d['months']);
        new Chart(document.getElementById('months'), {
            data: {
                labels: months.map(m => new Date(m.month + '-01T00:00:00').toLocaleString(undefined, {month: 'short'})),
                datasets: [
                    {type: 'bar', label: @json($staff ? 'Unique hours' : 'Watchtime (hrs)'), data: months.map(m => m.unique_hours), backgroundColor: 'rgba(109, 40, 217, .75)', borderRadius: 4, yAxisID: 'hours'},
@if ($staff)
                    {type: 'bar', label: 'Repeat hours (not paid)', data: months.map(m => m.repeat_hours), backgroundColor: 'rgba(109, 40, 217, .18)', borderRadius: 4, yAxisID: 'hours'},
                    @endif
                    @if ($money)
                    {type: 'line', label: 'Creator earnings (KES)', data: months.map(m => m.creator_payout_kes), borderColor: '#e0448f', backgroundColor: '#e0448f', cubicInterpolationMode: 'monotone', yAxisID: 'kes'},
                    @endif
                ],
            },
            options: {
                maintainAspectRatio: false,
                interaction: {mode: 'index', intersect: false},
                plugins: {legend: {position: 'bottom'}},
                scales: {
                    hours: {position: 'left', stacked: true, beginAtZero: true, title: {display: true, text: 'Hours'}},
                    x: {stacked: true},
                    @if ($money)
                    kes: {position: 'right', beginAtZero: true, grid: {drawOnChartArea: false}, title: {display: true, text: 'KES'}},
                    @endif
                },
            },
        });
    })();
</script>
@endpush
@endif
