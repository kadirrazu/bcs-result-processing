@extends('layouts.app')

@section('title', 'Cadre-wise Serial, Merit & Allocation Basis Verification')

@section('page-header')
<div class="row g-2 align-items-center">
    <div class="col">
        <div class="page-pretitle">Cadre Section Reporting · Allocation Verification</div>
        <h2 class="page-title">{{ $title }}</h2>
    </div>

    <div class="col-auto ms-auto d-flex gap-2">
        <form method="POST" action="{{ route('examination-reports.cadre.verification.cadre-serial-merit.pdf') }}">
            @csrf
            <button class="btn btn-primary" type="submit">Export PDF</button>
        </form>

        <button class="btn btn-outline-primary" type="button" onclick="window.print()">Print Page</button>

        <a class="btn btn-outline-secondary" href="{{ route('examination-reports.cadre.index') }}">
            Back
        </a>
    </div>
</div>
@endsection

@section('content')
<style>
@page {
    size: A4 portrait;
    margin: 0.5in;
}
.csm-page {
    background: #fff;
}
.csm-head {
    margin-bottom: 12px;
}
.csm-title {
    font-weight: 700;
}
.csm-cadre {
    font-size: 1.05rem;
    font-weight: 700;
    margin-top: 4px;
}
.csm-summary {
    margin-top: 5px;
    font-weight: 700;
}
.csm-table {
    width: 100% !important;
    max-width: 100% !important;
    table-layout: fixed;
    margin: 0 !important;
}
.csm-table-wrap { width:100%; max-width:100%; overflow-x:hidden; }
.csm-table th,
.csm-table td {
    text-align: center;
    vertical-align: middle;
}
.csm-table th {
    font-weight: 700;
    white-space: normal;
    overflow-wrap: normal;
    word-break: normal;
    line-height: 1.15;
}
.csm-group-divider { border-left-width: 1px !important; }
.csm-gap { width: 1.375% !important; min-width: 0 !important; border: 0 !important; background: transparent !important; padding: 0 !important; }
.csm-basis-mq {
    color: #000;
    font-weight: 700;
}
.csm-basis-quota {
    color: #206bc4;
    font-weight: 700;
}
.csm-page-break {
    break-after: page;
    page-break-after: always;
}
@media print {
    .navbar,
    .page-header .btn,
    .footer,
    .no-print {
        display: none !important;
    }

    .page-wrapper {
        margin: 0 !important;
    }

    .container-xl {
        max-width: none !important;
        padding: 0 !important;
    }

    .card {
        border: 0 !important;
        box-shadow: none !important;
    }

    .csm-screen-card {
        margin: 0 !important;
    }

    .csm-screen-card .card-body {
        padding: 0 !important;
    }

    .csm-table th,
    .csm-table td {
        font-size: 9px;
        padding: 4px 3px !important;
    }

    .csm-page {
        break-inside: avoid;
        page-break-inside: avoid;
    }
}
</style>
<form method="get" action="{{ url()->current() }}" class="card card-body mb-3 no-print">
    <div class="row g-2 align-items-end">
        <div class="col-sm">
            <label class="form-label" for="serial-cadre">Allocated Cadre Code</label>
            <input class="form-control" type="number" min="1" id="serial-cadre" name="allocated_cadre" value="{{ request('allocated_cadre') }}">
        </div>
        <div class="col-sm">
            <label class="form-label" for="serial-merit">Merit Position</label>
            <input class="form-control" type="number" min="1" id="serial-merit" name="merit_position" value="{{ request('merit_position') }}">
        </div>
        <div class="col-auto btn-list">
            <button class="btn btn-primary">Search</button>
            <a class="btn btn-outline-secondary" href="{{ url()->current() }}">Reset</a>
        </div>
    </div>
</form>


<div class="alert alert-info py-2 no-print">
    <strong>Confidentiality:</strong>
    Identity-free pre-publication verification report. Only cadre serial, merit position and allocation basis are shown.
