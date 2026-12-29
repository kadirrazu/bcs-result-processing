@extends('layouts.app')
@section('title', 'Historical Source Match Report')
@section('page-header')
    <div class="d-flex align-items-center justify-content-between gap-2">
        <div>
            <div class="page-pretitle">{{ $nonCadre ? 'Non-Cadre Reporting' : 'Cadre Allocation Reporting' }}</div>
            <h2 class="page-title">Historical Source Match Report</h2>
        </div>
        <a class="btn btn-outline-secondary" href="{{ route($nonCadre ? 'non-cadre.reporting.index' : 'allocation.a6.index') }}">Back</a>
    </div>
@endsection
@section('content')
    @php($categories = ['included' => 'Included only', 'not_included' => 'Not Included only', 'both' => 'Both'])
    <p class="text-secondary">Finalized run v{{ $run->version }} · {{ number_format($allocatedCount) }} allocated · {{ $frozenNcSources ? 'NC4 source selection at Input Freeze' : 'Current Cadre source selection' }} · Current confirmed matches</p>
    @if($unpulledCount)
        <div class="alert alert-warning">{{ $unpulledCount }} historical sources have no current pull. Their matches could not be checked.</div>
    @endif
    <div class="row row-cards mb-3">
        @foreach($categories as $key => $label)
            <div class="col-sm-4">
                <div class="card"><div class="card-body"><div class="subheader">{{ $label }}</div><div class="h2 mb-0">{{ number_format($summary[$key]) }}</div></div></div>
            </div>
        @endforeach
    </div>
    <div class="card">
        <form class="card-body row g-2 align-items-end" method="get">
            <div class="col-sm-4">
                <label class="form-label" for="category">Match type</label>
                <select name="category" id="category" class="form-select">
                    <option value="">All match types</option>
                    @foreach($categories as $key => $label)
                        <option value="{{ $key }}" @selected($categoryFilter === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-4">
                <label class="form-label" for="source">Historical BCS</label>
                <select name="source" id="source" class="form-select">
                    <option value="0">All sources</option>
                    @foreach($sources as $source)
                        <option value="{{ $source->id }}" @selected($sourceFilter === (int) $source->id)>BCS {{ $source->previous_bcs_number }} ({{ $source->status === 'pulled' ? number_format($sourceCounts[$source->id] ?? 0) : 'Not pulled' }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto"><button class="btn btn-primary">Filter</button></div>
        </form>
        <div class="table-responsive">
            <table class="table table-vcenter mb-0">
                <thead><tr><th>Registration</th><th>Name</th><th>Current Allocation</th><th>Status</th><th>Match Type</th><th>Historical Sources</th></tr></thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td>{{ $row['reg'] }}</td>
                            <td>{{ $row['name'] }}</td>
                            <td>{{ $row['allocation'] }}</td>
                            <td>{{ $row['status'] }}</td>
                            <td>{{ $categories[$row['category']] }}</td>
                            <td>@foreach($row['evidence'] as $source)<div>{{ $source }}</div>@endforeach</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-4">No confirmed matches for this selection.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($rows->hasPages())<div class="card-footer">{{ $rows->links() }}</div>@endif
    </div>
@endsection
