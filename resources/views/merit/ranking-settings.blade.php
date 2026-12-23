@extends('layouts.app')
@section('title', $scope === 'nc' ? 'Non-Cadre Merit & Allocation Settings' : 'Merit Settings')
@section('page-header')
    <div class="d-flex align-items-center justify-content-between gap-2">
        <h2 class="page-title">{{ $scope === 'nc' ? 'Non-Cadre Merit & Allocation Settings' : 'Merit Settings' }}</h2>
        <a class="btn btn-outline-secondary" href="{{ route($scope === 'nc' ? 'non-cadre.index' : 'merit.index') }}">Back</a>
    </div>
@endsection
@section('content')
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @if($scope !== 'nc')
        <nav class="nav nav-pills mb-3" aria-label="Merit profiles">
            @foreach($labels as $key => $label)
                <a @class(['nav-link', 'active' => $scope === $key]) href="{{ route('merit.settings', ['scope' => $key]) }}">{{ $label }}</a>
            @endforeach
        </nav>
    @endif
    <form method="post" action="{{ route($scope === 'nc' ? 'non-cadre.merit.settings.update' : 'merit.settings.update') }}" class="card">
        @csrf
        @method('PUT')
        <input type="hidden" name="scope" value="{{ $scope }}">
        <div class="card-body">
            @if($scope === 'nc')
                <label class="form-label" for="allocation_source">Merit used for Non-Cadre Allocation</label>
                <select class="form-select mb-3" id="allocation_source" name="allocation_source">
                    @foreach(['nc' => 'NC Merit', 'common' => 'Common Merit'] as $source => $label)
                        <option value="{{ $source }}" @selected(old('allocation_source', $configuration['allocation_source']) === $source)>{{ $label }}</option>
                    @endforeach
                </select>
            @endif
            <div class="row g-4">
                @foreach(['criteria' => 'Ranking criteria', 'fallback' => 'Deterministic fallbacks'] as $section => $sectionLabel)
                    <fieldset class="col-md-6">
                        <legend class="h3">{{ $sectionLabel }}</legend>
                        @if($section === 'criteria')
                            <p class="text-secondary">Compare from top to bottom. Candidates equal on all selected criteria appear in Tie Review.</p>
                        @else
                            <p class="text-secondary">Break remaining ties in the order selected. Registration ID is the final system fallback.</p>
                        @endif
                        @foreach(range(0, count($parameters) - 1) as $index)
                            @php($fieldId = $section . '-' . $index)
                            <div class="input-group mb-2">
                                <label class="input-group-text" for="{{ $fieldId }}">{{ $index + 1 }}</label>
                                <select class="form-select" id="{{ $fieldId }}" name="{{ $section }}[{{ $index }}]">
                                    <option value="">Unused</option>
                                    @foreach($parameters as $key => $label)
                                        <option value="{{ $key }}" @selected(old($section . '.' . $index, $configuration[$section][$index] ?? null) === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                    </fieldset>
                @endforeach
            </div>
            @if(in_array($scope, ['common', 'nc'], true))
                <p class="text-secondary mt-3 mb-0">For GT, use the higher eligible Grand Total and that track's Written Total. Equal Grand Totals use General.</p>
            @endif
        </div>
        <div class="card-footer btn-list">
            <button class="btn btn-primary" name="action" value="save">Save Settings</button>
            <button class="btn btn-outline-secondary" name="action" value="defaults" onclick="return confirm('Restore the default settings for this merit?')">Restore Defaults</button>
        </div>
    </form>
@endsection