</div>

@if($sections->isEmpty())
    <div class="card card-body text-center text-secondary">No candidates match these filters.</div>
@endif

@php
    $totalPageCount = $sections->sum(fn ($section) => $section['pages']->count());
    $renderedPage = 0;
@endphp

@foreach($sections as $section)
    @foreach($section['pages'] as $pageIndex => $page)
        @php
            $renderedPage++;
            $groups = $page['groups'];
            $maxRows = collect($groups)->map(fn ($group) => $group->count())->max() ?? 0;
        @endphp

        <div class="card csm-screen-card mb-3">
            <div class="card-body csm-page">
                <div class="csm-head">
                    <div><strong>Exam Name:</strong> {{ $examination->name }}</div>
                    <div><strong>Report Title:</strong> {{ $title }}</div>
                    <div class="csm-cadre">{{ $section['heading'] }}</div>
                    <div class="csm-summary">
                        Total Post: {{ number_format($section['total_post']) }}
                        &nbsp; | &nbsp;
                        Total Allocated: {{ number_format($section['total_allocated']) }}
                    </div>
                </div>

                <div class="csm-table-wrap">
                    <table class="table table-bordered table-sm csm-table mb-0">
                        <colgroup>
                            @for($groupIndex = 0; $groupIndex < 3; $groupIndex++)
                                <col style="width:6.5%">
                                <col style="width:15.5%">
                                <col style="width:10.4167%">
                                @if($groupIndex < 2)<col style="width:1.375%">@endif
                            @endfor
                        </colgroup>

                        <thead>
                            <tr>
                                @for($groupIndex = 0; $groupIndex < 3; $groupIndex++)
                                    <th>Serial</th>
                                    <th>
                                        @php
                                            $meritHeader = (string) $section['merit_label'];
                                            $meritPrefix = str_ends_with($meritHeader, ' Merit Position')
                                                ? substr($meritHeader, 0, -strlen(' Merit Position'))
                                                : null;
                                        @endphp
                                        @if($meritPrefix !== null)
                                            {{ $meritPrefix }} Merit<br>Position
                                        @else
                                            {{ $meritHeader }}
                                        @endif
                                    </th>
                                    <th>Allocation<br>Basis</th>
                                    @if($groupIndex < 2)<th class="csm-gap"></th>@endif
                                @endfor
                            </tr>
                        </thead>

                        <tbody>
                            @if($maxRows === 0)
                                <tr>
                                    <td colspan="11" class="text-secondary py-4">
                                        No ACTIVE allocated candidate for this cadre.
                                    </td>
                                </tr>
                            @else
                                @for($rowIndex = 0; $rowIndex < $maxRows; $rowIndex++)
                                    <tr>
                                        @for($groupIndex = 0; $groupIndex < 3; $groupIndex++)
                                            @php
                                                $candidate = $groups->get($groupIndex)?->get($rowIndex);
                                            @endphp

                                            <td>{{ $candidate['serial'] ?? '' }}</td>
                                            <td>
                                                @if($candidate)
                                                    <strong>{{ $candidate['merit_position'] ?? '—' }}</strong>
                                                @endif
                                            </td>
                                            <td>
                                                @if($candidate)
                                                    <span class="{{ ($candidate['allocation_basis'] ?? '') === 'MQ' ? 'csm-basis-mq' : 'csm-basis-quota' }}">
                                                        {{ $candidate['allocation_basis'] ?? '—' }}
                                                    </span>
                                                @endif
                                            </td>
                                            @if($groupIndex < 2)<td class="csm-gap"></td>@endif
                                        @endfor
                                    </tr>
                                @endfor
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @if($renderedPage < $totalPageCount)
            <div class="csm-page-break"></div>
        @endif
    @endforeach
@endforeach
@if($pagination->hasPages())
    <div class="no-print">{{ $pagination->links() }}</div>
@endif
@endsection
