@extends('layouts.app')
@section('title', $title)
@php($booklet = ($mode ?? 'verification') === 'booklet')
@section('page-header')
<div class="row g-2 align-items-center">
<div class="col">
<div class="page-pretitle">{{ $examination->name }} · {{ $booklet ? 'Booklet Printing Reports' : 'Allocation Verification Reports' }}</div>
<h2 class="page-title">{{ $title }}</h2>
</div>
<div class="col-auto ms-auto">
<a class="btn btn-outline-secondary" href="{{ route('examination-reports.cadre.index') }}">Back to Cadre Section Reporting</a>
</div>
</div>
@endsection

@section('content')
<div class="card">
<div class="card-header">
<div>
<h3 class="card-title">{{ $title }}</h3>
<div class="text-secondary">{{ $description }}</div>
</div>
</div>

<form class="card-body border-bottom row g-2 align-items-end" method="get">
    <div class="col-sm">
        <label class="form-label" for="cadre-search">Search by Cadre Code or Abbreviation</label>
        <input id="cadre-search" type="search" class="form-control" name="cadre_search" value="{{ request('cadre_search') }}" placeholder="{{ $searchPlaceholder }}">
    </div>
    <div class="col-sm">
        <label class="form-label" for="cadre-filter">Filter Cadre</label>
        <select id="cadre-filter" class="form-select" name="cadre">
            <option value="">{{ $filterLabel }}</option>
            @foreach($cadreOptions as $cadre)
                <option value="{{ $cadre['code'] }}" @selected((string) request('cadre') === (string) $cadre['code'])>{{ $cadre['code'] }} - {{ $cadre['abbr'] }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-auto btn-list">
        <button class="btn btn-primary">Filter</button>
        <a href="{{ url()->current() }}" class="btn btn-outline-secondary">Reset</a>
    </div>
</form>

<div class="table-responsive">
<table class="table table-vcenter mb-0">
<thead>
<tr>
<th>Cadre</th>
<th class="text-center">Allocation Eligible</th>
<th class="text-end">Report</th>
</tr>
</thead>
<tbody>
@forelse($cadres as $cadre)
<tr class="cadre-report-row" data-code="{{ $cadre['code'] }}" data-abbr="{{ strtoupper($cadre['abbr']) }}">
<td><strong>{{ $cadre['abbr'] }}</strong> <span class="text-secondary">({{ $cadre['code'] }})</span></td>
<td class="text-center">{{ number_format($cadre['eligible_count']) }}</td>
<td class="text-end">
@if((int)$cadre['eligible_count'] > 0)
@if($kind === 'general')
<a class="btn btn-sm btn-outline-primary" href="{{ route($booklet ? 'examination-reports.cadre.booklet.general-cadre' : 'examination-reports.cadre.verification.general-cadre',['cadreCode'=>$cadre['code']]) }}">Open {{ $booklet ? 'Booklet' : 'Verification' }} Report</a>
@else
<a class="btn btn-sm btn-outline-primary" href="{{ route($booklet ? 'examination-reports.cadre.booklet.technical' : 'examination-reports.cadre.verification.technical',['cadreCode'=>$cadre['code']]) }}">Open {{ $booklet ? 'Booklet' : 'Verification' }} Report</a>
@endif
@else
<span class="text-secondary">—</span>
@endif
</td>
</tr>
@empty
<tr><td colspan="3" class="text-center text-secondary py-4">{{ $emptyMessage }}</td></tr>
@endforelse
</tbody>
</table>
</div>
@include('components.report-pagination', ['paginator' => $cadres])
</div>

@endsection
