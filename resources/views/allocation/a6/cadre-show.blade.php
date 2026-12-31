@extends('layouts.app')
@section('content')


<div class="page-header"><div class="container-xl"><div class="row align-items-center"><div class="col"><h2 class="page-title">{{ $cadre['code'] }} - {{ $cadre['abbr'] }}</h2><div class="text-secondary">Final allocation evidence with publication-status filtering.</div><div class="mt-2 d-flex gap-2 flex-wrap"><span class="badge bg-blue-lt">A5 Allocated: {{ number_format($cadre['allocated']) }}</span><span class="badge bg-warning-lt">Withheld: {{ number_format($cadre['withheld']) }}</span><span class="badge bg-danger-lt">Cancelled: {{ number_format($cadre['cancelled']) }}</span><span class="badge bg-success-lt">Published Active: {{ number_format($cadre['published']) }}</span></div></div><div class="col-auto ms-auto"><a class="btn btn-outline-secondary" href="{{ route('allocation.a6.cadres') }}">Back to Cadres</a></div></div></div></div>
<div class="page-body"><div class="container-xl">
<div class="alert alert-info py-2"><strong>Public safety:</strong> ACTIVE is the default view. WITHHELD/CANCELLED candidates are excluded from public publication lists. Use the filters below only for internal review.</div>
<div class="card">
    <div class="card-body">
        <form method="get" class="row g-2 align-items-end">
            @unless($coded)
                <div class="col-sm">
                    <label class="form-label" for="a6-reg">Registration / Roll</label>
                    <input class="form-control" type="search" id="a6-reg" name="registration" maxlength="20" value="{{ request('registration') }}">
                </div>
                <div class="col-sm">
                    <label class="form-label" for="a6-name">Candidate Name</label>
                    <input class="form-control" type="search" id="a6-name" name="candidate_name" maxlength="100" value="{{ request('candidate_name') }}">
                </div>
            @endunless
            <div class="col-sm">
                <label class="form-label" for="a6-merit">Allocation Merit Position</label>
                <input class="form-control" type="number" min="1" id="a6-merit" name="merit_position" value="{{ request('merit_position') }}">
            </div>
            <div class="col-sm">
                <label class="form-label" for="a6-status">Allocation Status</label>
                <select class="form-select" id="a6-status" name="status">
                    <option value="ACTIVE" @selected($status === 'ACTIVE')>ACTIVE / Publishable</option>
                    <option value="WITHHELD" @selected($status === 'WITHHELD')>WITHHELD — Internal Review</option>
                    <option value="CANCELLED" @selected($status === 'CANCELLED')>CANCELLED — Internal Review</option>
                    <option value="ALL_INTERNAL" @selected($status === 'ALL_INTERNAL')>All Allocated — Internal Review</option>
                </select>
            </div>
            <div class="col-auto btn-list">
                <button class="btn btn-primary">Search</button>
                <a class="btn btn-outline-secondary" href="{{ url()->current() }}">Reset</a>
            </div>
        </form>
    </div>
<div class="table-responsive"><table class="table table-vcenter mb-0"><thead><tr><th class="text-center">SL</th><th>Reg</th><th>Name</th><th class="text-center">Merit Position (G/T)</th><th class="text-center">Cadre Merit Position</th><th class="text-center">Choice</th><th>Basis</th><th>Movement</th><th>Status</th><th>Reason</th><th></th></tr></thead><tbody>@forelse($results as $row) @php($disp=$dispositionMap->get((int)$row->registration_id)) @php($effective=strtoupper((string)($disp?->status ?: 'ACTIVE'))) <tr><td class="text-center">{{ $results->firstItem()+$loop->index }}</td><td>{{ $coded ? '****' : ($row->reg) }}</td><td>{{ $coded ? '****' : ($names->get($row->registration_id,'—')) }}</td><td class="text-center">
    @if($row->merit_source === 'GENERAL_MERIT')
        {{ $row->merit_position }} <span class="text-secondary">(G)</span>
    @elseif($row->merit_source === 'TECHNICAL_CADRE_MERIT')
        @php($technicalMeritPosition = $technicalMeritPositions->get($row->input_candidate_id))
        @if($technicalMeritPosition !== null)
            {{ $technicalMeritPosition }} <span class="text-secondary">(T)</span>
        @else
            —
        @endif
    @else
        —
    @endif
</td>
<td class="text-center fw-bold">{{ $row->merit_source === 'TECHNICAL_CADRE_MERIT' ? $row->merit_position : '—' }}</td><td class="text-center">{{ $row->choice_position }}</td><td>{{ $row->allocation_basis }}</td><td>{{ $row->movement_type }}</td><td><span class="badge bg-{{ $effective==='ACTIVE'?'success':($effective==='WITHHELD'?'warning':'danger') }}-lt">{{ $effective }}</span></td><td class="text-wrap">{{ $disp?->reason ?: '—' }}</td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ $coded ? route('allocation.a6.candidate-record', $row->registration_id) : route('allocation.a6.candidate',$row->reg) }}">Candidate Details</a></td></tr>@empty<tr><td colspan="11" class="text-center text-secondary py-4">No candidates match these filters.</td></tr>@endforelse</tbody></table></div>@if($results->hasPages())<div class="card-footer">{{ $results->links() }}</div>@endif</div></div></div>
@endsection
