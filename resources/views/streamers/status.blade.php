<span class="badge {{ ['succeeded' => 'active', 'pending' => 'draft', 'failed' => 'expired'][$p['status']] ?? 'draft' }}">{{ ucfirst($p['status']) }}</span>
@if ($p['status'] === 'failed' && !empty($p['result_desc']))<br><span class="small muted">{{ Str::limit($p['result_desc'], 60) }}</span>@endif
