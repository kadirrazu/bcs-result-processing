@extends('layouts.app')
@section('title', $report['title'])

@section('page-header')
    <div class="row g-2 align-items-center">
        <div class="col">
            <div class="page-pretitle">{{ $examination->name }} · Statistics Reporting</div>
            <h2 class="page-title">{{ $report['title'] }}</h2>
        </div>
        <div class="col-auto btn-list">
            <a class="btn btn-outline-secondary" href="{{ route('non-cadre.reporting.index') }}">Back to NC5</a>
            <button class="btn btn-outline-primary" type="button" onclick="window.print()">Print Report</button>
            <a class="btn btn-primary" href="{{ route('non-cadre.reporting.statistics.pdf', $report['non_cadre_table']) }}">Export PDF</a>
        </div>
    </div>
@endsection

@push('styles')
    @php
        $settings = config('statistics-report-settings.pdf');
        $margins = $settings['margins_mm'];
    @endphp
    <style>
        .nc-statistics th { text-align: center; vertical-align: middle; white-space: normal; }
        .nc-statistics td[align="center"] { text-align: center; }
        .nc-statistics td[align="right"] { text-align: right; }
        .nc-statistics td[align="left"] { text-align: left; }
        .nc-statistics .total td { background: var(--tblr-bg-surface-secondary); }
        @media print {
            @page { size: {{ $settings['paper'] }} {{ $printOrientation }}; margin: {{ $margins['top'] }}mm {{ $margins['right'] }}mm {{ $margins['bottom'] }}mm {{ $margins['left'] }}mm; }
            .page > :not(.page-wrapper), .page-wrapper > :not(.page-body) { display: none !important; }
            .page, .page-wrapper, .page-body, .page-body > .container-xl { display: block !important; max-width: none; margin: 0; padding: 0; }
            .nc-statistics .table-responsive { overflow: visible; }
            .nc-statistics th, .nc-statistics td { border: 1px solid #777 !important; }
            .nc-statistics thead { display: table-header-group; }
            .nc-statistics tr { break-inside: avoid; }
        }
    </style>
@endpush

@section('content')
    <div class="card nc-statistics">
        <div class="card-header justify-content-between">
            <div>
                <div class="d-none d-print-block">{{ $examination->name }}</div>
                <div class="small text-secondary mb-1">{{ \App\Services\NonCadre\Reporting\NonCadreStatisticsService::DATA_HEADING }}</div>
                <h3 class="card-title">{{ $report['title'] }}</h3>
            </div>
            <span class="badge bg-azure-lt border">NON CADRE</span>
        </div>
        <div class="table-responsive">
            @include('non-cadre.reporting._statistics-table', [
                'batch' => $report['data']['rows'],
                'offset' => 0,
                'showTotal' => $report['data']['rows'] !== [],
                'tableTotal' => $report['data']['total'],
            ])
        </div>
    </div>
@endsection
