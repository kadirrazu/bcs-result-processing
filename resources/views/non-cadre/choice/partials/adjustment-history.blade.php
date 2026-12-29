<div class="table-responsive">
    <table class="table table-vcenter mb-0">
        <thead><tr><th>Time</th><th>Action / Choice</th><th>Before</th><th>After</th><th>Reason</th><th>Operator ID</th></tr></thead>
        <tbody>
            @forelse($events as $event)
                @php
                    $before = json_decode($event->before_choices, true) ?: [];
                    $after = json_decode($event->after_choices, true) ?: [];
                    $removed = array_values(array_diff($before, $after));
                    $restored = array_values(array_diff($after, $before));
                @endphp
                <tr>
                    <td>{{ $event->created_at }}</td>
                    <td>
                        @if($removed)<span class="badge bg-red-lt">Excluded</span> {{ implode(', ', $removed) }}@endif
                        @if($restored)<span class="badge bg-green-lt">Restored</span> {{ implode(', ', $restored) }}@endif
                    </td>
                    <td>{{ $before ? implode(', ', $before) : '—' }}</td>
                    <td>{{ $after ? implode(', ', $after) : 'No Effective Choice' }}</td>
                    <td class="text-wrap">{{ $event->reason }}</td>
                    <td>{{ $event->actor_id ?: 'System' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-secondary py-4">No manual adjustments recorded.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
