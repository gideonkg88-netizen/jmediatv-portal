{{-- Read-only release date, cast and production for a title $t. --}}
@php
    $prod = $t['production'] ?? [];
    $people = ['directors' => 'Directed by', 'writers' => 'Written by', 'producers' => 'Produced by', 'companies' => 'Production'];
@endphp
@if (!empty($t['release_date']))
    <p style="margin: 0 0 10px"><strong>Released</strong> {{ \Carbon\Carbon::parse($t['release_date'])->format('j F Y') }}</p>
@endif
@if (!empty($t['cast']))
    <h3 style="margin: 14px 0 8px">Cast</h3>
    <div class="table-wrap" style="margin: 0">
        <table>
            <tbody>
            @foreach ($t['cast'] as $c)
                <tr>
                    <td style="padding-left: 0"><strong>{{ $c['name'] }}</strong></td>
                    <td class="muted">{{ $c['character'] ?? '' }}</td>
                    <td>@if (!empty($c['role']))<span class="badge subscriptions">{{ $c['role'] }}</span>@endif</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
@if (array_filter($prod))
    <h3 style="margin: 16px 0 8px">Production</h3>
    @foreach ($people as $key => $label)
        @if (!empty($prod[$key]))<p style="margin: 0 0 4px"><span class="muted">{{ $label }}</span> {{ implode(', ', $prod[$key]) }}</p>@endif
    @endforeach
    @if (!empty($prod['country']) || !empty($prod['language']))
        <p style="margin: 0 0 4px"><span class="muted">Country / language</span> {{ implode(' · ', array_filter([$prod['country'] ?? null, $prod['language'] ?? null])) }}</p>
    @endif
    @if (!empty($prod['notes']))<p class="small muted" style="margin: 6px 0 0">{{ $prod['notes'] }}</p>@endif
@endif
@if (empty($t['release_date']) && empty($t['cast']) && !array_filter($prod))
    <p class="muted">No release date, cast or production details yet.</p>
@endif
