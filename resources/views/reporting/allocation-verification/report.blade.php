@extends('layouts.app')
@section('title', $title)

@php
    $booklet = (bool) ($booklet ?? false);
    $coded = app(\App\Services\ResultVisibility\ResultMask::class)->coded(\App\Enums\ResultVisibilityModule::CadreDisposition);
    $routeBase = $booklet ? 'examination-reports.cadre.booklet' : 'examination-reports.cadre.verification';
@endphp

@section('page-header')
<div class="row g-2 align-items-center">
    <div class="col">
        <div class="page-pretitle">{{ $examination->name }}</div>
        <h2 class="page-title">{{ $title }}</h2>
        @if($cadre)
            <div class="text-secondary">Cadre Name: {{ $cadre['abbr'] }} — {{ $cadre['name'] }} ({{ $cadre['code'] }})</div>
        @endif
    </div>
    <div class="col-auto ms-auto d-flex gap-2">
        @if($reportType === 'technical-cadre')
            <form method="POST" action="{{ route($routeBase.'.technical.pdf',['cadreCode'=>$cadreCode]) }}">@csrf<button class="btn btn-primary" type="submit">Export Full PDF</button></form>
        @elseif($reportType === 'general-cadre')
            <form method="POST" action="{{ route($routeBase.'.general-cadre.pdf',['cadreCode'=>$cadreCode]) }}">@csrf<button class="btn btn-primary" type="submit">Export Full PDF</button></form>
        @else
            <form method="POST" action="{{ route($routeBase.'.pdf',['type'=>$reportType]) }}">@csrf<button class="btn btn-primary" type="submit">Export Full PDF</button></form>
        @endif
        <button class="btn btn-outline-primary" onclick="window.print()">Print Page</button>
        <a class="btn btn-outline-secondary" href="{{ route('examination-reports.cadre.index') }}">Back</a>
    </div>
</div>
@endsection

@section('content')
@include('reporting.allocation-verification._verification-table-style')

@if(!$booklet)
<div class="alert alert-info py-2 no-print">
    <strong>Confidentiality:</strong> Identity-free pre-publication verification report. Registration number, name, date of birth and other candidate identity fields are intentionally excluded.
</div>
@elseif($coded)
<div class="alert alert-warning py-2 no-print">Candidate identity fields are masked while Allocation results are coded.</div>
@else
<div class="alert alert-success py-2 no-print">
    <strong>Booklet Printing:</strong> This publication-stage report intentionally includes approved candidate identity information.
</div>
@endif

<div class="card">
    <div class="card-body border-bottom page-break-avoid">
        <div><strong>Exam Name:</strong> {{ $examination->name }}</div>
        <div><strong>Report Title:</strong> {{ $title }}</div>
        @if($cadre)<div><strong>Cadre Name:</strong> {{ $cadre['abbr'] }} — {{ $cadre['name'] }} ({{ $cadre['code'] }})</div>@endif

        @include('reporting.allocation-verification._technical-cadre-summary', [
            'summary' => $summary,
            'cadre' => $cadre,
            'class' => 'mt-2 avr-summary',
        ])

        @include('reporting.allocation-verification._quota-summary', [
            'quotaSummary' => $quotaSummary ?? null,
            'class' => 'mt-2',
        ])
    </div>

    <div class="card-body border-bottom no-print">
        <form class="row g-2 align-items-end" method="get">
            @if($booklet)
                <div class="col-md">
                    <label class="form-label mb-1" for="registration-filter">Registration / Roll</label>
                    <input id="registration-filter" type="search" class="form-control form-control-sm" name="registration" value="{{ request('registration') }}" maxlength="20" @disabled($coded)>
                </div>
                <div class="col-md">
                    <label class="form-label mb-1" for="candidate-filter">Candidate Name</label>
                    <input id="candidate-filter" type="search" class="form-control form-control-sm" name="candidate_name" value="{{ request('candidate_name', request('candidate_search')) }}" maxlength="100" @disabled($coded)>
                </div>
            @endif
            <div class="col-md">
                <label class="form-label mb-1" for="merit-filter">Merit Position</label>
                <input id="merit-filter" type="number" min="1" class="form-control form-control-sm" name="merit_position" value="{{ request('merit_position') }}">
            </div>
            @php($cadreFilterId = $reportType === 'quota' ? 'quota-cadre-filter' : 'cadre-filter')
            <div class="col-md">
                <label class="form-label mb-1" for="{{ $cadreFilterId }}">Allocated Cadre</label>
                <select id="{{ $cadreFilterId }}" class="form-select form-select-sm" name="allocated_cadre">
                    <option value="">All Cadres</option>
                    @foreach($allocatedCadres as $code => $label)
                        <option value="{{ $code }}" @selected((string) request('allocated_cadre') === (string) $code)>{{ $code }} — {{ $label }}</option>
                    @endforeach
                    <option value="none" @selected(request('allocated_cadre') === 'none')>Not Allocated</option>
                </select>
            </div>
            @if($reportType === 'quota')
                <div class="col-md">
                    <label class="form-label mb-1" for="quota-filter">Quota</label>
                    <select id="quota-filter" class="form-select form-select-sm" name="quota">
                        <option value="">All Quota</option>
                        @foreach(['CFF', 'EM', 'PHC'] as $quota)
                            <option @selected(request('quota') === $quota)>{{ $quota }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md">
                    <label class="form-label mb-1" for="quota-outcome-filter">Allocation Status</label>
                    <select id="quota-outcome-filter" class="form-select form-select-sm" name="allocation_status">
                        <option value="">All Status</option>
                        <option value="ALLOCATED" @selected(request('allocation_status') === 'ALLOCATED')>Allocated</option>
                        <option value="NOT_ALLOCATED" @selected(request('allocation_status') === 'NOT_ALLOCATED')>Not Allocated</option>
                    </select>
                </div>
            @endif
            <div class="col-auto btn-list">
                <button class="btn btn-sm btn-primary">Filter</button>
                <a class="btn btn-sm btn-outline-secondary" href="{{ url()->current() }}">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        @include('reporting.allocation-verification._verification-table', [
            'rows' => $rows,
            'reportType' => $reportType,
            'interactive' => false,
            'rowOffset' => ($rows->firstItem() ?? 1) - 1,
            'coded' => $coded,
            'booklet' => $booklet,
        ])
    </div>

    @if($summary)
        <div class="card-body border-top page-break-avoid">
            @include('reporting.allocation-verification._technical-cadre-summary', [
                'summary' => $summary,
                'cadre' => $cadre,
                'class' => 'avr-summary',
            ])
        </div>
    @endif

    @if($quotaSummary ?? null)
        <div class="card-body border-top page-break-avoid">
            @include('reporting.allocation-verification._quota-summary', [
                'quotaSummary' => $quotaSummary,
                'class' => '',
            ])
        </div>
    @endif
    @include('components.report-pagination', ['paginator' => $rows])
</div>

@endsection
