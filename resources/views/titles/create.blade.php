@extends('layouts.app')
@section('title', 'New title')

@section('content')
<p class="small"><a href="{{ route('titles.index') }}">‹ Titles</a></p>
<div class="page-head"><div><h1>New title</h1><p class="muted">Starts as a draft. Add posters and videos next, then publish.</p></div></div>

<form class="card" method="post" action="{{ route('titles.store') }}" style="max-width: 760px">
    @csrf
    <div class="form-grid">
        <div class="field">
            <label for="name">Name</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required maxlength="200">
        </div>
        <div class="field">
            <label for="kind">Type</label>
            <select id="kind" name="kind">
                <option value="film" @selected(old('kind') === 'film')>Film</option>
                <option value="series" @selected(old('kind') === 'series')>Series</option>
            </select>
        </div>
    </div>
    <div class="field">
        <label for="slug">Web address (slug)</label>
        <input id="slug" type="text" name="slug" value="{{ old('slug') }}" placeholder="made from the name if left empty" pattern="[a-z0-9]+(-[a-z0-9]+)*">
        <div class="hint">Lowercase letters, numbers and dashes, e.g. <code>nairobi-nights</code>.</div>
    </div>
    <div class="field">
        <label for="synopsis">Synopsis</label>
        <textarea id="synopsis" name="synopsis" maxlength="5000">{{ old('synopsis') }}</textarea>
    </div>
    <div class="form-grid">
        <div class="field"><label for="year">Year</label><input id="year" type="number" name="year" min="1880" max="2100" value="{{ old('year') }}"></div>
        <div class="field"><label for="rating">Age rating</label><input id="rating" type="text" name="rating" value="{{ old('rating') }}" placeholder="e.g. 16"></div>
        <div class="field"><label for="genres">Genres</label><input id="genres" type="text" name="genres" value="{{ old('genres') }}" placeholder="drama, thriller"></div>
    </div>
    @include('titles._credits_fields', ['t' => null])

    <h2 style="margin: 10px 0 14px">{{ portal_can('manage_terms') ? 'Contract' : 'Owner' }}</h2>
    <div class="form-grid">
        <div class="field">
            <label for="creator_id">Creator (owner)</label>
            <select id="creator_id" name="creator_id">
                <option value="">{{ portal_can('manage_terms') ? 'Unassigned: earnings go to the platform' : 'Unassigned' }}</option>
                @foreach ($creators as $c)
                    <option value="{{ $c['id'] }}" @selected(old('creator_id') === $c['id'])>{{ $c['display_name'] ?: $c['email'] }} ({{ $c['email'] }})</option>
                @endforeach
            </select>
            <div class="hint">Not listed? <a href="{{ route('people.index', 'creators') }}">Add the creator</a> first.</div>
        </div>
        @if (portal_can('manage_terms'))
        <div class="field">
            <label for="creator_share_pct">Creator share (%)</label>
            <input id="creator_share_pct" type="number" name="creator_share_pct" step="0.01" min="0" max="100"
                   value="{{ old('creator_share_pct', $me['default_creator_share_pct']) }}" required>
        </div>
        <div class="field">
            <label for="contract_status">Contract</label>
            <select id="contract_status" name="contract_status">
                <option value="active">Active: earns</option>
                <option value="expired" @selected(old('contract_status') === 'expired')>Expired: earns nothing</option>
            </select>
        </div>
        @endif
    </div>
    <button class="btn" type="submit">Create title</button>
</form>
@endsection
