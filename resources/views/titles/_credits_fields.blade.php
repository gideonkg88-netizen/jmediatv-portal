{{-- Release date, cast and production inputs. $t is the title (or null when creating). --}}
@php
    $prod = $t['production'] ?? [];
    $standard = ['companies', 'directors', 'producers', 'writers', 'country', 'language'];
    $extra = array_diff_key($prod, array_flip($standard));
    $castText = collect($t['cast'] ?? [])->map(fn ($c) => rtrim(implode(' | ', [
        $c['name'], $c['character'] ?? '', $c['role'] ?? '', $c['photo'] ?? '']), ' |'))->implode("\n");
    $list = fn ($key) => implode(', ', $prod[$key] ?? []);
@endphp
<div class="field">
    <label for="release_date">Official release date</label>
    <input id="release_date" type="date" name="release_date" value="{{ old('release_date', $t['release_date'] ?? '') }}">
    <div class="hint">Also sets the year if the year is empty.</div>
</div>
<div class="field">
    <label for="cast">Cast</label>
    <textarea id="cast" name="cast" rows="5" placeholder="Wanjiru Kamau | Nia Mwende | Lead&#10;Brian Ochieng | Detective Otieno | Lead">{{ old('cast', $castText) }}</textarea>
    <div class="hint">One person per line, in billing order: <code>Name | Character | Role</code>. Character and role are optional
        (role is e.g. Lead, Supporting, Guest, Voice). Add <code>| photo URL</code> as a fourth part for a headshot.</div>
</div>
<h3 style="margin: 18px 0 10px">Production</h3>
<div class="form-grid">
    <div class="field"><label for="p_companies">Production companies</label>
        <input id="p_companies" type="text" name="production_companies" value="{{ old('production_companies', $list('companies')) }}"></div>
    <div class="field"><label for="p_directors">Directors</label>
        <input id="p_directors" type="text" name="production_directors" value="{{ old('production_directors', $list('directors')) }}"></div>
    <div class="field"><label for="p_producers">Producers</label>
        <input id="p_producers" type="text" name="production_producers" value="{{ old('production_producers', $list('producers')) }}"></div>
    <div class="field"><label for="p_writers">Writers</label>
        <input id="p_writers" type="text" name="production_writers" value="{{ old('production_writers', $list('writers')) }}"></div>
    <div class="field"><label for="p_country">Country</label>
        <input id="p_country" type="text" name="production_country" value="{{ old('production_country', $prod['country'] ?? '') }}" maxlength="80"></div>
    <div class="field"><label for="p_language">Language</label>
        <input id="p_language" type="text" name="production_language" value="{{ old('production_language', $prod['language'] ?? '') }}" maxlength="80"></div>
</div>
<div class="hint" style="margin-top: -6px">Separate several names with commas.@if ($extra) Other production details ({{ implode(', ', array_keys($extra)) }}) are kept as they are.@endif</div>
<input type="hidden" name="production_extra" value="{{ json_encode((object) $extra) }}">
