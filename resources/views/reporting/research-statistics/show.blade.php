@extends('layouts.app')
@section('title', $report['title'])

@section('page-header')
    <div class="row g-2 align-items-center">
        <div class="col">
            <div class="page-pretitle">{{ $examination->name }} · Research &amp; Statistics</div>
            <h2 class="page-title">{{ $report['title'] }}</h2>
        </div>
        <div class="col-auto d-flex gap-2">
            <a href="{{ route('examination-reports.research-statistics.index') }}" class="btn btn-outline-secondary">Back to Statistics</a>
            <button type="button" class="btn btn-outline-primary" onclick="window.print()">Print Report</button>
            <a href="{{ route('examination-reports.research-statistics.pdf', $report['key']) }}" class="btn btn-primary">Export PDF</a>
        </div>
    </div>
@endsection

@php
    $printSettings = config('statistics-report-settings.pdf');
    $printPaper = match (strtolower($printSettings['paper'])) {
        'letter' => 'letter',
        'legal' => 'legal',
        default => 'A4',
    };
    $printMargins = $printSettings['margins_mm'];
@endphp

@push('styles')
    <style>
        .rs-web-table thead th { text-align: center; vertical-align: middle; }
        .rs-web-table tbody td, .rs-web-table tfoot td { padding-block: 0.75rem; }
        @media print {
            @page { size: {{ $printPaper }} {{ $printOrientation }}; margin: {{ (float) $printMargins['top'] }}mm {{ (float) $printMargins['right'] }}mm {{ (float) $printMargins['bottom'] }}mm {{ (float) $printMargins['left'] }}mm; }
            .page > :not(.page-wrapper), .page-wrapper > :not(.page-body),
            .page-body > .container-xl > :not(.rs-print-report) { display: none !important; }
            .page, .page-wrapper, .page-body, .page-body > .container-xl {
                display: block !important; max-width: none; margin: 0 !important; padding: 0 !important;
            }
            .rs-print-report { display: block; border: 0; color: #000; }
            .rs-print-report .table-responsive { overflow: visible; }
            .rs-print-report th, .rs-print-report td { border: 1px solid #777 !important; color: #000 !important; }
            .rs-print-report thead { display: table-header-group; }
            .rs-print-report tfoot { display: table-row-group; }
            .rs-print-report tr { break-inside: avoid; }
            .rs-print-report .card-header { break-after: avoid; }
        }
    </style>
@endpush

@section('content')
    @php
        $group = config('statistics-report-settings.groups.'.$report['category']);
    @endphp
    <div class="card rs-print-report">
        <div class="d-none d-print-block mb-3">
            <div>{{ $examination->name }}</div>
            <h2>{{ $report['title'] }}</h2>
            @if($report['age_date'])<div>Age calculated on {{ $report['age_date'] }}</div>@endif
        </div>
        <div class="d-print-none card-header d-flex flex-wrap align-items-center gap-3">
            <div>
                <div class="text-secondary small">Total candidates</div>
                <div class="h2 mb-0">{{ number_format($report['data']['total']['total'] ?? 0) }}</div>
                @if($report['age_date'])
                    <div class="text-secondary small mt-1">Age calculated on {{ $report['age_date'] }}</div>
                @endif
            </div>
            <span class="badge ms-auto text-uppercase" style="color:{{ $group['text'] }};background-color:{{ $group['background'] }};border:1px solid {{ $group['border'] }}">
                {{ $group['label'] }}
            </span>
        </div>
        @forelse($report['data']['sections'] ?? [] as $section)
            <div class="card-header"><h3 class="card-title"><span aria-hidden="true">•&nbsp;</span> {{ $section['title'] }}</h3></div>
            @include('reporting.research-statistics._statistics-table', [
                'data' => $section,
                'genderNames' => $genderNames,
                'labelHeading' => $report['label_heading'],
                'embedded' => true,
                'totalLabel' => 'Cadre Total',
                'grandTotal' => $loop->last ? $report['data']['total'] : null,
            ])
        @empty
            @include('reporting.research-statistics._statistics-table', [
                'data' => $report['data'],
                'genderNames' => $genderNames,
                'rankedTop10' => $report['ranked_top_10'],
                'labelHeading' => $report['label_heading'],
                'hasCadre' => $report['has_cadre'],
                'embedded' => true,
            ])
        @endforelse
    </div>
@endsection
