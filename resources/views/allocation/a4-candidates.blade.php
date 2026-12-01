@extends('layouts.app')
@section('content')
@php
    $coded = app(\App\Services\ResultVisibility\ResultMask::class)->coded(\App\Enums\ResultVisibilityModule::CadreDisposition);
@endphp

<style>
    .a4-results-table thead th,.a4-movement-table thead th{font-weight:700}
    .a4-results-table th,.a4-results-table td,.a4-movement-table th,.a4-movement-table td{text-align:center;vertical-align:middle}
.a4-results-table td.a4-reg-cell{text-align:left!important}
</style>
<div class="page-header"><div class="container-xl"><div class="d-flex justify-content-between align-items-center gap-3 flex-wrap">
    <div><h2 class="page-title">A4 Candidate Results · Run v{{ $a4Run->version }}</h2><div class="text-secondary">Candidate-level A4 allocation review and movement evidence.</div></div>
    <div class="d-flex gap-2 flex-wrap"><a class="btn btn-outline-primary" href="{{ route('allocation.a4.show',$a4Run) }}">A4 Seat Ledger</a><a class="btn btn-outline-secondary" href="{{ route('allocation.index') }}">Back to Allocation</a></div>
</div></div></div>
<div class="page-body"><div class="container-xl">
<div class="row row-cards mb-3">
    <div class="col-md-3"><div class="card h-100"><div class="card-body"><div class="text-secondary">Allocated</div><div class="h2 mb-0">{{ number_format($a4Run->allocated_count) }}</div><div class="small text-secondary">Unallocated {{ number_format($a4Run->unallocated_count) }}</div></div></div></div>
    <div class="col-md-3"><div class="card h-100"><div class="card-body"><div class="text-secondary">Final Basis</div><div class="fw-semibold">MQ {{ number_format($a4Run->mq_count) }}</div><div class="small">CFF {{ number_format($a4Run->cff_count) }} · EM {{ number_format($a4Run->em_count) }} · PHC {{ number_format($a4Run->phc_count) }}</div></div></div></div>
    <div class="col-md-3"><div class="card h-100"><div class="card-body"><div class="text-secondary">Movement</div><div class="fw-semibold">NM {{ number_format($a4Run->nm_count) }}</div><div class="small">SHIFTED {{ number_format($a4Run->shifted_count) }} · Quota→Merit {{ number_format($a4Run->quota_to_merit_count) }}</div></div></div></div>
    <div class="col-md-3"><div class="card h-100"><div class="card-body"><div class="text-secondary">Global Fixed Point</div><div class="h2 mb-0">{{ number_format($a4Run->iteration_count) }}</div><div class="small text-secondary">iterations</div></div></div></div>
</div>
<div class="card mb-3">
    <div class="card-header"><div><h3 class="card-title">A4 Candidate Results</h3><div class="card-subtitle">All A4 selections are target-merit based. Retained A3 quota basis remains quota until released or normalized.</div></div></div>
    <div class="card-body border-bottom"><form method="GET" class="row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label">Registration / Roll</label><input class="form-control" name="reg" value="{{ $reg }}"></div>
        <div class="col-md-3"><label class="form-label">Cadre Code</label><select class="form-select" name="cadre_code"><option value="">All Cadres</option>@foreach($cadreOptions as $option)<option value="{{ $option['code'] }}" @selected((string)$cadreCode===(string)$option['code'])>{{ $option['code'] }}@if($option['abbr']!=='') — {{ $option['abbr'] }}@endif</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label">Basis</label><select class="form-select" name="basis"><option value="">All</option>@foreach(['MQ','CFF','EM','PHC'] as $q)<option value="{{ $q }}" @selected($basis===$q)>{{ $q }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label">Movement</label><select class="form-select" name="movement"><option value="">All</option>@foreach(['DIRECT','NM','SHIFTED'] as $m)<option value="{{ $m }}" @selected($movement===$m)>{{ $m }}</option>@endforeach</select></div>
        <div class="col-md-2"><button class="btn btn-primary">Filter</button> <a class="btn btn-outline-secondary" href="{{ route('allocation.a4.candidates',$a4Run) }}">Reset</a></div>
    </form><div class="small text-secondary mt-3">Filtered results: {{ number_format($results->total()) }}</div></div>
    <div class="table-responsive"><table class="table table-vcenter mb-0 a4-results-table"><thead><tr><th>SL</th><th>Reg</th><th>Cadre Code</th><th>Cadre Abbreviation</th><th>Choice</th><th>Merit</th><th>Basis</th><th>Movement</th><th>Original Cadre</th><th>Original Choice</th><th>Reason</th></tr></thead><tbody>
    @forelse($results as $row)<tr>
        <td>{{ $results->firstItem()+$loop->index }}</td><td class="a4-reg-cell"><strong>{{ $coded ? '****' : ($row->reg) }}</strong></td><td><strong>{{ $coded ? '****' : ($row->cadre_code) }}</strong></td><td><strong>{{ $coded ? '****' : ($abbreviationByCode->get((int)$row->cadre_code,'—')) }}</strong></td>
        <td>#{{ str_pad((string)$row->choice_position,2,'0',STR_PAD_LEFT) }}</td><td>{{ number_format($row->merit_position) }}</td><td><span class="badge bg-{{ $row->allocation_basis==='MQ'?'azure':'purple' }}-lt">{{ $row->allocation_basis }}</span></td>
        <td><span class="badge bg-{{ $row->movement_type==='SHIFTED'?'orange':($row->movement_type==='NM'?'blue':'secondary') }}-lt">{{ $row->movement_type }}</span></td>
        <td>{{ $coded ? '****' : ($row->original_cadre_code ?: '—') }}@if($row->original_allocation_basis) <span class="text-secondary">({{ $row->original_allocation_basis }})</span>@endif</td><td>{{ $row->original_choice_position ? '#'.str_pad((string)$row->original_choice_position,2,'0',STR_PAD_LEFT) : '—' }}</td><td><code>{{ $row->decision_reason }}</code></td>
    </tr>@empty<tr><td colspan="11" class="text-center text-secondary py-4">No matching A4 result.</td></tr>@endforelse
    </tbody></table></div>@if($results->hasPages())<div class="card-footer">{{ $results->links() }}</div>@endif
