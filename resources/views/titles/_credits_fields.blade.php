{{-- Release date, cast and production inputs. $t is the title (or null when creating). --}}
@php
    $prod = $t['production'] ?? [];
    $standard = ['companies', 'directors', 'producers', 'writers', 'country', 'language'];
    $extra = array_diff_key($prod, array_flip($standard));
    // Rows to show: what was just submitted (after a validation error), else the saved cast, plus one empty row.
    $castRows = old('cast', $t['cast'] ?? []);
    $castRows = is_array($castRows) ? array_values($castRows) : [];
    $castRows[] = [];
    $list = fn ($key) => implode(', ', $prod[$key] ?? []);
@endphp
<div class="field">
    <label for="release_date">Official release date</label>
    <input id="release_date" type="date" name="release_date" value="{{ old('release_date', $t['release_date'] ?? '') }}">
    <div class="hint">Also sets the year if the year is empty.</div>
</div>
<fieldset class="cast-editor" data-cast>
    <legend>Cast</legend>
    <p class="hint" style="margin: 0 0 10px">
        Add one row per person, in billing order (top billing first). Only the actor's name is required.
        Use ↑ ↓ to reorder.
    </p>
    <div class="cast-head" aria-hidden="true">
        <span>#</span><span>Actor's name</span><span>Character they play</span><span>Role</span><span>Photo (optional)</span><span></span>
    </div>
    <ol class="cast-rows" data-cast-rows>
        @foreach ($castRows as $i => $c)
            @include('titles._cast_row', ['i' => $i, 'c' => $c])
        @endforeach
    </ol>
    <template data-cast-template>@include('titles._cast_row', ['i' => '__i__', 'c' => []])</template>
    <datalist id="cast-roles">
        <option value="Lead"><option value="Supporting"><option value="Guest"><option value="Cameo"><option value="Voice"><option value="Narrator">
    </datalist>
    <button type="button" class="btn secondary" data-cast-add style="margin-top: 8px">+ Add cast member</button>
    <div class="hint" style="margin-top: 8px">
        <b>Actor's name</b>: the real person, e.g. Wanjiru Kamau.
        <b>Character</b>: who they play in the film, e.g. Nia Mwende.
        <b>Role</b>: how big the part is: Lead, Supporting, Guest, Cameo or Voice.
        <b>Photo</b>: a link to a headshot (https://…), or an image path on the server such as /images/cast/wanjiru.jpg.
    </div>
</fieldset>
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

@once
    @push('scripts')
        <script>
            // Cast rows: add, remove and reorder; names are renumbered so the order is the billing order.
            document.querySelectorAll('[data-cast]').forEach((box) => {
                const list = box.querySelector('[data-cast-rows]');
                const template = box.querySelector('[data-cast-template]').innerHTML;
                const renumber = () => [...list.children].forEach((row, i) => {
                    row.querySelector('[data-cast-num]').textContent = i + 1;
                    row.querySelectorAll('[name^="cast["]').forEach((input) => {
                        input.name = input.name.replace(/^cast\[[^\]]*\]/, `cast[${i}]`);
                    });
                    row.querySelectorAll('[id^="cast-"]').forEach((input) => {
                        const label = row.querySelector(`label[for="${input.id}"]`);
                        input.id = input.id.replace(/-\d+$|-__i__$/, `-${i}`);
                        if (label) label.htmlFor = input.id;
                    });
                });
                box.querySelector('[data-cast-add]').addEventListener('click', () => {
                    list.insertAdjacentHTML('beforeend', template);
                    renumber();
                    list.lastElementChild.querySelector('input').focus();
                });
                list.addEventListener('click', (e) => {
                    const btn = e.target.closest('button[data-act]');
                    if (!btn) return;
                    const row = btn.closest('li');
                    if (btn.dataset.act === 'remove') {
                        row.remove();
                        if (!list.children.length) list.insertAdjacentHTML('beforeend', template);
                    } else if (btn.dataset.act === 'up' && row.previousElementSibling) {
                        list.insertBefore(row, row.previousElementSibling);
                    } else if (btn.dataset.act === 'down' && row.nextElementSibling) {
                        list.insertBefore(row.nextElementSibling, row);
                    }
                    renumber();
                });
                renumber();
            });
        </script>
    @endpush
@endonce
