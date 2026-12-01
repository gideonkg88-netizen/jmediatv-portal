@extends('layouts.app')
@section('title', 'Plans')
@php $manage = portal_can('manage_plans'); @endphp

@section('content')
<div class="page-head">
    <div>
        <h1>Plans</h1>
        <p class="muted">What customers can buy with M-Pesa. Every plan is one screen at a time. Paying early never loses days:
            each payment adds the plan's days to the time left.</p>
    </div>
</div>

<div class="grid {{ $manage ? 'two' : '' }}">
    <div class="card">
        @if (empty($plans))
            <div class="empty">No plans yet.@if ($manage) Create the first one.@endif</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Plan</th><th class="num">Price</th><th class="num">Length</th><th>On sale</th>
                        <th class="num">Subscribers</th><th class="num">Payments</th>@if ($manage)<th></th>@endif</tr></thead>
                    <tbody>
                    @foreach ($plans as $p)
                        <tr @unless ($p['active']) style="opacity: .65" @endunless>
                            <td><strong>{{ $p['name'] }}</strong><br><span class="small muted">{{ $p['code'] }} · 1 screen</span></td>
                            <td class="num">{{ $p['currency'] }} {{ number_format($p['price']) }}</td>
                            <td class="num">{{ $p['period_days'] }} {{ Str::plural('day', $p['period_days']) }}</td>
                            <td><span class="badge {{ $p['active'] ? 'active' : 'expired' }}">{{ $p['active'] ? 'Yes' : 'Retired' }}</span></td>
                            <td class="num">{{ number_format($p['active_subscribers']) }}</td>
                            <td class="num">{{ number_format($p['payments']) }}</td>
                            @if ($manage)
                                <td class="num">
                                    <details style="display: inline-block; text-align: left">
                                        <summary class="btn secondary small">Edit</summary>
                                        <form class="card" method="post" action="{{ route('plans.update', $p['code']) }}"
                                              style="position: absolute; right: 32px; z-index: 5; width: 320px; margin-top: 6px">
                                            @csrf @method('patch')
                                            <div class="field"><label>Name</label><input type="text" name="name" value="{{ $p['name'] }}" required maxlength="80"></div>
                                            <div class="form-grid">
                                                <div class="field"><label>Price (KES)</label><input type="number" name="price" value="{{ $p['price'] }}" min="1" step="1" required></div>
                                                <div class="field"><label>Days</label><input type="number" name="period_days" value="{{ $p['period_days'] }}" min="1" required></div>
                                            </div>
                                            <div class="field"><label>Display order</label><input type="number" name="sort" value="{{ $p['sort'] }}" min="0">
                                                <div class="hint">Lower numbers show first in the apps.</div></div>
                                            <div class="field">
                                                <input type="hidden" name="active" value="0">
                                                <label class="check"><input type="checkbox" name="active" value="1" @checked($p['active'])> On sale</label>
                                                <div class="hint">Untick to retire the plan. Existing subscribers keep their time.</div>
                                            </div>
                                            <p class="small muted" style="margin-top: 0">A new price applies to new payments only.</p>
                                            <button class="btn small" type="submit">Save plan</button>
                                        </form>
                                    </details>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @if ($manage)
        <form class="card" method="post" action="{{ route('plans.store') }}">
            @csrf
            <h2 style="margin-bottom: 6px">New plan</h2>
            <p class="muted" style="margin-top: 0">Customers pay the price with M-Pesa and get the number of days. One screen at a time.</p>
            <div class="field">
                <label for="name">Name</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required maxlength="80" placeholder="e.g. Weekly">
            </div>
            <div class="form-grid">
                <div class="field">
                    <label for="price">Price (KES)</label>
                    <input id="price" type="number" name="price" value="{{ old('price') }}" min="1" step="1" required>
                    <div class="hint">Whole shillings: M-Pesa doesn't take cents.</div>
                </div>
                <div class="field">
                    <label for="period_days">Days</label>
                    <input id="period_days" type="number" name="period_days" value="{{ old('period_days', 30) }}" min="1" required>
                </div>
            </div>
            <div class="form-grid">
                <div class="field">
                    <label for="code">Code</label>
                    <input id="code" type="text" name="code" value="{{ old('code') }}" placeholder="made from the name" pattern="[a-z0-9]+(-[a-z0-9]+)*">
                    <div class="hint">Used by the apps. Can't be changed later.</div>
                </div>
                <div class="field">
                    <label for="sort">Display order</label>
                    <input id="sort" type="number" name="sort" value="{{ old('sort', 0) }}" min="0">
                </div>
            </div>
            <div class="field">
                <input type="hidden" name="active" value="0">
                <label class="check"><input type="checkbox" name="active" value="1" @checked(old('active', true))> On sale now</label>
            </div>
            <button class="btn" type="submit">Create plan</button>
        </form>
    @endif
</div>
@endsection
