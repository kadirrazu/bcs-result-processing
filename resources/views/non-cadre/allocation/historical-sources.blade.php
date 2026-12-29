@extends('layouts.app')
@section('title', 'NC4 Previous BCS Historical Sources')
@section('page-header')
    <div class="d-flex align-items-center justify-content-between gap-3">
        <div class="flex-grow-1">
            <div class="page-pretitle">Non-Cadre Processing · NC4</div>
            <h2 class="page-title">Previous BCS Historical Sources</h2>
        </div>
        <a class="btn btn-outline-secondary flex-shrink-0 text-nowrap" href="{{ route('non-cadre.allocation.index') }}">Back to NC4</a>
    </div>
@endsection

@section('content')
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <p class="text-secondary">Choose the Previous BCS sources to screen at the next NC4 Input Freeze. Pull source data and resolve pending candidate matches in <a href="{{ route('choice-optimization.index') }}">Choice Optimization</a>.</p>
    @php($canChange = auth()->user()->isAdmin() || auth()->user()->role->value === 'operator')
    <form class="card" id="nc4-source-selection" method="post" action="{{ route('non-cadre.allocation.historical-sources.update') }}">
        @csrf
        @if($canChange && $sources->isNotEmpty())
            <div class="card-body border-bottom d-flex flex-wrap align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-outline-primary" data-source-selection="all">Select All</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-source-selection="none">Deselect All</button>
                <span class="text-secondary ms-1" aria-live="polite" data-source-count>0 of {{ $sources->count() }} selected</span>
            </div>
        @endif
        <div class="table-responsive">
            <table class="table table-vcenter mb-0">
                <thead><tr><th scope="col">Select</th><th scope="col">Previous BCS</th><th scope="col">Pull status</th><th scope="col">NC4 selection</th></tr></thead>
                <tbody>
                    @forelse($sources as $source)
                        <tr>
                            <td><input class="form-check-input" type="checkbox" name="source_ids[]" value="{{ $source->id }}" aria-label="Select BCS {{ $source->previous_bcs_number }}" @disabled(!$canChange)></td>
                            <td>{{ $source->previous_bcs_number }}</td>
                            <td>{{ str_replace('_', ' ', strtoupper($source->status)) }}</td>
                            <td><span class="badge {{ $source->included_in_non_cadre ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $source->included_in_non_cadre ? 'Included' : 'Excluded' }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-secondary py-4">No Previous BCS sources are available.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($canChange && $sources->isNotEmpty())
            <div class="card-footer">
                <div class="btn-list">
                    <button class="btn btn-outline-success" name="action" value="include">Include Selected</button>
                    <button class="btn btn-outline-secondary" name="action" value="exclude">Exclude Selected</button>
                    <button class="btn btn-primary" name="action" value="only" onclick="return confirm('Use only the selected sources for future NC4 runs? Leave the selection empty to exclude all sources.')">Include Selected Only</button>
                </div>
            </div>
        @endif
    </form>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('nc4-source-selection');
    const counter = form?.querySelector('[data-source-count]');
    if (!counter) return;

    const boxes = Array.from(form.querySelectorAll('input[name="source_ids[]"]:enabled'));
    const actions = form.querySelectorAll('button[name="action"]:not([value="only"])');
    const refresh = () => {
        const count = boxes.filter(box => box.checked).length;
        counter.textContent = `${count} of ${boxes.length} selected`;
        actions.forEach(button => { button.disabled = count === 0; });
    };
    form.querySelectorAll('[data-source-selection]').forEach(button => {
        button.addEventListener('click', () => {
            boxes.forEach(box => { box.checked = button.dataset.sourceSelection === 'all'; });
            refresh();
        });
    });
    boxes.forEach(box => box.addEventListener('change', refresh));
    refresh();
})();
</script>
@endpush
