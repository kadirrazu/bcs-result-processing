@extends('layouts.app')
@section('title', 'Mental Ability Test')
@section('page-header')
    <h2 class="page-title">Mental Ability Test</h2>
@endsection
@section('content')
    <div class="card">
        <div class="card-body">
            @if($preliminaryId)
                <p>Enter a mark out of {{ $rules['mental_ability_full_mark'] }} or <strong>ABS</strong> for every candidate who passed Preliminary. The pass threshold is {{ $rules['mental_ability_pass_percent'] }}%.</p>
                @if($snapshot['complete'])
                    <p class="text-success">The complete marks file is available for Final Merit.</p>
                @endif
                @can('process', \App\Models\PreliminaryResult::class)
                    <form method="post" enctype="multipart/form-data" action="{{ route('special-bcs.mental-ability.store') }}">
                        @csrf
                        <input type="hidden" name="preliminary_id" value="{{ $preliminaryId }}">
                        <label class="form-label" for="mental-file">Mental Ability marks CSV</label>
                        <div class="form-hint mb-2">Use the columns <code>user,reg,mark</code>. Enter a numeric mark or ABS as text. Keep the user and registration numbers from the template.</div>
                        <input id="mental-file" class="form-control mb-3" type="file" name="file" accept=".csv" required>
                        <button type="submit" class="btn btn-primary">Save Marks</button>
                        <a class="btn btn-outline-secondary" href="{{ route('special-bcs.mental-ability.template') }}">Download Candidate Template</a>
                    </form>
                @endcan
            @else
                <p class="mb-0">Finalize Preliminary to open Mental Ability mark entry.</p>
            @endif
        </div>
    </div>
@endsection
