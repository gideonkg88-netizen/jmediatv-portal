<div class="card kpi">
    <div class="label">{{ $label }}</div>
    <div class="value {{ !empty($money) ? 'money' : '' }}">{{ $value }}</div>
    <div class="note">
        @isset($change)
            @if (!is_null($change))
                <span class="delta {{ $change >= 0 ? 'up' : 'down' }}">{{ $change >= 0 ? '▲' : '▼' }} {{ abs($change) }}%</span>
                <span>vs last month</span>@if (!empty($note))<br>@endif
            @endif
        @endisset
        {{ $note ?? '' }}
    </div>
</div>
