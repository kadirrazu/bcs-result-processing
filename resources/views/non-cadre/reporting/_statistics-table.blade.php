@php
    $genderReport = $report['non_cadre_table'] === 'gender';
    $showThirdGender = \App\Services\NonCadre\Reporting\NonCadreStatisticsService::showsThirdGender($report);
    $alignment = \App\Services\Reporting\ResearchStatisticsService::tableNumberAlignment();
    $numeric = $genderReport
        ? ['male', 'female', ...($showThirdGender ? ['third_gender'] : []), 'recommended']
        : ['posts', 'recommended', 'remaining'];
@endphp
<table class="rs-table table table-bordered table-vcenter mb-0" autosize="1">
    {{-- Let mPDF size columns from their content so the heading words keep their minimum width. --}}
    <thead>
        <tr>
            <th style="white-space:nowrap" rowspan="{{ $genderReport ? 2 : 1 }}">Sl.</th>
            <th rowspan="{{ $genderReport ? 2 : 1 }}">Ministry / Division / Department</th>
            <th rowspan="{{ $genderReport ? 2 : 1 }}">Post Name</th>
            <th style="white-space:nowrap" rowspan="{{ $genderReport ? 2 : 1 }}">Grade</th>
            @if($genderReport)
                <th colspan="{{ count($numeric) }}">Recommended Candidates</th>
            @else
                <th>Total<br>Posts</th>
                <th>Recommended<br>Candidates</th>
                <th>Remaining<br>Posts</th>
            @endif
            <th style="white-space:nowrap" rowspan="{{ $genderReport ? 2 : 1 }}">Remarks</th>
        </tr>
        @if($genderReport)
            <tr>
                <th style="white-space:nowrap">Male</th><th style="white-space:nowrap">Female</th>
                @if($showThirdGender)
                    <th>Third Gender</th>
                @endif
                <th style="white-space:nowrap">Total</th>
            </tr>
        @endif
    </thead>
    <tbody>
        @forelse($batch as $row)
            <tr>
                <td align="center">{{ $offset + $loop->iteration }}</td>
                <td>{{ $row['organization'] ?: '—' }}</td>
                <td>{{ $row['post'] }}</td>
                <td align="center">{{ $row['grade'] ?? '—' }}</td>
                @foreach($numeric as $column)
                    <td align="{{ $alignment }}" class="{{ $column === 'recommended' ? 'total-value fw-bold' : '' }}">{{ number_format($row[$column]) }}</td>
                @endforeach
                <td>{{ $genderReport && $row['unmapped_gender'] > 0 ? number_format($row['unmapped_gender']).' with unmapped gender' : '' }}</td>
            </tr>
        @empty
            <tr><td colspan="{{ count($numeric) + 5 }}" align="center">No posts available.</td></tr>
        @endforelse
        @if($showTotal)
            <tr class="total fw-bold">
                <td colspan="4">Grand Total</td>
                @foreach($numeric as $column)
                    <td align="{{ $alignment }}">{{ number_format($tableTotal[$column]) }}</td>
                @endforeach
                <td>{{ $genderReport && $tableTotal['unmapped_gender'] > 0 ? number_format($tableTotal['unmapped_gender']).' with unmapped gender' : '' }}</td>
            </tr>
        @endif
    </tbody>
</table>
