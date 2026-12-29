@extends('layouts.app')
@section('title', 'NC Merit & Tie Review')
@section('page-header')
    <div class="d-flex align-items-center justify-content-between gap-2">
        <h2 class="page-title">NC Merit &amp; Tie Review</h2>
        <a class="btn btn-outline-secondary" href="{{ route('non-cadre.index') }}">Back</a>
    </div>
@endsection
@section('content')
    @if($run)
        <p class="text-secondary">NC4 run v{{ $run->version }} · Allocation uses {{ $allocationMerit }} @if($run->is_stale) · Historical run @endif</p>
        <p>{{ implode(' → ', $criteria) }}</p>
        <div class="btn-list mb-3">
            <a href="{{ route('non-cadre.merit.index', ['run' => $run->id]) }}" @class(['btn', $ties ? 'btn-outline-primary' : 'btn-primary'])>All NC Merit Positions</a>
            <a href="{{ route('non-cadre.merit.index', ['run' => $run->id, 'ties' => 1]) }}" @class(['btn', $ties ? 'btn-primary' : 'btn-outline-primary'])>Tie Review</a>
            <a class="btn btn-outline-secondary" href="{{ route('non-cadre.merit.export', ['format' => 'xlsx', 'run' => $run->id, 'ties' => (int) $ties]) }}">Export XLSX</a>
            <a class="btn btn-outline-secondary" href="{{ route('non-cadre.merit.export', ['format' => 'dbf', 'run' => $run->id, 'ties' => (int) $ties]) }}">Export DBF</a>
        </div>
        <div class="card">
            <div class="table-responsive">
                <table class="table table-vcenter mb-0">
                    <thead><tr><th>NC Merit Position</th><th>Registration</th><th>Name</th><th>Tie Group</th><th>Historical Eligibility</th><th>Remarks</th></tr></thead>
                    <tbody>
                        @forelse($ranks as $row)
                            <tr>
                                <td>{{ $row->position }}</td>
                                <td>{{ $coded ? '********' : $row->reg }}</td>
                                <td>{{ $coded ? '********' : $row->name }}</td>
                                <td>{{ $row->tie_group ?? '—' }}</td>
                                <td>{{ $row->historical_excluded ? 'Excluded from NC Allocation' : '—' }}</td>
                                <td>{{ $row->remarks ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-secondary text-center py-4">No candidates for this selection.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($ranks->hasPages())<div class="card-footer">{{ $ranks->links() }}</div>@endif
        </div>
    @else
        <div class="alert alert-info">NC Merit will be available after the next <a href="{{ route('non-cadre.allocation.index') }}">NC4 Input Freeze</a> completes.</div>
    @endif
@endsection
