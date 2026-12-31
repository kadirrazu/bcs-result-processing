@php($numericAlignment = \App\Services\Reporting\ResearchStatisticsService::tableNumberAlignment())
<table class="rs-table" autosize="1">
    <thead>
        @if($sectionTitle)
            <tr><th colspan="{{ $columnCount }}" class="section-title">•&nbsp; {{ $sectionTitle }}</th></tr>
        @endif
        <tr>
            @if($showSerial)<th class="serial" style="width:{{ $widths['serial'] }}mm">Sl. No.</th>@endif
            @if($hasCadre)<th style="width:{{ $widths['cadre'] }}mm">Cadre</th>@endif
            <th style="width:{{ $widths['label'] }}mm">{{ $report['label_heading'] ?? 'Category' }}</th>
            @foreach($genderNames as $gender)
                <th class="num" style="width:{{ $widths['numeric'][$gender] }}mm">{{ $gender }}</th>
            @endforeach
            <th class="num" style="width:{{ $widths['numeric']['total'] }}mm">Total</th>
        </tr>
    </thead>
    <tbody>
        @forelse($batch as $i => $row)
            <tr>
                @if($showSerial)<td class="serial">{{ $offset + $i + 1 }}</td>@endif
                @if($hasCadre)<td>{{ $row['cadre'] }}</td>@endif
                <td>{{ $row['label'] }}</td>
                @foreach($genderNames as $gender)
                    <td align="{{ $numericAlignment }}" valign="middle" style="text-align:{{ $numericAlignment }};vertical-align:middle;white-space:nowrap">{{ number_format($row['genders'][$gender] ?? 0) }}</td>
                @endforeach
                <td class="total-value" align="{{ $numericAlignment }}" valign="middle" style="text-align:{{ $numericAlignment }};vertical-align:middle;white-space:nowrap">{{ number_format($row['total']) }}</td>
            </tr>
        @empty
            <tr><td colspan="{{ $columnCount }}" style="text-align:center">No data available.</td></tr>
        @endforelse
        {{-- Keep a single grand total at the end of the report. Table headings repeat on every page. --}}
        @if($showTotal)
            <tr class="total">
                @if($showSerial)<td></td>@endif
                @if($hasCadre)<td></td>@endif
                <td>{{ $sectionTitle ? 'Cadre Total' : ($report['ranked_top_10'] ? 'Total — Top 10 Institutions' : 'Total') }}</td>
                @foreach($genderNames as $gender)
                    <td align="{{ $numericAlignment }}" valign="middle" style="text-align:{{ $numericAlignment }};vertical-align:middle;white-space:nowrap">{{ number_format($tableTotal['genders'][$gender] ?? 0) }}</td>
                @endforeach
                <td align="{{ $numericAlignment }}" valign="middle" style="text-align:{{ $numericAlignment }};vertical-align:middle;white-space:nowrap">{{ number_format($tableTotal['total'] ?? 0) }}</td>
            </tr>
        @endif
        @if($grandTotal)
            <tr class="total">
                @if($showSerial)<td></td>@endif
                <td>Grand Total</td>
                @foreach($genderNames as $gender)
                    <td align="{{ $numericAlignment }}" valign="middle" style="text-align:{{ $numericAlignment }};vertical-align:middle;white-space:nowrap">{{ number_format($grandTotal['genders'][$gender] ?? 0) }}</td>
                @endforeach
                <td align="{{ $numericAlignment }}" valign="middle" style="text-align:{{ $numericAlignment }};vertical-align:middle;white-space:nowrap">{{ number_format($grandTotal['total']) }}</td>
            </tr>
        @endif
    </tbody>
</table>
