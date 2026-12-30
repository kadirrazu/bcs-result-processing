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
            <a href="{{ route('examination-reports.research-statistics.pdf', $report['key']) }}" class="btn btn-primary">Export PDF</a>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .rs-web-table thead th { text-align: center; vertical-align: middle; }
        .rs-web-table tbody td, .rs-web-table tfoot td { padding-block: 0.75rem; }
    </style>
@endpush

@section('content')
    @php
        $group = config('statistics-report-settings.groups.'.$report['category']);
    @endphp
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center gap-3">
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
            <div class="card-header"><h3 class="card-title">{{ $section['title'] }}</h3></div>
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
