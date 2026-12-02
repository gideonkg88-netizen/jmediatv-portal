{{-- One cast member. $i is the row number (or __i__ in the template); $c the member. --}}
<li class="cast-row">
    <span class="cast-num" data-cast-num>{{ is_int($i) ? $i + 1 : '' }}</span>
    <div class="field">
        <label for="cast-name-{{ $i }}">Actor's name</label>
        <input type="text" id="cast-name-{{ $i }}" name="cast[{{ $i }}][name]" value="{{ $c['name'] ?? '' }}" placeholder="e.g. Wanjiru Kamau" maxlength="200" autocomplete="off">
    </div>
    <div class="field">
        <label for="cast-character-{{ $i }}">Character they play</label>
        <input type="text" id="cast-character-{{ $i }}" name="cast[{{ $i }}][character]" value="{{ $c['character'] ?? '' }}" placeholder="e.g. Nia Mwende" maxlength="200" autocomplete="off">
    </div>
    <div class="field">
        <label for="cast-role-{{ $i }}">Role</label>
        <input type="text" id="cast-role-{{ $i }}" name="cast[{{ $i }}][role]" value="{{ $c['role'] ?? '' }}" placeholder="Lead, Supporting…" list="cast-roles" maxlength="60" autocomplete="off">
    </div>
    <div class="field">
        <label for="cast-photo-{{ $i }}">Photo (optional)</label>
        <input type="text" id="cast-photo-{{ $i }}" name="cast[{{ $i }}][photo]" value="{{ $c['photo'] ?? '' }}" placeholder="https://… or /images/…" maxlength="500" autocomplete="off">
    </div>
    <div class="cast-actions">
        <button type="button" class="icon" data-act="up" title="Move up" aria-label="Move up">↑</button>
        <button type="button" class="icon" data-act="down" title="Move down" aria-label="Move down">↓</button>
        <button type="button" class="icon danger" data-act="remove" title="Remove" aria-label="Remove">✕</button>
    </div>
</li>
