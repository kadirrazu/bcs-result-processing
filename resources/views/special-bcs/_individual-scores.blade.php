<table class="table table-bordered mb-0" style="width:100%;border-collapse:collapse" border="1" cellpadding="6">
    <tr><th>Registration / Roll</th><td>{{ ($coded ?? false) ? '****' : $registration->reg }}</td></tr>
    <tr><th>Candidate</th><td>{{ ($coded ?? false) ? '****' : $registration->name }}</td></tr>
    <tr><th>Preliminary / MCQ</th><td>{{ $scores->preliminary_mark }}</td></tr>
    <tr><th>Viva</th><td>{{ $scores->viva_mark }}</td></tr>
    @if(($scores->processing_flags['mental_ability_status'] ?? 'not_applicable') !== 'not_applicable')
        <tr>
            <th>Mental Ability</th>
            <td>{{ $scores->processing_flags['mental_ability_mark'] ?? '—' }} ({{ strtoupper($scores->processing_flags['mental_ability_status']) }})</td>
        </tr>
    @endif
    <tr><th>Final Total</th><td>{{ $scores->general_grand_total ?? '—' }}</td></tr>
    @if($merit ?? null)
        <tr><th>Common Merit</th><td>{{ $merit->common_merit_position }}</td></tr>
        @foreach($merit->cadreRanks->sortBy('cadre_code') as $rank)
            <tr><th>{{ $rank->cadre_abbr }} Merit</th><td>{{ $rank->cadre_merit_position }}</td></tr>
        @endforeach
    @endif
</table>