</div>
<div class="card mb-3">
    <div class="card-header"><div><h3 class="card-title">Recent A4 Movement Audit</h3><div class="card-subtitle">Persistent movement evidence; this review shows the latest 100 candidate events.</div></div></div>
    <div class="table-responsive"><table class="table table-vcenter mb-0 a4-movement-table"><thead><tr><th>Seq</th><th>Iteration</th><th>Operator</th><th>Reg</th><th>Event</th><th>From</th><th>To</th><th>Merit</th><th>Movement</th><th>Reason</th><th>Converted From</th></tr></thead><tbody>
    @forelse($movements as $event)
        @php($operator = $movementOperators->get((int) $event->actor_id))
        @php($fromAbbr = $event->from_cadre_code ? $abbreviationByCode->get((int) $event->from_cadre_code, '') : '')
        @php($toAbbr = $event->to_cadre_code ? $abbreviationByCode->get((int) $event->to_cadre_code, '') : '')
        <tr>
            <td>{{ $event->sequence_no }}</td>
            <td>{{ $event->iteration_no }}</td>
            <td>@if($operator){{ $event->actor_id }} - {{ $operator->name }}@elseif($event->actor_id){{ $event->actor_id }} - Unknown Operator @else System @endif</td>
            <td><strong>{{ $coded ? '****' : $movementRegistrationNumbers->get((int) $event->registration_id, '—') }}</strong></td>
            <td>{{ $event->event }}</td>
            <td>{{ $coded ? '****' : ($event->from_cadre_code ?: '—') }}@if(!$coded && $fromAbbr !== '') - {{ $fromAbbr }}@endif @if($event->from_basis)/ {{ $event->from_basis }}@endif</td>
            <td>{{ $coded ? '****' : ($event->to_cadre_code ?: '—') }}@if(!$coded && $toAbbr !== '') - {{ $toAbbr }}@endif @if($event->to_basis)/ {{ $event->to_basis }}@endif</td>
            <td>{{ $event->target_merit_position ? number_format($event->target_merit_position) : '—' }}</td>
            <td>{{ $event->movement_type ?: '—' }}</td>
            <td><code>{{ $event->reason }}</code></td>
            <td>{{ $event->converted_from ?: '—' }}</td>
        </tr>
    @empty<tr><td colspan="11" class="text-center text-secondary py-4">No candidate movement event.</td></tr>@endforelse
    </tbody></table></div>
</div>
<div class="small text-secondary text-break">A3 source hash: <code>{{ $a4Run->phase1_output_hash }}</code><br>A4 output hash: <code>{{ $a4Run->a4_output_hash }}</code><br>A4 seat ledger hash: <code>{{ $a4Run->seat_ledger_hash }}</code><br>Movement hash: <code>{{ $a4Run->movement_hash }}</code></div>
</div></div>
@endsection
