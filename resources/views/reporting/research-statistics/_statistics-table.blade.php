@php
    $rankedTop10 = (bool) ($rankedTop10 ?? false);
    $embedded = (bool) ($embedded ?? false);
    $rows = $data['rows'] ?? [];
    $total = $data['total'] ?? null;
    $showSerial = count($rows) > 1;
    $numericAlignment = \App\Services\Reporting\ResearchStatisticsService::tableNumberAlignment();
    $labelHeading = $labelHeading ?? ($rankedTop10 ? 'Institution' : 'Category');
    $hasCadre = (bool) ($hasCadre ?? false);
@endphp
@if(!$embedded)<div class="card mb-3"><div class="card-header"><h3 class="card-title">{{ $title }}</h3></div>@endif
<div class="table-responsive">
<table class="table table-vcenter table-bordered table-striped rs-web-table mb-0">
    <thead>
        <tr class="text-center align-middle fw-bold">
            @if($showSerial)<th scope="col" style="width:70px">Sl. No.</th>@endif
            @if($hasCadre)<th scope="col">Cadre</th>@endif
            <th scope="col">{{ $labelHeading }}</th>
            @foreach($genderNames as $gender)<th scope="col">{{ $gender }}</th>@endforeach
            <th scope="col">Total</th>
        </tr>
    </thead>
    <tbody>
        @forelse($rows as $i=>$row)
            <tr>
                @if($showSerial)<td class="text-center align-middle">{{ $i+1 }}</td>@endif
                @if($hasCadre)<td class="align-middle">{{ $row['cadre'] }}</td>@endif
                <td class="align-middle">{{ $row['label'] }}</td>
                @foreach($genderNames as $gender)<td class="align-middle" style="vertical-align:middle !important"><span class="rs-table-number" style="display:block;text-align:{{ $numericAlignment }} !important">{{ number_format($row['genders'][$gender] ?? 0) }}</span></td>@endforeach
                <td class="align-middle fw-bold" style="vertical-align:middle !important"><span class="rs-table-number" style="display:block;text-align:{{ $numericAlignment }} !important">{{ number_format($row['total']) }}</span></td>
            </tr>
        @empty
            <tr><td colspan="{{ count($genderNames) + 2 + (int) $showSerial + (int) $hasCadre }}" class="text-center text-secondary py-4">No data available.</td></tr>
        @endforelse
    </tbody>
    @if($total && $rows !== [] && ($showSerial || $labelHeading !== 'Category'))
        <tfoot>
            <tr class="fw-bold bg-light">
                @if($showSerial)<td class="text-center align-middle fw-bold"></td>@endif
                @if($hasCadre)<td></td>@endif
                <td class="align-middle fw-bold">{{ $totalLabel ?? ($rankedTop10 ? 'Total — Top 10 Institutions' : 'Total') }}</td>
                @foreach($genderNames as $gender)<td class="align-middle fw-bold" style="vertical-align:middle !important"><span class="rs-table-number" style="display:block;text-align:{{ $numericAlignment }} !important">{{ number_format($total['genders'][$gender] ?? 0) }}</span></td>@endforeach
                <td class="align-middle fw-bold" style="vertical-align:middle !important"><span class="rs-table-number" style="display:block;text-align:{{ $numericAlignment }} !important">{{ number_format($total['total']) }}</span></td>
            </tr>
            @if($grandTotal ?? null)
                <tr class="fw-bold bg-light">
                    @if($showSerial)<td></td>@endif
                    <td>Grand Total</td>
                    @foreach($genderNames as $gender)<td class="align-middle" style="vertical-align:middle !important"><span class="rs-table-number" style="display:block;text-align:{{ $numericAlignment }} !important">{{ number_format($grandTotal['genders'][$gender] ?? 0) }}</span></td>@endforeach
                    <td class="align-middle" style="vertical-align:middle !important"><span class="rs-table-number" style="display:block;text-align:{{ $numericAlignment }} !important">{{ number_format($grandTotal['total']) }}</span></td>
                </tr>
            @endif
        </tfoot>
    @endif
</table>
</div>
@if(!$embedded)</div>@endif
