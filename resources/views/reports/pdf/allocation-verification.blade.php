@if(($rowOffset ?? 0) === 0)
@include('reporting.allocation-verification._verification-table-style')
<div class="report-head">
<div><strong>Exam Name:</strong> {{ $examinationName }}</div>
<div><strong>Report Title:</strong> {{ $title }}</div>
@if($cadre)<div><strong>Cadre Name:</strong> {{ $cadre['abbr'] }} - {{ $cadre['name'] }} ({{ $cadre['code'] }})</div>@endif

@include('reports.pdf._technical-cadre-summary', [
    'summary' => $summary,
    'cadre' => $cadre,
    'footer' => false,
])

@include('reports.pdf._quota-summary', [
    'quotaSummary' => $quotaSummary ?? null,
])
</div>
@endif

@include('reporting.allocation-verification._verification-table', [
    'rows' => $rows,
    'reportType' => ($quotaSummary ?? null) ? 'quota' : ($reportType ?? ''),
    'interactive' => false,
    'rowOffset' => $rowOffset ?? 0,
    'coded' => $coded ?? false,
    'booklet' => (bool) ($booklet ?? false),
])


@if($lastBatch ?? true)
@include('reports.pdf._technical-cadre-summary', [
    'summary' => $summary,
    'cadre' => $cadre,
    'footer' => true,
])

@if($quotaSummary ?? null)
<div style="margin-top:2mm">
@include('reports.pdf._quota-summary', [
    'quotaSummary' => $quotaSummary,
])
</div>
@endif
@endif
