@extends('layouts.app')
@section('title','Post-wise Serial, Merit & Allocation Basis Verification')
@section('page-header')
<div class="row g-2 align-items-center"><div class="col"><div class="page-pretitle">NC5 · Allocation Verification</div><h2 class="page-title">{{ $title }}</h2></div><div class="col-auto ms-auto d-flex gap-2 no-print"><form method="POST" action="{{ route('non-cadre.reporting.serial-merit.pdf') }}">@csrf<button class="btn btn-primary" type="submit">Export PDF</button></form><button class="btn btn-outline-primary" type="button" onclick="window.print()">Print Page</button><a class="btn btn-outline-secondary" href="{{ route('non-cadre.reporting.index') }}">Back</a></div></div>
@endsection
@section('content')
<style>@page{size:A4 portrait;margin:.5in}.ncs-page{background:#fff}.ncs-table{width:100%!important;table-layout:fixed}.ncs-table th,.ncs-table td{text-align:center;vertical-align:middle;border:1px solid var(--tblr-border-color)!important}.ncs-gap{width:1.4%;border:0!important;background:transparent!important;padding:0!important}.ncs-quota{color:#206bc4;font-weight:700}.ncs-mq{font-weight:700}.ncs-break{break-after:page;page-break-after:always}@media print{.navbar,.page-header .btn,.footer,.no-print{display:none!important}.container-xl{max-width:none!important;padding:0!important}.card{border:0!important;box-shadow:none!important}.card-body{padding:0!important}.ncs-table th,.ncs-table td{font-size:9px;padding:4px 3px!important}}</style>
<div class="alert alert-info py-2 no-print"><strong>Confidentiality:</strong> Identity-free pre-publication verification report. Only post-wise serial, {{ $meritLabel }} Position and allocation basis are shown.</div>
@include('non-cadre.reporting._candidate-filters', ['mode' => 'verification', 'filterMeritLabel' => $meritLabel, 'allocatedOnly' => true])
@if($sections->isEmpty())
    <div class="card card-body text-center text-secondary">No candidates match these filters.</div>
@endif
@php($totalPages=$sections->sum(fn($s)=>$s['pages']->count())) @php($rendered=0)
@foreach($sections as $section) @foreach($section['pages'] as $page) @php($rendered++) @php($groups=$page['groups']) @php($maxRows=collect($groups)->map(fn($g)=>$g->count())->max()??0)
<div class="card mb-3"><div class="card-body ncs-page"><div class="mb-2"><div><strong>Exam Name:</strong> {{ $examination?->name }}</div><div><strong>Report Title:</strong> {{ $title }}</div><div class="fw-bold mt-1">{{ $section['heading'] }}</div><div class="fw-bold">Total Post: {{ $section['total_post'] }} &nbsp; | &nbsp; Total Allocated: {{ $section['total_allocated'] }}</div></div><table class="table table-bordered table-sm ncs-table mb-0"><thead><tr>@for($g=0;$g<3;$g++)<th>Serial</th><th> {{ $meritLabel }}<br>Position</th><th>Allocation<br>Basis</th>@if($g<2)<th class="ncs-gap"></th>@endif @endfor</tr></thead><tbody>@for($ri=0;$ri<$maxRows;$ri++)<tr>@for($g=0;$g<3;$g++) @php($r=$groups->get($g)?->get($ri))<td>{{ $r['serial']??'' }}</td><td><strong>{{ $r['merit_position']??'' }}</strong></td><td class="{{ ($r['allocation_basis']??'')==='MQ'?'ncs-mq':'ncs-quota' }}">{{ $r['allocation_basis']??'' }}</td>@if($g<2)<td class="ncs-gap"></td>@endif @endfor</tr>@endfor</tbody></table></div></div>@if($rendered<$totalPages)<div class="ncs-break"></div>@endif
@endforeach @endforeach
@if($pagination->hasPages())<div class="no-print">{{ $pagination->links() }}</div>@endif
@endsection
