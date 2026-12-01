@php $pages = max(1, (int) ceil($total / $perPage)); @endphp
@if ($pages > 1)
    <div class="toolbar" style="justify-content: space-between; margin-top: 14px">
        <span class="muted small">Page {{ $page }} of {{ $pages }} · {{ number_format($total) }} in total</span>
        <span class="toolbar">
            @if ($page > 1)<a class="btn secondary small" href="{{ request()->fullUrlWithQuery(['page' => $page - 1]) }}">‹ Previous</a>@endif
            @if ($page < $pages)<a class="btn secondary small" href="{{ request()->fullUrlWithQuery(['page' => $page + 1]) }}">Next ›</a>@endif
        </span>
    </div>
@endif
