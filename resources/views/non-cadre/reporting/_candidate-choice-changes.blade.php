@php
    $validationRejections = $data['validationRejections'];
    $specialRejections = $data['specialRejections'];
    $adjustments = $data['adjustments'];
@endphp

@if($validationRejections->isNotEmpty() || $adjustments->isNotEmpty() || $specialRejections->isNotEmpty())
    <h4 class="mb-2">Choice Change Summary</h4>
    <div class="table-responsive">
        <table class="table table-bordered table-sm mb-0">
            <thead>
                <tr><th>Stage</th><th>Choice</th><th>Change</th><th>Reason</th></tr>
            </thead>
            <tbody>
                @foreach($validationRejections as $rejection)
                    <tr>
                        <td>NC3 Validation</td>
                        <td>#{{ $rejection->choice_position }} · {{ $rejection->post_code ?? '—' }}</td>
                        <td>Rejected</td>
                        <td>{{ $rejection->reason }}</td>
                    </tr>
                @endforeach
                @foreach($adjustments as $adjustment)
                    @php
                        $before = $decode($adjustment->before_choices);
                        $after = $decode($adjustment->after_choices);
                        $removed = array_diff($before, $after);
                        $restored = array_diff($after, $before);
                    @endphp
                    <tr>
                        <td>Manual Choice Adjustment<br><small class="text-secondary">{{ $adjustment->created_at }}</small></td>
                        <td>{{ implode(', ', [...$removed, ...$restored]) ?: '—' }}</td>
                        <td>
                            @if($removed) <div>Excluded {{ implode(', ', $removed) }}</div> @endif
                            @if($restored) <div>Restored {{ implode(', ', $restored) }}</div> @endif
                            @if(!$removed && !$restored) Updated sequence @endif
                            <small class="text-secondary">{{ implode(', ', $before) ?: '—' }} → {{ implode(', ', $after) ?: '—' }}</small>
                        </td>
                        <td>{{ $adjustment->reason }}</td>
                    </tr>
                @endforeach
                @foreach($specialRejections as $rejection)
                    <tr>
                        <td>NC4 Special Requirement Review</td>
                        <td>{{ $rejection->post_code }}</td>
                        <td>Excluded from allocation</td>
                        <td>{{ $rejection->reason ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
