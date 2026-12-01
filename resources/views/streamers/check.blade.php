@if ($p['status'] === 'pending')
    <form method="post" action="{{ route('payments.check', $p['id']) }}" style="display: inline"
          onsubmit="this.querySelector('button').disabled = true; this.querySelector('button').textContent = 'Checking…'">
        @csrf
        <button class="btn secondary small" type="submit" title="Ask M-Pesa for this payment's outcome">Check with M-Pesa</button>
    </form>
    @if (!empty($p['last_checked_at']))
        <br><span class="small muted">last checked {{ \Carbon\Carbon::parse($p['last_checked_at'])->diffForHumans() }}</span>
    @endif
@endif
