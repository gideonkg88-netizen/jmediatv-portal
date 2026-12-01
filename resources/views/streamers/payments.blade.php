@extends('layouts.app')
@section('title', 'Payments')
@php $sum = $data['summary']; @endphp

@section('content')
<div class="page-head">
    <div>
        <h1>Payments</h1>
        <p class="muted">M-Pesa subscription payments{{ $filters['month'] ? ' started in ' . month_label($filters['month']) : ', all time' }}.</p>
    </div>
    <form class="toolbar" method="get">
        <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Email, phone or receipt" aria-label="Search">
        <input type="month" name="month" value="{{ $filters['month'] }}" aria-label="Month">
        <select name="status" aria-label="Status">
            @foreach (['all' => 'Any status', 'succeeded' => 'Succeeded', 'pending' => 'Pending', 'failed' => 'Failed'] as $value => $label)
                <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn secondary" type="submit">Show</button>
    </form>
</div>

<div class="grid kpis">
    @include('partials.kpi', ['label' => 'Received', 'value' => kes($sum['received_kes'], 0), 'money' => true, 'note' => $sum['succeeded'] . ' succeeded'])
    <div class="card kpi">
        <div class="label">Pending</div>
        <div class="value">{{ number_format($sum['pending']) }}</div>
        <div class="note">Waiting for the M-Pesa PIN, or for M-Pesa to answer</div>
        @if (portal_can('check_payments') && $sum['pending'] > 0)
            <form method="post" action="{{ route('payments.check-pending') }}" style="margin-top: 10px"
                  onsubmit="this.querySelector('button').disabled = true; this.querySelector('button').textContent = 'Checking…'">
                @csrf
                <button class="btn small" type="submit">Check all pending with M-Pesa</button>
            </form>
        @endif
    </div>
    @include('partials.kpi', ['label' => 'Failed', 'value' => number_format($sum['failed']), 'note' => 'Cancelled, wrong PIN, no balance…'])
</div>

<div class="card">
    @if (empty($data['payments']))
        <div class="empty">No payments match.</div>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr><th>Date</th><th>Streamer</th><th>Plan</th><th class="num">Amount</th><th>M-Pesa number</th><th>Status</th><th>Receipt</th>@if (portal_can('check_payments'))<th></th>@endif</tr></thead>
                <tbody>
                @foreach ($data['payments'] as $p)
                    <tr>
                        <td class="small">{{ \Carbon\Carbon::parse($p['created_at'])->timezone('Africa/Nairobi')->format('j M Y, H:i') }}</td>
                        <td><a href="{{ route('streamers.show', $p['account_id']) }}">{{ $p['display_name'] ?: $p['email'] }}</a><br><span class="small muted">{{ $p['email'] }}</span></td>
                        <td>{{ $p['plan_name'] }}</td>
                        <td class="num">{{ $p['currency'] }} {{ number_format($p['amount']) }}</td>
                        <td>{{ $p['phone'] }}</td>
                        <td>@include('streamers.status', ['p' => $p])</td>
                        <td>{{ $p['receipt'] ?: '—' }}</td>
                        @if (portal_can('check_payments'))
                            <td class="num">@include('streamers.check', ['p' => $p])</td>
                        @endif
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.pager', ['total' => $data['total'], 'perPage' => $perPage, 'page' => $page])
    @endif
</div>
@endsection
